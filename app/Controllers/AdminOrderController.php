<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Services\LoyaltyService;
use PDO;
use RuntimeException;
use Throwable;

final class AdminOrderController extends Controller
{
    private const STATUSES=['pending','confirmed','processing','shipping','completed','cancelled','refunded'];
    private const LABELS=['pending'=>'Chờ xác nhận','confirmed'=>'Đã xác nhận','processing'=>'Đang chuẩn bị','shipping'=>'Đang giao','completed'=>'Hoàn thành','cancelled'=>'Đã hủy','refunded'=>'Hoàn trả'];

    public function index(): string
    {
        $status=(string)($_GET['status']??'');$qText=trim((string)($_GET['q']??''));$params=[];$where=[];
        if(in_array($status,self::STATUSES,true)){$where[]='status=?';$params[]=$status;}else $status='';
        if($qText!==''){$where[]='(order_code LIKE ? OR customer_name LIKE ? OR customer_email LIKE ?)';$s='%'.$qText.'%';array_push($params,$s,$s,$s);}
        $sql='SELECT id,order_code,customer_name,customer_email,total_amount,status,payment_status,created_at FROM orders'.($where?' WHERE '.implode(' AND ',$where):'').' ORDER BY created_at DESC LIMIT 300';$q=Database::connection()->prepare($sql);$q->execute($params);
        return $this->render('admin/orders',['title'=>'Quản lý đơn hàng','orders'=>$q->fetchAll(),'status'=>$status,'search'=>$qText,'statusLabels'=>self::LABELS], 'layouts/admin');
    }

    public function show(string $id): string
    {
        $db=Database::connection();$q=$db->prepare('SELECT o.*,u.name account_name,u.email account_email FROM orders o LEFT JOIN users u ON u.id=o.user_id WHERE o.id=?');$q->execute([(int)$id]);$order=$q->fetch();if(!$order){http_response_code(404);return 'Không tìm thấy đơn hàng.';}
        $q=$db->prepare('SELECT oi.*,v.sku current_sku,(SELECT pi.image_path FROM product_images pi JOIN product_variants vv ON vv.product_id=pi.product_id WHERE vv.id=oi.variant_id ORDER BY pi.is_primary DESC,pi.sort_order LIMIT 1) image FROM order_items oi LEFT JOIN product_variants v ON v.id=oi.variant_id WHERE oi.order_id=? ORDER BY oi.id');$q->execute([(int)$id]);$items=$q->fetchAll();
        $q=$db->prepare('SELECT * FROM order_status_history WHERE order_id=? ORDER BY created_at,id');$q->execute([(int)$id]);$history=$q->fetchAll();
        $q=$db->prepare('SELECT n.*,u.name user_name FROM order_internal_notes n LEFT JOIN users u ON u.id=n.user_id WHERE n.order_id=? ORDER BY n.created_at DESC');$q->execute([(int)$id]);$notes=$q->fetchAll();
        $q=$db->prepare('SELECT * FROM payments WHERE order_id=? ORDER BY created_at DESC');$q->execute([(int)$id]);$payments=$q->fetchAll();
        return $this->render('admin/order-show',['title'=>'Đơn '.$order['order_code'],'order'=>$order,'items'=>$items,'history'=>$history,'internalNotes'=>$notes,'payments'=>$payments,'statusLabels'=>self::LABELS], 'layouts/admin');
    }

    public function invoice(string $id): string
    {
        $db=Database::connection();$q=$db->prepare('SELECT * FROM orders WHERE id=?');$q->execute([(int)$id]);$order=$q->fetch();if(!$order){http_response_code(404);return 'Không tìm thấy đơn hàng.';}$q=$db->prepare('SELECT * FROM order_items WHERE order_id=? ORDER BY id');$q->execute([(int)$id]);$items=$q->fetchAll();
        return $this->render('admin/invoice',['title'=>'Hóa đơn '.$order['order_code'],'order'=>$order,'items'=>$items],null);
    }

    public function addInternalNote(string $id): never
    {
        if(!$this->verifyCsrf()){flash('error','CSRF không hợp lệ.');redirect('admin/orders/'.$id);}$note=trim((string)($_POST['note']??''));if($note===''||mb_strlen($note)>3000){flash('error','Ghi chú nội bộ cần từ 1 đến 3.000 ký tự.');redirect('admin/orders/'.$id);}
        try{$q=Database::connection()->prepare('INSERT INTO order_internal_notes(order_id,user_id,note) SELECT ?,?,? FROM orders WHERE id=?');$q->execute([(int)$id,(int)($_SESSION['user']['id']??0),$note,(int)$id]);if(!$q->rowCount())throw new RuntimeException('Không tìm thấy đơn hàng.');flash('success','Đã thêm ghi chú nội bộ.');}catch(Throwable $e){flash('error',$e instanceof RuntimeException?$e->getMessage():'Không thể lưu ghi chú.');}redirect('admin/orders/'.$id);
    }

