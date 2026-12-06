<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\CartService;
use App\Services\LoyaltyService;
use PDO;
use Throwable;

final class AccountController extends Controller
{
    private function userId(): int { return (int)($_SESSION['user']['id']??0); }
    private function tokenValid(): bool { return $this->verifyCsrf(); }

    public function index(): string
    {
        $db=Database::connection(); $id=$this->userId();
        $q=$db->prepare("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE user_id=? AND status='completed'"); $q->execute([$id]); $spend=(float)$q->fetchColumn();
        $q=$db->prepare('SELECT name,email,phone,loyalty_points,created_at FROM users WHERE id=?'); $q->execute([$id]); $user=$q->fetch()?:[];
        $tier=LoyaltyService::tier($spend);
        $q=$db->prepare('SELECT COUNT(*) FROM orders WHERE user_id=?'); $q->execute([$id]); $orderCount=(int)$q->fetchColumn();
        $q=$db->prepare('SELECT COUNT(*) FROM wishlists WHERE user_id=?'); $q->execute([$id]); $wishlistCount=(int)$q->fetchColumn();
        return $this->render('account/index',['title'=>'Tài khoản của tôi','user'=>$user,'spend'=>$spend,'tier'=>$tier,'orderCount'=>$orderCount,'wishlistCount'=>$wishlistCount]);
    }

    public function profile(): string
    {
        $q=Database::connection()->prepare('SELECT id,name,email,phone,created_at FROM users WHERE id=?'); $q->execute([$this->userId()]);
        return $this->render('account/profile',['title'=>'Hồ sơ cá nhân','profile'=>$q->fetch()?:[]]);
    }

    public function profileUpdate(): never
    {
        if (!$this->tokenValid()) { flash('error','Phiên biểu mẫu đã hết hạn.'); redirect('tai-khoan/ho-so'); }
        $db=Database::connection(); $id=$this->userId();
        $name=trim((string)($_POST['name']??'')); $email=strtolower(trim((string)($_POST['email']??''))); $phone=trim((string)($_POST['phone']??''));
        if ($name===''||mb_strlen($name)>150||!filter_var($email,FILTER_VALIDATE_EMAIL)||mb_strlen($phone)>30) { flash('error','Vui lòng kiểm tra họ tên, email và số điện thoại.'); redirect('tai-khoan/ho-so'); }
        $q=$db->prepare('SELECT id FROM users WHERE email=? AND id<>? LIMIT 1'); $q->execute([$email,$id]);
        if ($q->fetchColumn()) { flash('error','Email này đã được tài khoản khác sử dụng.'); redirect('tai-khoan/ho-so'); }
        $newPassword=(string)($_POST['new_password']??''); $confirm=(string)($_POST['new_password_confirmation']??'');
        if ($newPassword!=='') {
            $q=$db->prepare('SELECT password FROM users WHERE id=?'); $q->execute([$id]); $currentHash=(string)$q->fetchColumn();
            if (!password_verify((string)($_POST['current_password']??''),$currentHash)) { flash('error','Mật khẩu hiện tại không đúng.'); redirect('tai-khoan/ho-so'); }
            if (strlen($newPassword)<8||!preg_match('/[A-Za-z]/',$newPassword)||!preg_match('/\d/',$newPassword)||$newPassword!==$confirm) { flash('error','Mật khẩu mới cần ít nhất 8 ký tự gồm chữ và số, hai ô phải khớp.'); redirect('tai-khoan/ho-so'); }
            $q=$db->prepare('UPDATE users SET name=?,email=?,phone=?,password=? WHERE id=?'); $q->execute([$name,$email,$phone?:null,password_hash($newPassword,PASSWORD_DEFAULT),$id]);
        } else { $q=$db->prepare('UPDATE users SET name=?,email=?,phone=? WHERE id=?'); $q->execute([$name,$email,$phone?:null,$id]); }
        $_SESSION['user']['name']=$name; $_SESSION['user']['email']=$email;
        flash('success','Hồ sơ đã được cập nhật.'); redirect('tai-khoan/ho-so');
    }

    public function addresses(): string
    {
        $q=Database::connection()->prepare('SELECT * FROM addresses WHERE user_id=? ORDER BY is_default DESC,updated_at DESC,id DESC'); $q->execute([$this->userId()]);
        return $this->render('account/addresses',['title'=>'Sổ địa chỉ','addresses'=>$q->fetchAll()]);
    }

    public function addressStore(): never
    {
        if (!$this->tokenValid()) { flash('error','Phiên biểu mẫu hết hạn.'); redirect('tai-khoan/dia-chi'); }
        $input=$this->addressInput(); $this->validateAddress($input);
        $db=Database::connection(); $db->beginTransaction();
        try {
            $count=$db->prepare('SELECT COUNT(*) FROM addresses WHERE user_id=?'); $count->execute([$this->userId()]);
            $isDefault=!empty($_POST['is_default'])||(int)$count->fetchColumn()===0;
            if ($isDefault) { $q=$db->prepare('UPDATE addresses SET is_default=0 WHERE user_id=?'); $q->execute([$this->userId()]); }
            $q=$db->prepare('INSERT INTO addresses(user_id,recipient_name,phone,province,district,ward,address_line,is_default) VALUES(?,?,?,?,?,?,?,?)');
            $q->execute([$this->userId(),$input['recipient_name'],$input['phone'],$input['province'],$input['district'],$input['ward'],$input['address_line'],$isDefault?1:0]);
            $db->commit(); flash('success','Đã thêm địa chỉ.');
        } catch(Throwable $e) { if($db->inTransaction())$db->rollBack(); flash('error','Không thể lưu địa chỉ. Vui lòng thử lại.'); }
        redirect('tai-khoan/dia-chi');
    }

