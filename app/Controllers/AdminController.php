<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\ImageService;

use App\Core\Controller;
use App\Core\Database;
use PDO;
use RuntimeException;
use Throwable;

/** Bộ điều khiển quản trị. Các tên bảng/cột đều lấy từ whitelist nội bộ, không lấy trực tiếp từ request. */
final class AdminController extends Controller
{
    private const STATUS_LABELS = [
        'pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','processing'=>'Đang chuẩn bị',
        'shipping'=>'Đang giao','completed'=>'Hoàn thành','cancelled'=>'Đã hủy','refunded'=>'Đã hoàn trả'
    ];

    public function dashboard(): string
    {
        $db = Database::connection();
        $today = (float)$db->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='completed' AND DATE(updated_at)=CURDATE()")->fetchColumn();
        $week = (float)$db->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='completed' AND YEARWEEK(updated_at,1)=YEARWEEK(CURDATE(),1)")->fetchColumn();
        $month = (float)$db->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status='completed' AND YEAR(updated_at)=YEAR(CURDATE()) AND MONTH(updated_at)=MONTH(CURDATE())")->fetchColumn();
        $orders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn();
        $customers = (int)$db->query("SELECT COUNT(*) FROM users WHERE role='customer' AND DATE(created_at)=CURDATE()")->fetchColumn();
        $lowStock = (int)$db->query("SELECT COUNT(*) FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.status='active' AND v.stock_quantity<10 AND p.status='active'")->fetchColumn();
        $revQ = $db->query("SELECT DATE(updated_at) d,SUM(total_amount) revenue FROM orders WHERE status='completed' AND updated_at>=DATE_SUB(CURDATE(),INTERVAL 29 DAY) GROUP BY DATE(updated_at) ORDER BY d")->fetchAll();
        $revMap=[]; foreach($revQ as $r)$revMap[$r['d']] = (float)$r['revenue'];
        $labels=[];$revenue=[];for($i=29;$i>=0;$i--){$day=date('Y-m-d',strtotime('-'.$i.' days'));$labels[]=date('d/m',strtotime($day));$revenue[]=$revMap[$day]??0;}
        $top=$db->query("SELECT oi.product_name,SUM(oi.quantity) quantity FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE o.status IN ('confirmed','processing','shipping','completed') GROUP BY oi.product_name ORDER BY quantity DESC LIMIT 5")->fetchAll();
        $statusRows=$db->query('SELECT status,COUNT(*) total FROM orders GROUP BY status')->fetchAll();
        $statusLabels=[];$statusValues=[];foreach($statusRows as $r){$statusLabels[]=self::STATUS_LABELS[$r['status']]??$r['status'];$statusValues[]=(int)$r['total'];}
        $recent=$db->query("SELECT id,order_code,customer_name,total_amount,status,created_at FROM orders ORDER BY created_at DESC LIMIT 8")->fetchAll();
        return $this->render('admin/dashboard',[
            'title'=>'Dashboard quản trị Hương','adminMetrics'=>compact('today','week','month','orders','customers','lowStock'),
            'chartRevenue'=>['labels'=>$labels,'values'=>$revenue],
            'chartTop'=>['labels'=>array_column($top,'product_name'),'values'=>array_map('intval',array_column($top,'quantity'))],
            'chartStatuses'=>['labels'=>$statusLabels,'values'=>$statusValues], 'recentOrders'=>$recent
        ],'layouts/admin');
    }

    public function products(): string
    {
        $db=Database::connection();$search=trim((string)($_GET['q']??''));$params=[];
        $sql="SELECT p.id,p.name,p.slug,p.sku,p.status,p.gender,p.concentration,b.name brand_name,c.name category_name,
            (SELECT COALESCE(SUM(v.stock_quantity),0) FROM product_variants v WHERE v.product_id=p.id) stock_total,
            (SELECT MIN(v.price) FROM product_variants v WHERE v.product_id=p.id AND v.status='active') min_price,
            (SELECT pi.image_path FROM product_images pi WHERE pi.product_id=p.id ORDER BY pi.is_primary DESC,pi.sort_order,pi.id LIMIT 1) image
            FROM products p JOIN brands b ON b.id=p.brand_id JOIN categories c ON c.id=p.category_id";
        if($search!==''){$sql.=' WHERE p.name LIKE ? OR p.sku LIKE ? OR p.slug LIKE ?';$s='%'.$search.'%';$params=[$s,$s,$s];}
        $sql.=' ORDER BY p.updated_at DESC LIMIT 200';$q=$db->prepare($sql);$q->execute($params);$items=$q->fetchAll();
        $brands=$db->query("SELECT id,name FROM brands WHERE status='active' ORDER BY name")->fetchAll();
        $categories=$db->query("SELECT id,name FROM categories WHERE status='active' ORDER BY name")->fetchAll();
        $notes=$db->query('SELECT id,name,family FROM fragrance_notes ORDER BY name')->fetchAll();
        $edit=null;$variants=[];$noteStages=['top'=>[],'heart'=>[],'base'=>[]];
        if(isset($_GET['edit'])){$q=$db->prepare('SELECT * FROM products WHERE id=?');$q->execute([(int)$_GET['edit']]);$edit=$q->fetch()?:null;if($edit){$q=$db->prepare('SELECT * FROM product_variants WHERE product_id=? ORDER BY size_ml');$q->execute([$edit['id']]);$variants=$q->fetchAll();$q=$db->prepare('SELECT note_id,note_stage FROM product_notes WHERE product_id=?');$q->execute([$edit['id']]);foreach($q->fetchAll() as $rn)$noteStages[$rn['note_stage']][]=(int)$rn['note_id'];}}
        return $this->render('admin/products',['title'=>'Quản lý sản phẩm','products'=>$items,'search'=>$search,'brands'=>$brands,'categories'=>$categories,'notes'=>$notes,'editProduct'=>$edit,'editVariants'=>$variants,'noteStages'=>$noteStages], 'layouts/admin');
    }

