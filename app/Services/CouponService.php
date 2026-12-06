<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use RuntimeException;

final class CouponService
{
    public function __construct(private ?PDO $db = null) { $this->db ??= Database::connection(); }

    public function validate(string $code, float $subtotal, bool $forUpdate = false): array
    {
        $code = strtoupper(trim($code));
        if ($code === '' || strlen($code) > 60) throw new RuntimeException('Vui lòng nhập mã giảm giá hợp lệ.');
        $sql = "SELECT * FROM coupons WHERE code=? AND status='active' LIMIT 1".($forUpdate ? ' FOR UPDATE' : '');
        $q = $this->db->prepare($sql); $q->execute([$code]); $coupon = $q->fetch();
        if (!$coupon) throw new RuntimeException('Mã giảm giá không tồn tại hoặc đã ngừng áp dụng.');
        $now = time();
        if (!empty($coupon['starts_at']) && strtotime((string)$coupon['starts_at']) > $now) throw new RuntimeException('Mã giảm giá chưa đến thời gian áp dụng.');
        if (!empty($coupon['expires_at']) && strtotime((string)$coupon['expires_at']) < $now) throw new RuntimeException('Mã giảm giá đã hết hạn.');
        if ($coupon['usage_limit'] !== null && (int)$coupon['used_count'] >= (int)$coupon['usage_limit']) throw new RuntimeException('Mã giảm giá đã hết lượt sử dụng.');
        if ($subtotal < (float)$coupon['min_order_value']) throw new RuntimeException('Đơn hàng cần đạt tối thiểu '.money_format_vnd($coupon['min_order_value']).' để dùng mã này.');
        if (!in_array($coupon['discount_type'], ['percent','fixed','freeship'], true)) throw new RuntimeException('Loại mã giảm giá chưa được hỗ trợ.');
        return $coupon;
    }

    public function discount(array $coupon, float $subtotal): float
    {
        $type = (string)$coupon['discount_type'];
        if ($type === 'freeship') return 0.0;
        if ($type === 'percent') {
            $amount = $subtotal * (float)$coupon['discount_value'] / 100;
            if ($coupon['max_discount'] !== null) $amount = min($amount, (float)$coupon['max_discount']);
        } else {
            $amount = min($subtotal, (float)$coupon['discount_value']);
        }
        return round(max(0, min($subtotal, $amount)), 2);
    }

    public function applied(float $subtotal): ?array
    {
        $code = (string)($_SESSION['coupon_code'] ?? '');
        if ($code === '') return null;
        try {
            $coupon = $this->validate($code, $subtotal);
            return ['coupon'=>$coupon,'discount'=>$this->discount($coupon,$subtotal),'freeship'=>$coupon['discount_type']==='freeship'];
        } catch (RuntimeException $e) {
            unset($_SESSION['coupon_code']);
            return null;
        }
    }
}
