<?php
declare(strict_types=1);
namespace App\Controllers;
use App\Core\Controller;
use App\Core\Database;
use Throwable;

final class AdminReviewController extends Controller
{
    public function index(): string
    {
        $status=(string)($_GET['status']??'pending');if(!in_array($status,['pending','approved','rejected'],true))$status='pending';
        $q=Database::connection()->prepare('SELECT r.id,r.rating,r.title,r.content,r.admin_reply,r.status,r.created_at,p.name product_name,p.slug product_slug,u.name user_name,o.order_code FROM reviews r JOIN products p ON p.id=r.product_id LEFT JOIN users u ON u.id=r.user_id LEFT JOIN orders o ON o.id=r.order_id WHERE r.status=? ORDER BY r.created_at DESC LIMIT 100');$q->execute([$status]);$reviews=$q->fetchAll();
        foreach($reviews as &$review){$i=Database::connection()->prepare('SELECT image_path FROM review_images WHERE review_id=? ORDER BY sort_order,id');$i->execute([(int)$review['id']]);$review['images']=$i->fetchAll(\PDO::FETCH_COLUMN);}unset($review);
        return $this->render('admin/reviews',['title'=>'Quản lý đánh giá','reviews'=>$reviews,'status'=>$status], 'layouts/admin');
    }
    public function updateStatus(string $id): never
    {
        if(!$this->verifyCsrf()){flash('error','Phiên biểu mẫu hết hạn.');redirect('admin/reviews');}
        $status=(string)($_POST['status']??'');$reply=trim((string)($_POST['admin_reply']??''));if(!in_array($status,['approved','rejected'],true)){flash('error','Trạng thái đánh giá không hợp lệ.');redirect('admin/reviews');}
        try{$q=Database::connection()->prepare('UPDATE reviews SET status=?,admin_reply=?,updated_at=NOW() WHERE id=?');$q->execute([$status,$reply?:null,(int)$id]);flash($q->rowCount()||$reply!==''?'success':'error',$q->rowCount()||$reply!==''?'Đã lưu trạng thái và phản hồi.':'Không tìm thấy đánh giá hoặc không có thay đổi.');}catch(Throwable){flash('error','Không thể cập nhật đánh giá. Hãy chạy migration Giai đoạn 6.');}redirect('admin/reviews?status='.$status);
    }
}