    public function addressUpdate(string $id): never
    {
        if (!$this->tokenValid()) { flash('error','Phiên biểu mẫu hết hạn.'); redirect('tai-khoan/dia-chi'); }
        $input=$this->addressInput(); $this->validateAddress($input); $db=Database::connection(); $db->beginTransaction();
        try {
            $q=$db->prepare('SELECT id FROM addresses WHERE id=? AND user_id=? FOR UPDATE'); $q->execute([(int)$id,$this->userId()]);
            if (!$q->fetchColumn()) throw new \RuntimeException('Không tìm thấy địa chỉ.');
            if (!empty($_POST['is_default'])) { $q=$db->prepare('UPDATE addresses SET is_default=0 WHERE user_id=?'); $q->execute([$this->userId()]); }
            $q=$db->prepare('UPDATE addresses SET recipient_name=?,phone=?,province=?,district=?,ward=?,address_line=?,is_default=? WHERE id=? AND user_id=?');
            $q->execute([$input['recipient_name'],$input['phone'],$input['province'],$input['district'],$input['ward'],$input['address_line'],!empty($_POST['is_default'])?1:0,(int)$id,$this->userId()]);
            $db->commit(); flash('success','Đã cập nhật địa chỉ.');
        } catch(Throwable $e) { if($db->inTransaction())$db->rollBack(); flash('error',$e->getMessage()==='Không tìm thấy địa chỉ.'?$e->getMessage():'Không thể cập nhật địa chỉ.'); }
        redirect('tai-khoan/dia-chi');
    }

    public function addressDelete(string $id): never
    {
        if (!$this->tokenValid()) { flash('error','Phiên biểu mẫu hết hạn.'); redirect('tai-khoan/dia-chi'); }
        $db=Database::connection();$db->beginTransaction();
        try{$q=$db->prepare('SELECT is_default FROM addresses WHERE id=? AND user_id=? FOR UPDATE');$q->execute([(int)$id,$this->userId()]);$isDefault=$q->fetchColumn();if($isDefault===false)throw new \RuntimeException('Không tìm thấy địa chỉ.');$q=$db->prepare('DELETE FROM addresses WHERE id=? AND user_id=?');$q->execute([(int)$id,$this->userId()]);if((int)$isDefault===1){$q=$db->prepare('SELECT id FROM addresses WHERE user_id=? ORDER BY updated_at DESC,id DESC LIMIT 1');$q->execute([$this->userId()]);$next=$q->fetchColumn();if($next){$q=$db->prepare('UPDATE addresses SET is_default=1 WHERE id=? AND user_id=?');$q->execute([(int)$next,$this->userId()]);}}$db->commit();flash('success','Đã xóa địa chỉ.');}
        catch(Throwable $e){if($db->inTransaction())$db->rollBack();flash('error',$e->getMessage()==='Không tìm thấy địa chỉ.'?$e->getMessage():'Không thể xóa địa chỉ.');}redirect('tai-khoan/dia-chi');
    }

    public function addressDefault(string $id): never
    {
        if (!$this->tokenValid()) { flash('error','Phiên biểu mẫu hết hạn.'); redirect('tai-khoan/dia-chi'); }
        $db=Database::connection(); $db->beginTransaction();
        try { $q=$db->prepare('SELECT id FROM addresses WHERE id=? AND user_id=?'); $q->execute([(int)$id,$this->userId()]); if(!$q->fetchColumn())throw new \RuntimeException(); $q=$db->prepare('UPDATE addresses SET is_default=0 WHERE user_id=?');$q->execute([$this->userId()]);$q=$db->prepare('UPDATE addresses SET is_default=1 WHERE id=? AND user_id=?');$q->execute([(int)$id,$this->userId()]);$db->commit();flash('success','Đã đặt địa chỉ mặc định.'); }
        catch(Throwable) { if($db->inTransaction())$db->rollBack();flash('error','Không thể đặt địa chỉ mặc định.'); }
        redirect('tai-khoan/dia-chi');
    }