    public function productSave(): never
    {
        $this->guardPost('admin/products');$db=Database::connection();$id=(int)($_POST['id']??0);$files=$this->normalizeFiles($_FILES['images']??[]);$saved=[];
        try{
            $name=trim((string)($_POST['name']??''));$sku=trim((string)($_POST['sku']??''));$slug=trim((string)($_POST['slug']??''));
            $brand=(int)($_POST['brand_id']??0);$category=(int)($_POST['category_id']??0);
            if($name===''||mb_strlen($name)>200||$sku===''||$brand<1||$category<1)throw new RuntimeException('Tên, SKU, thương hiệu và danh mục là bắt buộc.');
            if($slug==='')$slug=slugify($name);
            if(!preg_match('/^[a-zA-Z0-9_-]{2,80}$/',$sku))throw new RuntimeException('SKU sản phẩm chỉ gồm chữ, số, gạch ngang hoặc gạch dưới.');
            $status=(string)($_POST['status']??'draft');if(!in_array($status,['draft','active','inactive','out_of_stock'],true))$status='draft';
            $gender=(string)($_POST['gender']??'unisex');if(!in_array($gender,['men','women','unisex'],true))$gender='unisex';
            $con=(string)($_POST['concentration']??'edp');if(!in_array($con,['parfum','edp','edt','edc','cologne','mist'],true))$con='edp';
            foreach($files as $f){$this->validateImage($f);}
            $db->beginTransaction();
            $fields=[$brand,$category,$name,$slug,$sku,$gender,$con,trim((string)($_POST['origin']??''))?:null,trim((string)($_POST['description']??''))?:null,trim((string)($_POST['top_notes']??''))?:null,trim((string)($_POST['heart_notes']??''))?:null,trim((string)($_POST['base_notes']??''))?:null,trim((string)($_POST['longevity']??''))?:null,trim((string)($_POST['sillage']??''))?:null,trim((string)($_POST['season']??''))?:null,trim((string)($_POST['occasion']??''))?:null,$status,isset($_POST['is_featured'])?1:0,trim((string)($_POST['meta_title']??''))?:null,trim((string)($_POST['meta_description']??''))?:null];
            if($id>0){$fields[]=$id;$sql='UPDATE products SET brand_id=?,category_id=?,name=?,slug=?,sku=?,gender=?,concentration=?,origin=?,description=?,top_notes=?,heart_notes=?,base_notes=?,longevity=?,sillage=?,season=?,occasion=?,status=?,is_featured=?,meta_title=?,meta_description=? WHERE id=?';$q=$db->prepare($sql);$q->execute($fields);if($q->rowCount()===0){$check=$db->prepare('SELECT id FROM products WHERE id=?');$check->execute([$id]);if(!$check->fetchColumn())throw new RuntimeException('Không tìm thấy sản phẩm cần sửa.');}}
            else{$sql='INSERT INTO products(brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured,meta_title,meta_description) VALUES('.implode(',',array_fill(0,20,'?')).')';$q=$db->prepare($sql);$q->execute($fields);$id=(int)$db->lastInsertId();}
            // Biến thể được cập nhật/tạo ngay trong form sản phẩm. Dòng trống được bỏ qua.
            $variantIds=$_POST['variant_id']??[];$vSkus=$_POST['variant_sku']??[];$sizes=$_POST['size_ml']??[];$prices=$_POST['price']??[];$compare=$_POST['compare_price']??[];$stocks=$_POST['stock_quantity']??[];$vstatus=$_POST['variant_status']??[];
            if(is_array($vSkus))foreach($vSkus as $i=>$vsku){$vsku=trim((string)$vsku);$size=(float)($sizes[$i]??0);$price=(float)($prices[$i]??0);$stock=(int)($stocks[$i]??0);if($vsku===''&&$size<=0&&$price<=0)continue;if($vsku===''||$size<=0||$price<0||$stock<0)throw new RuntimeException('Dữ liệu biến thể không hợp lệ ở dòng '.($i+1).'.');$cmp=trim((string)($compare[$i]??''));$vs=in_array(($vstatus[$i]??'active'),['active','inactive'],true)?$vstatus[$i]:'active';$vid=(int)($variantIds[$i]??0);if($vid>0){$oldStockQ=$db->prepare('SELECT stock_quantity FROM product_variants WHERE id=? AND product_id=? FOR UPDATE');$oldStockQ->execute([$vid,$id]);$oldStock=$oldStockQ->fetchColumn();if($oldStock===false)throw new RuntimeException('Biến thể không thuộc sản phẩm hiện tại.');$oldStock=(int)$oldStock;$q=$db->prepare('UPDATE product_variants SET sku=?,size_ml=?,price=?,compare_price=?,stock_quantity=?,status=? WHERE id=? AND product_id=?');$q->execute([$vsku,$size,$price,$cmp===''?null:(float)$cmp,$stock,$vs,$vid,$id]);$delta=$stock-$oldStock;if($delta!==0)$db->prepare("INSERT INTO stock_movements(variant_id,user_id,movement_type,quantity,reference_type,reference_id,note) VALUES(?,?,'adjustment',?,'product_edit',?,?)")->execute([$vid,(int)($_SESSION['user']['id']??0)?:null,$delta,$id,'Điều chỉnh tồn kho từ form sản phẩm']);}else{$q=$db->prepare('INSERT INTO product_variants(product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES(?,?,?,?,?,?,?)');$q->execute([$id,$vsku,$size,$price,$cmp===''?null:(float)$cmp,$stock,$vs]);$newVid=(int)$db->lastInsertId();if($stock>0)$db->prepare("INSERT INTO stock_movements(variant_id,user_id,movement_type,quantity,reference_type,reference_id,note) VALUES(?,?,'import',?,'product_create',?,?)")->execute([$newVid,(int)($_SESSION['user']['id']??0)?:null,$stock,$id,'Tồn đầu kỳ khi tạo biến thể']);}}
            if($status==='active'){$activeV=$db->prepare("SELECT COUNT(*) FROM product_variants WHERE product_id=? AND status='active'");$activeV->execute([$id]);if((int)$activeV->fetchColumn()<1)throw new RuntimeException('Sản phẩm đang bán phải có ít nhất một biến thể hoạt động.');}
            // Gán lại tháp hương theo ba tầng.
            $db->prepare('DELETE FROM product_notes WHERE product_id=?')->execute([$id]);foreach(['top'=>'top_note_ids','heart'=>'heart_note_ids','base'=>'base_note_ids'] as $stage=>$input){$ids=$_POST[$input]??[];if(is_array($ids))foreach(array_unique(array_map('intval',$ids)) as $nid)if($nid>0){$q=$db->prepare('INSERT IGNORE INTO product_notes(product_id,note_id,note_stage) VALUES(?,?,?)');$q->execute([$id,$nid,$stage]);}}
            if($files)$db->prepare('UPDATE product_images SET is_primary=0 WHERE product_id=?')->execute([$id]);
            foreach($files as $i=>$file){$paths=$this->saveProductImage($file);foreach(['thumb','medium','large'] as $variant)$saved[]=$paths[$variant];$q=$db->prepare('INSERT INTO product_images(product_id,image_path,alt_text,sort_order,is_primary) VALUES(?,?,?,?,?)');$q->execute([$id,$paths['main'],$name.' - ảnh '.($i+1),$i,$i===0?1:0]);}
            $this->logAdmin('product.save','product',$id,'Lưu sản phẩm '.$name);$db->commit();flash('success','Đã lưu sản phẩm, biến thể và tháp hương.');
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();foreach($saved as $path){$full=dirname(__DIR__,2).'/public/'.$path;if(is_file($full))@unlink($full);}flash('error',$e instanceof RuntimeException?$e->getMessage():'Không thể lưu sản phẩm. Có thể SKU/slug đã tồn tại hoặc database báo lỗi.');}
        redirect('admin/products'.($id>0?'?edit='.$id:''));
    }

