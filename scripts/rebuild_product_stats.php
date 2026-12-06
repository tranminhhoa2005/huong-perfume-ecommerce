<?php
declare(strict_types=1);
// Chạy bằng CLI: php scripts/rebuild_product_stats.php
require dirname(__DIR__) . '/vendor/autoload.php';
use App\Core\Database;
$db = Database::connection();
$sql = "INSERT INTO product_stats(product_id,sold_count,rating_avg,review_count)
SELECT p.id,
 COALESCE((SELECT SUM(oi.quantity) FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN product_variants pv ON pv.id=oi.variant_id WHERE pv.product_id=p.id AND o.status='completed'),0),
 COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.product_id=p.id AND r.status='approved'),0),
 COALESCE((SELECT COUNT(*) FROM reviews r WHERE r.product_id=p.id AND r.status='approved'),0)
FROM products p
ON DUPLICATE KEY UPDATE sold_count=VALUES(sold_count),rating_avg=VALUES(rating_avg),review_count=VALUES(review_count),updated_at=CURRENT_TIMESTAMP";
$db->exec($sql);
echo "Đã cập nhật product_stats\n";
