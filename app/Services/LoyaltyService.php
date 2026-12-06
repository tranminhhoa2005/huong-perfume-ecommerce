<?php
declare(strict_types=1);
namespace App\Services;

use PDO;

/** Cộng/thu hồi điểm theo giao dịch có khóa duy nhất theo đơn và loại giao dịch. */
final class LoyaltyService
{
    public function __construct(private PDO $db) {}

    /** Gọi trong transaction đang mở sau khi đơn được chuyển sang completed. */
    public function awardForCompletedOrder(int $orderId): int
    {
        $q=$this->db->prepare("SELECT id,user_id,status,total_amount FROM orders WHERE id=? FOR UPDATE");
        $q->execute([$orderId]); $order=$q->fetch(PDO::FETCH_ASSOC);
        if (!$order || $order['status']!=='completed' || empty($order['user_id'])) return 0;
        $points=(int)floor(((float)$order['total_amount'])/10000);
        $q=$this->db->prepare("INSERT IGNORE INTO loyalty_transactions(user_id,order_id,transaction_type,points,eligible_amount,note) VALUES(?,?,'earn',?,?,?)");
        $q->execute([(int)$order['user_id'],$orderId,$points,(float)$order['total_amount'],'Tích điểm đơn hàng hoàn thành']);
        if ($q->rowCount()===1) {
            $u=$this->db->prepare('UPDATE users SET loyalty_points=loyalty_points+? WHERE id=?');
            $u->execute([$points,(int)$order['user_id']]);
            return $points;
        }
        return 0;
    }

    /** Thu hồi điểm khi admin hoàn tiền đơn đã từng được hoàn thành; mỗi đơn tối đa một lần. */
    public function reverseForRefundedOrder(int $orderId): int
    {
        $q=$this->db->prepare("SELECT user_id,points,eligible_amount FROM loyalty_transactions WHERE order_id=? AND transaction_type='earn' FOR UPDATE");
        $q->execute([$orderId]); $earned=$q->fetch(PDO::FETCH_ASSOC);
        if (!$earned || (int)$earned['points']<=0) return 0;
        $points=(int)$earned['points'];
        $q=$this->db->prepare("INSERT IGNORE INTO loyalty_transactions(user_id,order_id,transaction_type,points,eligible_amount,note) VALUES(?,?,'reverse',?,?,?)");
        $q->execute([(int)$earned['user_id'],$orderId,-$points,(float)$earned['eligible_amount'],'Thu hồi điểm do đơn hàng hoàn tiền']);
        if($q->rowCount()===1){$u=$this->db->prepare('UPDATE users SET loyalty_points=IF(loyalty_points>=?,loyalty_points-?,0) WHERE id=?');$u->execute([$points,$points,(int)$earned['user_id']]);return $points;}
        return 0;
    }

    public static function tier(float $completedSpend): array
    {
        if ($completedSpend >= 20000000) return ['name'=>'Kim cương','code'=>'diamond','next'=>null,'remaining'=>0];
        if ($completedSpend >= 5000000) return ['name'=>'Vàng','code'=>'gold','next'=>20000000,'remaining'=>max(0,20000000-$completedSpend)];
        return ['name'=>'Bạc','code'=>'silver','next'=>5000000,'remaining'=>max(0,5000000-$completedSpend)];
    }
}