    public function productDelete(string $id): never
    {
        $this->guardPost('admin/products');
        try {
            $db = Database::connection();
            $find = $db->prepare('SELECT image_path FROM product_images WHERE product_id=?');
            $find->execute([(int)$id]);
            $paths = array_column($find->fetchAll(PDO::FETCH_ASSOC), 'image_path');
            $q = $db->prepare('DELETE FROM products WHERE id=?');
            $q->execute([(int)$id]);
            if ($q->rowCount()) {
                // Only unlink after the database delete succeeds; ImageService confines deletion to /public/uploads.
                $images = new ImageService();
                foreach ($paths as $path) $images->deleteImageFamily((string)$path);
                flash('success', 'Đã xóa sản phẩm và các ảnh thuộc sản phẩm.');
                $this->logAdmin('product.delete','product',(int)$id,'Xóa sản phẩm');
            } else flash('error', 'Sản phẩm không tồn tại.');
        } catch (Throwable) { flash('error','Không thể xóa sản phẩm này. Kiểm tra các dữ liệu liên quan.'); }
        redirect('admin/products');
    }

    public function stock(): string
    {
        $db=Database::connection();$q=$db->query('SELECT v.id,v.sku,v.size_ml,v.price,v.stock_quantity,v.status,p.name product_name FROM product_variants v JOIN products p ON p.id=v.product_id ORDER BY v.stock_quantity ASC,p.name LIMIT 300');$variants=$q->fetchAll();
        $movements=$db->query('SELECT sm.*,v.sku,p.name product_name,u.name user_name FROM stock_movements sm JOIN product_variants v ON v.id=sm.variant_id JOIN products p ON p.id=v.product_id LEFT JOIN users u ON u.id=sm.user_id ORDER BY sm.created_at DESC LIMIT 50')->fetchAll();
        return $this->render('admin/stock',['title'=>'Nhập xuất kho','variants'=>$variants,'movements'=>$movements], 'layouts/admin');
    }

    public function stockMove(): never
    {
        $this->guardPost('admin/stock');$variant=(int)($_POST['variant_id']??0);$qty=(int)($_POST['quantity']??0);$direction=(string)($_POST['direction']??'in');$note=trim((string)($_POST['note']??''));$db=Database::connection();
        try{if($variant<1||$qty<1||$qty>100000)throw new RuntimeException('Biến thể hoặc số lượng không hợp lệ.');if(!in_array($direction,['in','out'],true))throw new RuntimeException('Loại điều chỉnh không hợp lệ.');$db->beginTransaction();$q=$db->prepare('SELECT stock_quantity FROM product_variants WHERE id=? FOR UPDATE');$q->execute([$variant]);$current=$q->fetchColumn();if($current===false)throw new RuntimeException('Không tìm thấy biến thể.');$delta=$direction==='in'?$qty:-$qty;if((int)$current+$delta<0)throw new RuntimeException('Tồn kho không đủ để xuất số lượng này.');$db->prepare('UPDATE product_variants SET stock_quantity=stock_quantity+? WHERE id=?')->execute([$delta,$variant]);$type=$direction==='in'?'import':'adjustment';$db->prepare('INSERT INTO stock_movements(variant_id,user_id,movement_type,quantity,reference_type,note) VALUES(?,?,?,?,?,?)')->execute([$variant,(int)$_SESSION['user']['id'],$type,$delta,'manual_adjustment',$note?:($direction==='in'?'Nhập kho thủ công':'Xuất kho thủ công')]);$this->logAdmin('stock.move','variant',$variant,'Điều chỉnh tồn kho '.($delta>0?'+':'').$delta);$db->commit();flash('success','Đã cập nhật tồn kho.');}catch(Throwable $e){if($db->inTransaction())$db->rollBack();flash('error',$e instanceof RuntimeException?$e->getMessage():'Không thể cập nhật tồn kho.');}redirect('admin/stock');
    }

    public function productCsvTemplate(): never
    {
        header('Content-Type: text/csv; charset=UTF-8'); header('Content-Disposition: attachment; filename=huong-products-template.csv');
        $out=fopen('php://output','wb'); fwrite($out,"\xEF\xBB\xBF"); fputcsv($out,['name','brand_slug','category_slug','sku','gender','concentration','origin','description','size_ml','price','stock_quantity']); fputcsv($out,['Ví dụ nước hoa','brand-slug','category-slug','HUONG-EXAMPLE','unisex','edp','Pháp','Mô tả sản phẩm',50,1590000,10]); fclose($out); exit;
    }

