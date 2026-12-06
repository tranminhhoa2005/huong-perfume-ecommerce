-- Mã thử nghiệm tuỳ chọn cho Giai đoạn 4. Chạy sau phase4_checkout.sql.
USE huong_shop;
INSERT INTO coupons (code,description,discount_type,discount_value,min_order_value,max_discount,usage_limit,starts_at,expires_at,status)
VALUES
('HUONG10','Mã thử nghiệm giảm 10%', 'percent', 10, 100000, 200000, 100, NOW(), DATE_ADD(NOW(), INTERVAL 90 DAY), 'active'),
('HUONG50K','Mã thử nghiệm giảm 50.000đ', 'fixed', 50000, 300000, NULL, 100, NOW(), DATE_ADD(NOW(), INTERVAL 90 DAY), 'active'),
('MIENSHIP','Mã thử nghiệm miễn phí vận chuyển', 'freeship', 0, 200000, NULL, 100, NOW(), DATE_ADD(NOW(), INTERVAL 90 DAY), 'active')
ON DUPLICATE KEY UPDATE description=VALUES(description),discount_type=VALUES(discount_type),discount_value=VALUES(discount_value),min_order_value=VALUES(min_order_value),max_discount=VALUES(max_discount),usage_limit=VALUES(usage_limit),starts_at=VALUES(starts_at),expires_at=VALUES(expires_at),status='active';