    private function addressInput(): array { return ['recipient_name'=>trim((string)($_POST['recipient_name']??'')),'phone'=>trim((string)($_POST['phone']??'')),'province'=>trim((string)($_POST['province']??'')),'district'=>trim((string)($_POST['district']??'')),'ward'=>trim((string)($_POST['ward']??'')),'address_line'=>trim((string)($_POST['address_line']??''))]; }
    private function validateAddress(array $a): void
    {
        foreach ($a as $key=>$value) if ($value==='' || mb_strlen($value)>255) { flash('error','Vui lòng điền đầy đủ và kiểm tra độ dài thông tin địa chỉ.'); redirect('tai-khoan/dia-chi'); }
        if (mb_strlen($a['recipient_name'])>150||mb_strlen($a['phone'])>30||mb_strlen($a['province'])>100||mb_strlen($a['district'])>100||mb_strlen($a['ward'])>100) { flash('error','Một trường địa chỉ vượt quá giới hạn.'); redirect('tai-khoan/dia-chi'); }
    }

    public function orders(): string
    {
        $status=(string)($_GET['status']??''); $allowed=['pending','confirmed','processing','shipping','completed','cancelled','refunded'];
        $sql='SELECT id,order_code,total_amount,status,payment_status,created_at FROM orders WHERE user_id=?'; $params=[$this->userId()];
        if(in_array($status,$allowed,true)){$sql.=' AND status=?';$params[]=$status;} else $status='';
        $sql.=' ORDER BY created_at DESC LIMIT 100'; $q=Database::connection()->prepare($sql);$q->execute($params);
        return $this->render('account/orders',['title'=>'Đơn hàng của tôi','orders'=>$q->fetchAll(),'status'=>$status]);
    }

    public function orderShow(string $code): string
    {
        $db=Database::connection(); $q=$db->prepare('SELECT * FROM orders WHERE order_code=? AND user_id=? LIMIT 1');$q->execute([$code,$this->userId()]);$order=$q->fetch();
        if(!$order){http_response_code(404);return $this->render('errors/404',['title'=>'Không tìm thấy đơn hàng']);}
        $q=$db->prepare('SELECT oi.*,(SELECT pi.image_path FROM product_images pi JOIN product_variants vx ON vx.product_id=pi.product_id WHERE vx.id=oi.variant_id AND pi.is_primary=1 ORDER BY pi.id LIMIT 1) AS image_path FROM order_items oi WHERE oi.order_id=? ORDER BY oi.id');$q->execute([(int)$order['id']]);$items=$q->fetchAll();
        $q=$db->prepare('SELECT status,note,created_at FROM order_status_history WHERE order_id=? ORDER BY created_at ASC,id ASC');$q->execute([(int)$order['id']]);$timeline=$q->fetchAll();
        if(!$timeline)$timeline=[['status'=>$order['status'],'note'=>'Trạng thái hiện tại','created_at'=>$order['updated_at']??$order['created_at']]];
        return $this->render('account/order-show',['title'=>'Đơn hàng '.$code,'order'=>$order,'items'=>$items,'timeline'=>$timeline]);
    }

    public function wishlist(): string
    {
        $q=Database::connection()->prepare("SELECT p.id,p.name,p.slug,b.name AS brand_name,MIN(v.price) AS price,MIN(pi.image_path) AS image,COALESCE(AVG(r.rating),0) AS average_rating,COUNT(DISTINCT r.id) AS review_count,MIN(v.id) AS first_variant_id,MAX(v.stock_quantity) AS stock_quantity,MAX(w.created_at) AS saved_at FROM wishlists w JOIN products p ON p.id=w.product_id JOIN brands b ON b.id=p.brand_id JOIN product_variants v ON v.product_id=p.id AND v.status='active' LEFT JOIN product_images pi ON pi.product_id=p.id AND pi.is_primary=1 LEFT JOIN reviews r ON r.product_id=p.id AND r.status='approved' WHERE w.user_id=? AND p.status='active' GROUP BY p.id,p.name,p.slug,b.name ORDER BY saved_at DESC");
        $q->execute([$this->userId()]); return $this->render('account/wishlist',['title'=>'Sản phẩm yêu thích','products'=>$q->fetchAll()]);
    }

    public function wishlistRemove(): never
    {
        if(!$this->tokenValid()){flash('error','Phiên biểu mẫu hết hạn.');redirect('tai-khoan/yeu-thich');}
        $q=Database::connection()->prepare('DELETE FROM wishlists WHERE user_id=? AND product_id=?');$q->execute([$this->userId(),(int)($_POST['product_id']??0)]);
        flash('success','Đã cập nhật danh sách yêu thích.');redirect('tai-khoan/yeu-thich');
    }

    public function wishlistAddToCart(): never
    {
        if(!$this->tokenValid()){flash('error','Phiên biểu mẫu hết hạn.');redirect('tai-khoan/yeu-thich');}
        $productId=(int)($_POST['product_id']??0);$q=Database::connection()->prepare("SELECT v.id FROM product_variants v JOIN products p ON p.id=v.product_id WHERE p.id=? AND p.status='active' AND v.status='active' AND v.stock_quantity>0 ORDER BY v.size_ml LIMIT 1");$q->execute([$productId]);$variantId=(int)$q->fetchColumn();
        try { if(!$variantId)throw new \RuntimeException('Sản phẩm hiện không có hàng.'); (new CartService())->add($variantId,1); flash('success','Đã thêm sản phẩm vào giỏ hàng.'); }
        catch(Throwable $e){flash('error',$e->getMessage());} redirect('tai-khoan/yeu-thich');
    }
}