    public function productImport(): never
    {
        $this->guardPost('admin/products');$file=$_FILES['csv']??[];$db=Database::connection();
        try{if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK||!is_uploaded_file((string)($file['tmp_name']??'')))throw new RuntimeException('Hãy chọn file CSV hợp lệ.');if((int)$file['size']>5*1024*1024)throw new RuntimeException('CSV tối đa 5 MB.');$fh=fopen($file['tmp_name'],'rb');if(!$fh)throw new RuntimeException('Không đọc được CSV.');$header=fgetcsv($fh);$expected=['name','brand_slug','category_slug','sku','gender','concentration','origin','description','size_ml','price','stock_quantity'];if(!$header){fclose($fh);throw new RuntimeException('CSV trống.');}$header[0]=preg_replace('/^\xEF\xBB\xBF/','',(string)$header[0]);$header=array_map(static fn($v)=>strtolower(trim((string)$v)), $header);if($header!==$expected){fclose($fh);throw new RuntimeException('Header CSV phải đúng thứ tự: '.implode(',', $expected));}$rows=[];$line=1;while(($row=fgetcsv($fh))!==false){$line++;if(count($row)!==count($expected))throw new RuntimeException('CSV dòng '.$line.' có số cột sai.');$record=array_combine($expected,$row);$record['_line']=$line;if(trim((string)$record['name'])===''||trim((string)$record['sku'])===''||(float)$record['size_ml']<=0||(float)$record['price']<0||(int)$record['stock_quantity']<0)throw new RuntimeException('CSV dòng '.$line.' có dữ liệu bắt buộc/số lượng không hợp lệ.');if(!in_array($record['gender'],['men','women','unisex'],true)||!in_array($record['concentration'],['parfum','edp','edt','edc','cologne','mist'],true))throw new RuntimeException('CSV dòng '.$line.' có gender/concentration không hợp lệ.');$rows[]=$record;if(count($rows)>2000)throw new RuntimeException('Mỗi lần import tối đa 2.000 sản phẩm.');}fclose($fh);if(!$rows)throw new RuntimeException('CSV không có dòng dữ liệu.');
            $db->beginTransaction();foreach($rows as $r){$q=$db->prepare("SELECT id FROM brands WHERE slug=? AND status='active'");$q->execute([trim((string)$r['brand_slug'])]);$brand=(int)$q->fetchColumn();$q=$db->prepare("SELECT id FROM categories WHERE slug=? AND status='active'");$q->execute([trim((string)$r['category_slug'])]);$cat=(int)$q->fetchColumn();if(!$brand||!$cat)throw new RuntimeException('CSV dòng '.$r['_line'].': brand_slug/category_slug không tồn tại hoặc không hoạt động.');$slug=slugify((string)$r['name']);$q=$db->prepare('SELECT id FROM products WHERE sku=? OR slug=?');$q->execute([trim((string)$r['sku']),$slug]);if($q->fetchColumn())throw new RuntimeException('CSV dòng '.$r['_line'].': SKU hoặc slug đã tồn tại.');$q=$db->prepare('INSERT INTO products(brand_id,category_id,name,slug,sku,gender,concentration,origin,description,status) VALUES(?,?,?,?,?,?,?,?,?,"draft")');$q->execute([$brand,$cat,trim((string)$r['name']),$slug,trim((string)$r['sku']),$r['gender'],$r['concentration'],trim((string)$r['origin'])?:null,trim((string)$r['description'])?:null]);$pid=(int)$db->lastInsertId();$vs=(string)$r['sku'].'-'.(string)$r['size_ml'].'ML';$db->prepare('INSERT INTO product_variants(product_id,sku,size_ml,price,stock_quantity,status) VALUES(?,?,?,?,?,"active")')->execute([$pid,$vs,(float)$r['size_ml'],(float)$r['price'],(int)$r['stock_quantity']]);$vid=(int)$db->lastInsertId();if((int)$r['stock_quantity']>0)$db->prepare('INSERT INTO stock_movements(variant_id,user_id,movement_type,quantity,reference_type,note) VALUES(?,?,"import",?,"csv_import",?)')->execute([$vid,(int)$_SESSION['user']['id'],(int)$r['stock_quantity'],'Nhập kho khi import CSV']);}$this->logAdmin('product.import','product',null,'Import CSV '.count($rows).' dòng');$db->commit();flash('success','Import thành công '.count($rows).' sản phẩm trong một transaction.');
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();flash('error',$e instanceof RuntimeException?$e->getMessage():'Import thất bại, toàn bộ thay đổi đã rollback. Kiểm tra SKU, slug và header CSV.');}redirect('admin/products');
    }

    public function resource(string $module): string
    {
        $defs=$this->resourceDefinitions();if(!isset($defs[$module])){http_response_code(404);return 'Không tìm thấy module.';}$def=$defs[$module];if(!preg_match('/^[a-z_]+$/i',$def['table']))throw new RuntimeException('Tên bảng không hợp lệ.');$db=Database::connection();$q=$db->query($def['list']);$items=$q->fetchAll();$edit=null;if(isset($_GET['edit'])){$st=$db->prepare('SELECT * FROM '.$def['table'].' WHERE id=?');$st->execute([(int)$_GET['edit']]);$edit=$st->fetch()?:null;}
        return $this->render('admin/resource',['title'=>$def['title'],'module'=>$module,'definition'=>$def,'items'=>$items,'editRecord'=>$edit], 'layouts/admin');
    }

    public function resourceSave(string $module): never
    {
        $this->guardPost('admin/'.$module);$defs=$this->resourceDefinitions();if(!isset($defs[$module])){http_response_code(404);exit;}if(in_array($module,['users','coupons','shipping'],true)&&!$this->isAdmin()){security_log('authorization.denied',['path'=>'/admin/'.$module,'reason'=>'admin_only']);http_response_code(403);flash('error','Chức năng này chỉ dành cho Admin.');redirect('admin/'.$module);}$def=$defs[$module];$db=Database::connection();$id=(int)($_POST['id']??0);
        try{
            $data=[];foreach($def['fields'] as $field){$key=$field['name'];if(($field['type']??'')==='file'||$key==='password')continue;$value=$_POST[$key]??null;if(is_string($value))$value=trim($value);if(($field['type']??'')==='richtext'&&is_string($value))$value=sanitize_rich_text($value);if(($field['type']??'')==='checkbox')$value=isset($_POST[$key])?1:0;if(($field['type']??'')!=='checkbox'&&!empty($field['required'])&&($value===null||$value===''))throw new RuntimeException('Trường '.$field['label'].' là bắt buộc.');if($value==='')$value=null;if(($field['type']??'')==='datetime-local'&&is_string($value))$value=str_replace('T',' ',$value);if(($field['type']??'')==='number'&&$value!==null){if(!is_numeric($value))throw new RuntimeException('Trường '.$field['label'].' phải là số.');$value=(float)$value;if(str_contains($key,'_id')||in_array($key,['sort_order','min_weight_gram','max_weight_gram','usage_limit','used_count'],true))$value=(int)$value;if(str_ends_with($key,'_id')&&$value===0)$value=null;}if(($field['type']??'')==='select'&&$value!==null&&!in_array((string)$value,array_map('strval',array_keys($field['options']??[])),true))throw new RuntimeException('Giá trị '.$field['label'].' không hợp lệ.');$data[$key]=$value;}
            // Upload cover/banner được resize bởi GD, file cũ được giữ nguyên nếu không chọn file mới.
            $fileKey=$def['uploadField']??null;$didUpload=false;if($fileKey&&isset($_FILES[$fileKey])&&($_FILES[$fileKey]['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){$f=$_FILES[$fileKey];$this->validateImage($f);$path=$this->saveGenericImage($f,$module);$data[$def['imageColumn']]=$path;$didUpload=true;}elseif($fileKey&&$id>0){$prev=$db->prepare('SELECT `'.$def['imageColumn'].'` FROM `'.$def['table'].'` WHERE id=?');$prev->execute([$id]);$oldImage=$prev->fetchColumn();if($oldImage!==false)$data[$def['imageColumn']]=$oldImage;}if($module==='banners'&&empty($data['image_path']))throw new RuntimeException('Banner bắt buộc có ảnh.');
            if($module==='categories'){$data['status']=$data['status']??'active';$data['sort_order']=(int)($data['sort_order']??0);}
            if($module==='brands')$data['status']=$data['status']??'active';
            if($module==='banners'){$data['position']=$data['position']??'home';$data['status']=$data['status']??'active';$data['sort_order']=(int)($data['sort_order']??0);}
            if($module==='coupons'){$data['discount_type']=$data['discount_type']??'percent';$data['discount_value']=(float)($data['discount_value']??0);$data['min_order_value']=(float)($data['min_order_value']??0);$data['used_count']=(int)($data['used_count']??0);$data['status']=$data['status']??'active';$data['code']=strtoupper((string)($data['code']??''));if(!$data['code'])throw new RuntimeException('Mã giảm giá không được trống.');if(($data['discount_type']??'')==='percent'&&((float)$data['discount_value']<=0||(float)$data['discount_value']>100))throw new RuntimeException('Giảm theo phần trăm phải từ 0 đến 100.');if(($data['discount_type']??'')==='freeship')$data['discount_value']=0;if((float)$data['min_order_value']<0||(float)$data['discount_value']<0)throw new RuntimeException('Giá trị coupon không được âm.');}
            if(in_array($module,['categories','brands','notes','posts'],true)){$nm=$module==='notes'?'name':'title';if($module==='brands'||$module==='categories'||$module==='notes')$nm='name';$name=(string)($data[$nm]??'');if($name===''&&$module!=='posts')throw new RuntimeException('Tên không được trống.');if(array_key_exists('slug',$data)&&empty($data['slug']))$data['slug']=slugify($name);}
            if($module==='notes'&&empty($data['slug']))$data['slug']=slugify((string)$data['name']);
            if($module==='shipping'){$data['min_weight_gram']=(int)($data['min_weight_gram']??0);$data['status']=$data['status']??'active';}
            if($module==='posts'){$data['status']=$data['status']??'draft';$data['author_id']=(int)($_SESSION['user']['id']??0)?:null;if(($data['status']??'')==='published'&&empty($data['published_at']))$data['published_at']=date('Y-m-d H:i:s');}
            if($module==='users'){
                if(empty($data['email'])||!filter_var($data['email'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Email không hợp lệ.');
                $role=(string)($_POST['role']??'customer');$current=null;if($id){$st=$db->prepare('SELECT role FROM users WHERE id=?');$st->execute([$id]);$current=$st->fetchColumn();if($current===false)throw new RuntimeException('Không tìm thấy người dùng.');}
                if(!$this->isAdmin()){if($id&&isset($_POST['role'])&&$role!==$current)throw new RuntimeException('Nhân viên không được thay đổi vai trò.');if(!$id)$role='customer';}
                if(!in_array($role,['customer','admin','staff'],true))throw new RuntimeException('Vai trò không hợp lệ.');$data['role']=$role;
                if($id===(int)($_SESSION['user']['id']??0)&&$role!==(string)($_SESSION['user']['role']??''))throw new RuntimeException('Không thể tự đổi vai trò tài khoản đang đăng nhập.');
                $pass=trim((string)($_POST['password']??''));if(!$id&&strlen($pass)<10)throw new RuntimeException('Mật khẩu mới tối thiểu 10 ký tự.');if($pass!=='')$data['password']=password_hash($pass,PASSWORD_DEFAULT);
            }
            if($module==='shipping'){
                if(($data['fee']??null)===null||(float)$data['fee']<0)throw new RuntimeException('Phí vận chuyển không hợp lệ.');
                if(($data['max_weight_gram']??null)!==null&&(int)$data['max_weight_gram']<(int)($data['min_weight_gram']??0))throw new RuntimeException('Khối lượng tối đa phải lớn hơn hoặc bằng tối thiểu.');
            }
            $table=$def['table'];if(!preg_match('/^[a-z_]+$/i',$table)||array_diff(array_keys($data),array_column($def['fields'],'name'))){throw new RuntimeException('Tên bảng hoặc trường không hợp lệ.');}if($id>0){if($module==='users'&&!$this->isAdmin())unset($data['role']);$sets=[];foreach(array_keys($data) as $k)$sets[]='`'.$k.'`=?';$vals=array_values($data);$vals[]=$id;$st=$db->prepare('UPDATE `'.$table.'` SET '.implode(',',$sets).' WHERE id=?');$st->execute($vals);if(!$st->rowCount()){$check=$db->prepare('SELECT id FROM `'.$table.'` WHERE id=?');$check->execute([$id]);if(!$check->fetchColumn())throw new RuntimeException('Bản ghi không tồn tại.');}}
            else{$cols=array_keys($data);$sql='INSERT INTO `'.$table.'` (`'.implode('`,`',$cols).'`) VALUES('.implode(',',array_fill(0,count($cols),'?')).')';$st=$db->prepare($sql);$st->execute(array_values($data));$id=(int)$db->lastInsertId();}
            $this->logAdmin($module.'.save',$module,$id,'Lưu '.$def['title'].' #'.$id);flash('success','Đã lưu '.$def['title'].'.');
        }catch(Throwable $e){flash('error',$e instanceof RuntimeException?$e->getMessage():'Không thể lưu dữ liệu. Kiểm tra trường bắt buộc, slug và giá trị trùng.');}
        redirect('admin/'.$module);
    }

    public function resourceDelete(string $module,string $id): never
    {
        $this->guardPost('admin/'.$module);$defs=$this->resourceDefinitions();if(!isset($defs[$module])){http_response_code(404);exit;}if(in_array($module,['users','coupons','shipping'],true)&&!$this->isAdmin()){security_log('authorization.denied',['path'=>'/admin/'.$module,'reason'=>'admin_only']);http_response_code(403);flash('error','Chức năng này chỉ dành cho Admin.');redirect('admin/'.$module);}if($module==='users'&&!$this->isAdmin()){http_response_code(403);flash('error','Nhân viên không được xóa người dùng.');redirect('admin/users');}
        try{if($module==='users'&&(int)$id===(int)($_SESSION['user']['id']??0))throw new RuntimeException('Không thể xóa tài khoản đang đăng nhập.');$st=Database::statement('DELETE FROM `'.$defs[$module]['table'].'` WHERE id=?',[(int)$id]);$this->logAdmin($module.'.delete',$module,(int)$id,'Xóa bản ghi #'.$id);flash('success',$st->rowCount()?'Đã xóa bản ghi.':'Bản ghi không tồn tại.');}catch(Throwable $e){flash('error',$e instanceof RuntimeException?$e->getMessage():'Không thể xóa bản ghi đang được tham chiếu.');}redirect('admin/'.$module);
    }

    public function customers(): string
    {
        $q=Database::connection()->query("SELECT u.id,u.name,u.email,u.phone,u.status,u.loyalty_points,u.created_at,(SELECT COALESCE(SUM(o.total_amount),0) FROM orders o WHERE o.user_id=u.id AND o.status='completed') spend,(SELECT COUNT(*) FROM orders o WHERE o.user_id=u.id) order_count FROM users u WHERE u.role='customer' ORDER BY u.created_at DESC LIMIT 300");
        return $this->render('admin/customers',['title'=>'Khách hàng','customers'=>$q->fetchAll()], 'layouts/admin');
    }

    public function reports(): string
    {
        $from=(string)($_GET['from']??date('Y-m-01'));$to=(string)($_GET['to']??date('Y-m-d'));if(!$this->validDateRange($from,$to)){$from=date('Y-m-01');$to=date('Y-m-d');}
        $db=Database::connection();$q=$db->prepare("SELECT DATE(updated_at) report_date,COUNT(*) order_count,COALESCE(SUM(total_amount),0) revenue FROM orders WHERE status='completed' AND DATE(updated_at) BETWEEN ? AND ? GROUP BY DATE(updated_at) ORDER BY report_date");$q->execute([$from,$to]);$rows=$q->fetchAll();$o=$db->prepare('SELECT id,order_code,customer_name,customer_email,total_amount,status,payment_status,created_at FROM orders WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC LIMIT 500');$o->execute([$from,$to]);
        return $this->render('admin/reports',['title'=>'Báo cáo','from'=>$from,'to'=>$to,'dailyRows'=>$rows,'orders'=>$o->fetchAll()], 'layouts/admin');
    }

    public function exportReport(): never
    {
        $from=(string)($_GET['from']??date('Y-m-01'));$to=(string)($_GET['to']??date('Y-m-d'));
        if(!$this->validDateRange($from,$to)){http_response_code(400);echo 'Khoảng ngày không hợp lệ';exit;}
        $db=Database::connection();
        $dailyQ=$db->prepare("SELECT DATE(updated_at) report_date,COUNT(*) order_count,COALESCE(SUM(total_amount),0) revenue FROM orders WHERE status='completed' AND DATE(updated_at) BETWEEN ? AND ? GROUP BY DATE(updated_at) ORDER BY report_date");
        $dailyQ->execute([$from,$to]);$dailyRows=$dailyQ->fetchAll(PDO::FETCH_ASSOC);
        $orderQ=$db->prepare('SELECT order_code,customer_name,customer_email,customer_phone,subtotal,discount_amount,shipping_fee,total_amount,status,payment_status,created_at FROM orders WHERE DATE(created_at) BETWEEN ? AND ? ORDER BY created_at DESC');
        $orderQ->execute([$from,$to]);$rows=$orderQ->fetchAll(PDO::FETCH_ASSOC);
        if(class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class)){
            $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $revenueSheet=$book->getActiveSheet();$revenueSheet->setTitle('Doanh thu ngay');
            $revenueSheet->fromArray(['Ngày hoàn thành','Số đơn hoàn thành','Doanh thu (VNĐ)'],null,'A1');
            if($dailyRows){$revValues=[];foreach($dailyRows as $r)$revValues[]=[$r['report_date'],(int)$r['order_count'],(float)$r['revenue']];$revenueSheet->fromArray($revValues,null,'A2');}
            $revenueSheet->getStyle('A1:C1')->getFont()->setBold(true);$revenueSheet->getColumnDimension('A')->setAutoSize(true);$revenueSheet->getColumnDimension('B')->setAutoSize(true);$revenueSheet->getColumnDimension('C')->setAutoSize(true);
            $sheet=$book->createSheet();$sheet->setTitle('Danh sach don');
            $headers=['order_code'=>'Mã đơn','customer_name'=>'Khách hàng','customer_email'=>'Email','customer_phone'=>'SĐT','subtotal'=>'Tạm tính','discount_amount'=>'Giảm giá','shipping_fee'=>'Phí ship','total_amount'=>'Tổng tiền','status'=>'Trạng thái','payment_status'=>'Thanh toán','created_at'=>'Ngày tạo'];
            $sheet->fromArray(array_values($headers),null,'A1');if($rows)$sheet->fromArray(array_map('array_values',$rows),null,'A2');
            $sheet->getStyle('A1:K1')->getFont()->setBold(true);foreach(range('A','K') as $col)$sheet->getColumnDimension($col)->setAutoSize(true);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');header('Content-Disposition: attachment; filename="huong-report-'.$from.'-'.$to.'.xlsx"');
            $writer=new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book);$writer->save('php://output');exit;
        }
        // Phương án dự phòng khi chưa cài PhpSpreadsheet: một CSV có hai phần dữ liệu.
        header('Content-Type: text/csv; charset=UTF-8');header('Content-Disposition: attachment; filename="huong-report-'.$from.'-'.$to.'.csv"');$out=fopen('php://output','wb');fwrite($out,"\xEF\xBB\xBF");
        fputcsv($out,['BÁO CÁO DOANH THU THEO NGÀY HOÀN THÀNH']);fputcsv($out,['Ngày hoàn thành','Số đơn hoàn thành','Doanh thu (VNĐ)']);foreach($dailyRows as $row)fputcsv($out,[$row['report_date'],$row['order_count'],$row['revenue']]);
        fputcsv($out,[]);fputcsv($out,['DANH SÁCH ĐƠN THEO NGÀY TẠO']);fputcsv($out,['Mã đơn','Khách hàng','Email','SĐT','Tạm tính','Giảm giá','Phí ship','Tổng tiền','Trạng thái','Thanh toán','Ngày tạo']);foreach($rows as $row)fputcsv($out,array_values($row));fclose($out);exit;
    }

    private function resourceDefinitions(): array
    {
        $statusActive=['active'=>'Hoạt động','inactive'=>'Ngừng hoạt động'];
        return [
            'categories'=>['title'=>'Danh mục','table'=>'categories','list'=>'SELECT c.id,c.name,c.slug,c.status,c.sort_order,p.name parent_name FROM categories c LEFT JOIN categories p ON p.id=c.parent_id ORDER BY c.sort_order,c.name','fields'=>[
                ['name'=>'name','label'=>'Tên danh mục','type'=>'text','required'=>true],['name'=>'slug','label'=>'Slug','type'=>'text'],['name'=>'parent_id','label'=>'Danh mục cha ID','type'=>'number'],['name'=>'description','label'=>'Mô tả','type'=>'textarea'],['name'=>'status','label'=>'Trạng thái','type'=>'select','options'=>$statusActive],['name'=>'sort_order','label'=>'Thứ tự','type'=>'number']]],
            'brands'=>['title'=>'Thương hiệu','table'=>'brands','list'=>'SELECT id,name,slug,country,status FROM brands ORDER BY name','fields'=>[
                ['name'=>'name','label'=>'Tên thương hiệu','type'=>'text','required'=>true],['name'=>'slug','label'=>'Slug','type'=>'text'],['name'=>'country','label'=>'Quốc gia','type'=>'text'],['name'=>'description','label'=>'Mô tả','type'=>'textarea'],['name'=>'status','label'=>'Trạng thái','type'=>'select','options'=>$statusActive]]],
            'notes'=>['title'=>'Nhóm hương','table'=>'fragrance_notes','list'=>'SELECT id,name,slug,family,description FROM fragrance_notes ORDER BY family,name','fields'=>[
                ['name'=>'name','label'=>'Tên nốt hương','type'=>'text','required'=>true],['name'=>'slug','label'=>'Slug','type'=>'text'],['name'=>'family','label'=>'Nhóm hương','type'=>'text'],['name'=>'description','label'=>'Mô tả','type'=>'textarea']]],
            'coupons'=>['title'=>'Mã giảm giá','table'=>'coupons','list'=>'SELECT id,code,discount_type,discount_value,min_order_value,used_count,usage_limit,status,expires_at FROM coupons ORDER BY created_at DESC','fields'=>[
                ['name'=>'code','label'=>'Mã coupon','type'=>'text','required'=>true],['name'=>'description','label'=>'Mô tả','type'=>'text'],['name'=>'discount_type','label'=>'Loại giảm','type'=>'select','options'=>['percent'=>'Phần trăm','fixed'=>'Số tiền','freeship'=>'Miễn phí ship']],['name'=>'discount_value','label'=>'Giá trị giảm','type'=>'number'],['name'=>'min_order_value','label'=>'Đơn tối thiểu','type'=>'number'],['name'=>'max_discount','label'=>'Giảm tối đa','type'=>'number'],['name'=>'usage_limit','label'=>'Giới hạn lượt dùng','type'=>'number'],['name'=>'used_count','label'=>'Đã sử dụng','type'=>'number'],['name'=>'starts_at','label'=>'Bắt đầu','type'=>'datetime-local'],['name'=>'expires_at','label'=>'Hết hạn','type'=>'datetime-local'],['name'=>'status','label'=>'Trạng thái','type'=>'select','options'=>$statusActive]]],
            'banners'=>['title'=>'Banner','table'=>'banners','list'=>'SELECT id,title,position,sort_order,status,starts_at,ends_at FROM banners ORDER BY sort_order,id DESC','uploadField'=>'image','imageColumn'=>'image_path','fields'=>[
                ['name'=>'title','label'=>'Tiêu đề','type'=>'text','required'=>true],['name'=>'subtitle','label'=>'Mô tả ngắn','type'=>'text'],['name'=>'image','label'=>'Ảnh banner','type'=>'file'],['name'=>'link_url','label'=>'Liên kết','type'=>'text'],['name'=>'position','label'=>'Vị trí','type'=>'select','options'=>['home'=>'Trang chủ','campaign'=>'Chiến dịch','category'=>'Danh mục']],['name'=>'sort_order','label'=>'Thứ tự','type'=>'number'],['name'=>'starts_at','label'=>'Bắt đầu','type'=>'datetime-local'],['name'=>'ends_at','label'=>'Kết thúc','type'=>'datetime-local'],['name'=>'status','label'=>'Trạng thái','type'=>'select','options'=>$statusActive]]],
            'posts'=>['title'=>'Bài viết','table'=>'posts','list'=>'SELECT id,title,slug,status,published_at,created_at FROM posts ORDER BY updated_at DESC','uploadField'=>'cover','imageColumn'=>'cover_image','fields'=>[
                ['name'=>'title','label'=>'Tiêu đề','type'=>'text','required'=>true],['name'=>'slug','label'=>'Slug','type'=>'text'],['name'=>'excerpt','label'=>'Mô tả ngắn','type'=>'textarea'],['name'=>'content','label'=>'Nội dung','type'=>'richtext'],['name'=>'cover','label'=>'Ảnh bìa','type'=>'file'],['name'=>'status','label'=>'Trạng thái','type'=>'select','options'=>['draft'=>'Bản nháp','published'=>'Đã xuất bản','archived'=>'Lưu trữ']],['name'=>'published_at','label'=>'Ngày xuất bản','type'=>'datetime-local']]],
            'shipping'=>['title'=>'Cấu hình ship','table'=>'shipping_rates','list'=>'SELECT id,name,province,min_weight_gram,max_weight_gram,fee,estimated_days,status FROM shipping_rates ORDER BY province,name','fields'=>[
                ['name'=>'name','label'=>'Tên tuyến','type'=>'text','required'=>true],['name'=>'province','label'=>'Tỉnh/thành (trống = tất cả)','type'=>'text'],['name'=>'min_weight_gram','label'=>'Khối lượng tối thiểu (g)','type'=>'number'],['name'=>'max_weight_gram','label'=>'Khối lượng tối đa (g)','type'=>'number'],['name'=>'fee','label'=>'Phí (VNĐ)','type'=>'number','required'=>true],['name'=>'estimated_days','label'=>'Thời gian dự kiến','type'=>'text'],['name'=>'status','label'=>'Trạng thái','type'=>'select','options'=>$statusActive]]],
            'users'=>['title'=>'Người dùng & phân quyền','table'=>'users','list'=>'SELECT id,name,email,phone,role,status,loyalty_points,created_at FROM users ORDER BY created_at DESC','fields'=>[
                ['name'=>'name','label'=>'Họ tên','type'=>'text','required'=>true],['name'=>'email','label'=>'Email','type'=>'email','required'=>true],['name'=>'phone','label'=>'Số điện thoại','type'=>'text'],['name'=>'role','label'=>'Vai trò','type'=>'select','options'=>['customer'=>'Khách hàng','staff'=>'Nhân viên','admin'=>'Admin']],['name'=>'status','label'=>'Trạng thái','type'=>'select','options'=>['active'=>'Hoạt động','inactive'=>'Không hoạt động','banned'=>'Bị khóa']],['name'=>'password','label'=>'Mật khẩu (để trống khi không đổi)','type'=>'password']]],
        ];
    }

    private function guardPost(string $return): void
    {
        if(!$this->verifyCsrf()){flash('error','Phiên biểu mẫu hết hạn hoặc CSRF không hợp lệ.');redirect($return);}
    }
    private function isAdmin(): bool { return strtolower(trim((string)($_SESSION['user']['role']??'')))==='admin'; }
    private function logAdmin(string $action,?string $entityType=null,?int $entityId=null,?string $details=null): void
    {
        try{$q=Database::connection()->prepare('INSERT INTO admin_activity_logs(user_id,action,entity_type,entity_id,details,ip_address) VALUES(?,?,?,?,?,?)');$q->execute([(int)($_SESSION['user']['id']??0)?:null,$action,$entityType,$entityId,$details,substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)?:null]);}catch(Throwable){/* Log phụ không được làm hỏng thao tác nghiệp vụ nếu migration chưa chạy. */}
    }
    private function validDateRange(string $from,string $to): bool
    { $a=\DateTimeImmutable::createFromFormat('!Y-m-d',$from);$b=\DateTimeImmutable::createFromFormat('!Y-m-d',$to);return $a&&$b&&$a->format('Y-m-d')===$from&&$b->format('Y-m-d')===$to&&$from<=$to&&$a->diff($b)->days<=366; }
    private function normalizeFiles(mixed $input): array
    { if(!is_array($input)||!isset($input['name'])||!is_array($input['name']))return [];$out=[];foreach($input['name'] as $i=>$name){$err=(int)($input['error'][$i]??UPLOAD_ERR_NO_FILE);if($err===UPLOAD_ERR_NO_FILE)continue;$out[]=['name'=>$name,'type'=>$input['type'][$i]??'','tmp_name'=>$input['tmp_name'][$i]??'','error'=>$err,'size'=>(int)($input['size'][$i]??0)];}return $out; }
    private function validateImage(array $f): void
    { try { (new ImageService())->validateUploadedFile($f); } catch (Throwable $e) { security_log('upload.failed', ['path' => (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), 'reason' => $e->getMessage(), 'size' => (int)($f['size'] ?? 0)]); throw $e; } }
    private function saveProductImage(array $f): array { return (new ImageService())->storeUploaded($f, 'products'); }
    private function saveGenericImage(array $f,string $module): string { return (new ImageService())->storeUploaded($f, $module)['main']; }

}