    public function updateStatus(string $id): never
    {
        if(!$this->verifyCsrf()){flash('error','Phiên biểu mẫu hết hạn.');redirect('admin/orders');}
        $status=(string)($_POST['status']??'');$note=trim((string)($_POST['note']??''));if(!in_array($status,self::STATUSES,true)){flash('error','Trạng thái không hợp lệ.');redirect('admin/orders');}
        $db=Database::connection();$db->beginTransaction();
        try{
            $q=$db->prepare('SELECT id,order_code,status,user_id,coupon_id,payment_status FROM orders WHERE id=? FOR UPDATE');$q->execute([(int)$id]);$order=$q->fetch(PDO::FETCH_ASSOC);if(!$order)throw new RuntimeException('Không tìm thấy đơn hàng.');$old=(string)$order['status'];
            $allowed=['pending'=>['pending','confirmed','cancelled','refunded'],'confirmed'=>['confirmed','processing','cancelled','refunded'],'processing'=>['processing','shipping','cancelled','refunded'],'shipping'=>['shipping','completed','refunded'],'completed'=>['completed','refunded'],'cancelled'=>['cancelled'],'refunded'=>['refunded']];
            if(!in_array($status,$allowed[$old]??[],true))throw new RuntimeException('Luồng trạng thái không hợp lệ: '.$this->label($old).' → '.$this->label($status).'.');
            if($status==='cancelled' && (string)$order['payment_status']==='paid')throw new RuntimeException('Đơn đã thanh toán. Hãy chuyển sang Hoàn trả thay vì Hủy.');
            if($status==='refunded' && (string)$order['payment_status']!=='paid' && $old!=='completed')throw new RuntimeException('Chỉ hoàn trả đơn đã thanh toán hoặc đã hoàn thành.');
            $db->prepare('UPDATE orders SET status=?,updated_at=NOW() WHERE id=?')->execute([$status,(int)$id]);
            if($old!==$status){$db->prepare('INSERT INTO order_status_history(order_id,status,note,changed_by) VALUES(?,?,?,?)')->execute([(int)$id,$status,$note?:'Cập nhật bởi nhân viên quản trị',(int)($_SESSION['user']['id']??0)?:null]);}
            if($status==='cancelled'&&$old!=='cancelled'){$itemsQ=$db->prepare('SELECT variant_id,quantity FROM order_items WHERE order_id=? AND variant_id IS NOT NULL');$itemsQ->execute([(int)$id]);foreach($itemsQ->fetchAll() as $item){$db->prepare('UPDATE product_variants SET stock_quantity=stock_quantity+? WHERE id=?')->execute([(int)$item['quantity'],(int)$item['variant_id']]);$db->prepare("INSERT INTO stock_movements(variant_id,user_id,movement_type,quantity,reference_type,reference_id,note) VALUES(?,?,'return',?,'order',?,?)")->execute([(int)$item['variant_id'],(int)($_SESSION['user']['id']??0)?:null,(int)$item['quantity'],(int)$id,'Trả kho do hủy đơn '.$order['order_code']]);}if(!empty($order['coupon_id']))$db->prepare('UPDATE coupons SET used_count=GREATEST(used_count-1,0) WHERE id=?')->execute([(int)$order['coupon_id']]);$db->prepare("UPDATE orders SET payment_status='failed' WHERE id=?")->execute([(int)$id]);$db->prepare("UPDATE payments SET status='failed' WHERE order_id=? AND status='pending'")->execute([(int)$id]);}
            $points=0;$reversed=0;if($status==='completed')$points=(new LoyaltyService($db))->awardForCompletedOrder((int)$id);if($status==='refunded'){$db->prepare("UPDATE orders SET payment_status='refunded' WHERE id=?")->execute([(int)$id]);$db->prepare("UPDATE payments SET status='refunded' WHERE order_id=? AND status IN ('success','pending')")->execute([(int)$id]);if(in_array($old,['pending','confirmed','processing'],true)){$itemsQ=$db->prepare('SELECT variant_id,quantity FROM order_items WHERE order_id=? AND variant_id IS NOT NULL');$itemsQ->execute([(int)$id]);foreach($itemsQ->fetchAll() as $item){$db->prepare('UPDATE product_variants SET stock_quantity=stock_quantity+? WHERE id=?')->execute([(int)$item['quantity'],(int)$item['variant_id']]);$db->prepare("INSERT INTO stock_movements(variant_id,user_id,movement_type,quantity,reference_type,reference_id,note) VALUES(?,?,'return',?,'order',?,?)")->execute([(int)$item['variant_id'],(int)($_SESSION['user']['id']??0)?:null,(int)$item['quantity'],(int)$id,'Trả tồn do hoàn tiền trước khi giao '.$order['order_code']]);}if(!empty($order['coupon_id']))$db->prepare('UPDATE coupons SET used_count=GREATEST(used_count-1,0) WHERE id=?')->execute([(int)$order['coupon_id']]);}if($old==='completed')$reversed=(new LoyaltyService($db))->reverseForRefundedOrder((int)$id);}
            try{$db->prepare('INSERT INTO admin_activity_logs(user_id,action,entity_type,entity_id,details,ip_address) VALUES(?,?,?,?,?,?)')->execute([(int)($_SESSION['user']['id']??0),'order.status','order',(int)$id,$old.' -> '.$status,substr((string)($_SERVER['REMOTE_ADDR']??''),0,45)]);}catch(Throwable){}
            $db->commit();flash('success',$old===$status?'Trạng thái đơn hàng không thay đổi.':'Đã cập nhật trạng thái đơn hàng.'.($points>0?' Cộng '.$points.' điểm thưởng.':'').($reversed>0?' Thu hồi '.$reversed.' điểm do hoàn trả.':''));
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();flash('error',$e instanceof RuntimeException?$e->getMessage():'Không thể cập nhật đơn hàng.');}
        redirect('admin/orders/'.$id);
    }
    private function label(string $status): string { return self::LABELS[$status]??$status; }
}
