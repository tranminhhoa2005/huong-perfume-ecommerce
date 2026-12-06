<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database;

final class WishlistController extends Controller
{
    public function toggle(): string
    {
        if(!$this->verifyCsrf())return $this->json(['error'=>'CSRF token không hợp lệ.'],419);
        if(empty($_SESSION['user']['id']))return $this->json(['error'=>'Vui lòng đăng nhập để dùng danh sách yêu thích.','login_url'=>url('dang-nhap')],401);
        $productId=(int)($_POST['product_id']??0);$userId=(int)$_SESSION['user']['id'];if($productId<1)return $this->json(['error'=>'Sản phẩm không hợp lệ.'],422);
        $db=Database::connection();$q=$db->prepare('SELECT id FROM products WHERE id=? AND status=\'active\' LIMIT 1');$q->execute([$productId]);if(!$q->fetchColumn())return $this->json(['error'=>'Sản phẩm không còn khả dụng.'],404);
        $q=$db->prepare('SELECT id FROM wishlists WHERE user_id=? AND product_id=? LIMIT 1');$q->execute([$userId,$productId]);
        if($q->fetchColumn()){$q=$db->prepare('DELETE FROM wishlists WHERE user_id=? AND product_id=?');$q->execute([$userId,$productId]);return $this->json(['active'=>false,'message'=>'Đã xóa khỏi yêu thích.']);}
        $q=$db->prepare('INSERT IGNORE INTO wishlists(user_id,product_id) VALUES(?,?)');$q->execute([$userId,$productId]);return $this->json(['active'=>true,'message'=>'Đã thêm vào yêu thích.']);
    }
}
