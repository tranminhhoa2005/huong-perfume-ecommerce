<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use PDO;
use Throwable;

final class ReviewController extends Controller
{
    public function store(string $slug): never
    {
        if(!$this->verifyCsrf()){flash('error','Phiên biểu mẫu hết hạn.');redirect('san-pham/'.$slug);}
        $db=Database::connection();$userId=(int)($_SESSION['user']['id']??0);
        $q=$db->prepare("SELECT id,name FROM products WHERE slug=? AND status='active' LIMIT 1");$q->execute([$slug]);$product=$q->fetch();
        if(!$product){flash('error','Không tìm thấy sản phẩm.');redirect('san-pham');}
        $rating=(int)($_POST['rating']??0);$title=trim((string)($_POST['title']??''));$content=trim((string)($_POST['content']??''));
        if($rating<1||$rating>5||mb_strlen($content)<5||mb_strlen($content)>5000||mb_strlen($title)>180){flash('error','Đánh giá cần từ 5 đến 5.000 ký tự, tiêu đề tối đa 180 ký tự và số sao từ 1 đến 5.');redirect('san-pham/'.$slug.'#reviews');}
        $q=$db->prepare("SELECT o.id,o.order_code FROM orders o JOIN order_items oi ON oi.order_id=o.id JOIN product_variants v ON v.id=oi.variant_id WHERE o.user_id=? AND o.status='completed' AND v.product_id=? AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.user_id=o.user_id AND r.order_id=o.id AND r.product_id=v.product_id) ORDER BY o.updated_at DESC LIMIT 1");
        $q->execute([$userId,(int)$product['id']]);$eligible=$q->fetch();
        if(!$eligible){flash('error','Bạn chỉ có thể đánh giá sau khi mua sản phẩm và đơn hàng đã hoàn thành.');redirect('san-pham/'.$slug.'#reviews');}
        $files=$this->normalizeFiles($_FILES['images']??[]);
        if(count($files)>3){flash('error','Mỗi đánh giá được tải tối đa 3 ảnh.');redirect('san-pham/'.$slug.'#reviews');}
        try { foreach($files as $file)$this->validateImage($file); }
        catch(Throwable $e){flash('error',$e->getMessage());redirect('san-pham/'.$slug.'#reviews');}
        $saved=[];$db->beginTransaction();
        try{
            // Re-check và khóa đơn ngay trong transaction để trạng thái không đổi giữa lúc xác thực và ghi review.
            $lock=$db->prepare("SELECT o.id FROM orders o JOIN order_items oi ON oi.order_id=o.id JOIN product_variants v ON v.id=oi.variant_id WHERE o.id=? AND o.user_id=? AND o.status='completed' AND v.product_id=? AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.user_id=o.user_id AND r.order_id=o.id AND r.product_id=v.product_id) FOR UPDATE");
            $lock->execute([(int)$eligible['id'],$userId,(int)$product['id']]);$lockedOrderId=(int)$lock->fetchColumn();
            if($lockedOrderId<1)throw new \RuntimeException('Đơn hàng không còn đủ điều kiện đánh giá.');
            $q=$db->prepare("INSERT INTO reviews(product_id,user_id,order_id,rating,title,content,status) VALUES(?,?,?,?,?,?,'pending')");
            $q->execute([(int)$product['id'],$userId,$lockedOrderId,$rating,$title?:null,$content]);$reviewId=(int)$db->lastInsertId();
            foreach($files as $index=>$file){$path=$this->storeResizedImage($file);$saved[]=$path;$q=$db->prepare('INSERT INTO review_images(review_id,image_path,sort_order) VALUES(?,?,?)');$q->execute([$reviewId,$path,$index]);}
            $db->commit();flash('success','Đã gửi đánh giá. Nội dung sẽ hiển thị sau khi quản trị viên duyệt.');
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();foreach($saved as $path){$full=dirname(__DIR__,2).'/public/'.$path;if(is_file($full))@unlink($full);}flash('error',$e instanceof \RuntimeException?$e->getMessage():'Không thể lưu đánh giá. Vui lòng thử lại.');}
        redirect('san-pham/'.$slug.'#reviews');
    }

    private function normalizeFiles(mixed $input): array
    {
        if(!is_array($input)||empty($input)||!isset($input['name'])||!is_array($input['name']))return [];$files=[];
        foreach($input['name'] as $i=>$name){$error=(int)($input['error'][$i]??UPLOAD_ERR_NO_FILE);if($error===UPLOAD_ERR_NO_FILE)continue;$files[]=['name'=>$name,'type'=>$input['type'][$i]??'','tmp_name'=>$input['tmp_name'][$i]??'','error'=>$error,'size'=>(int)($input['size'][$i]??0)];}
        return $files;
    }
    private function validateImage(array $file): void
    {
        if(($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new \RuntimeException('Một ảnh tải lên bị lỗi.');
        if(($file['size']??0)>5*1024*1024)throw new \RuntimeException('Mỗi ảnh tối đa 5 MB.');
        if(!is_uploaded_file((string)$file['tmp_name']))throw new \RuntimeException('Tệp tải lên không hợp lệ.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if(!in_array($mime,['image/jpeg','image/png','image/webp'],true))throw new \RuntimeException('Chỉ nhận ảnh JPG, PNG hoặc WEBP.');
        if(!function_exists('imagecreatetruecolor')||!function_exists('imagecopyresampled'))throw new \RuntimeException('PHP GD chưa được bật. Hãy bật extension GD trong XAMPP để tải ảnh đánh giá.');
        $info=@getimagesize($file['tmp_name']);if(!$info||$info[0]<1||$info[1]<1||$info[0]>10000||$info[1]>10000)throw new \RuntimeException('Kích thước ảnh không hợp lệ.');
    }
    private function storeResizedImage(array $file): string
    {
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $source=match($mime){'image/jpeg'=>@imagecreatefromjpeg($file['tmp_name']),'image/png'=>@imagecreatefrompng($file['tmp_name']),'image/webp'=>function_exists('imagecreatefromwebp')?@imagecreatefromwebp($file['tmp_name']):false,default=>false};
        if(!$source)throw new \RuntimeException('Không đọc được ảnh.');
        $width=imagesx($source);$height=imagesy($source);$scale=min(1,1400/max($width,$height));$newW=max(1,(int)round($width*$scale));$newH=max(1,(int)round($height*$scale));
        $target=imagecreatetruecolor($newW,$newH);$white=imagecolorallocate($target,255,255,255);imagefill($target,0,0,$white);imagecopyresampled($target,$source,0,0,0,0,$newW,$newH,$width,$height);
        $dir=dirname(__DIR__,2).'/public/uploads/reviews';if(!is_dir($dir)&&!mkdir($dir,0775,true)&&!is_dir($dir))throw new \RuntimeException('Không tạo được thư mục upload.');
        $filename='review_'.bin2hex(random_bytes(16)).'.jpg';$full=$dir.'/'.$filename;$ok=imagejpeg($target,$full,85);imagedestroy($source);imagedestroy($target);
        if(!$ok)throw new \RuntimeException('Không lưu được ảnh.');return 'uploads/reviews/'.$filename;
    }
}
