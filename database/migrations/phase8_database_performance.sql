-- HƯƠNG: migration tối ưu truy vấn (MySQL 8.0+).
-- Backup database trước khi chạy. Các index đơn/unique được kiểm tra trong huong_shop.sql:
-- products.slug (UNIQUE), brand_id, category_id, status; product_variants.sku (UNIQUE);
-- orders.order_code (UNIQUE, tên cột thực tế thay cho orders.code), user_id, status;
-- order_items.order_id; reviews(product_id,status); carts.user_id; coupons.code (UNIQUE).
-- Chỉ bổ sung composite index mới tại đây để tránh tạo index trùng.

SET @schema_name = DATABASE();
SET @idx_exists = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=@schema_name AND table_name='products' AND index_name='idx_products_catalog_filter');
SET @ddl = IF(@idx_exists=0,
 'CREATE INDEX idx_products_catalog_filter ON products(status, brand_id, category_id, gender, concentration)',
 'SELECT "idx_products_catalog_filter already exists"');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Hỗ trợ lookup biến thể theo sản phẩm/trạng thái và lọc giá/dung tích.
SET @idx_exists = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=@schema_name AND table_name='product_variants' AND index_name='idx_variants_catalog_price_size');
SET @ddl = IF(@idx_exists=0,
 'CREATE INDEX idx_variants_catalog_price_size ON product_variants(product_id, status, price, size_ml)',
 'SELECT "idx_variants_catalog_price_size already exists"');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Hỗ trợ truy vấn sản phẩm nổi bật và sitemap; không thay thế index status hiện có.
SET @idx_exists = (SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=@schema_name AND table_name='products' AND index_name='idx_products_status_created');
SET @ddl = IF(@idx_exists=0,
 'CREATE INDEX idx_products_status_created ON products(status, created_at, id)',
 'SELECT "idx_products_status_created already exists"');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;


-- Bảng tổng hợp để sort bestseller/rating mà không quét order_items/reviews mỗi request.
CREATE TABLE IF NOT EXISTS product_stats (
  product_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  sold_count BIGINT UNSIGNED NOT NULL DEFAULT 0,
  rating_avg DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  review_count INT UNSIGNED NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_product_stats_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_product_stats_sold(sold_count),
  INDEX idx_product_stats_rating(rating_avg)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Khởi tạo dữ liệu thống kê; có thể chạy lại an toàn.
INSERT INTO product_stats(product_id,sold_count,rating_avg,review_count)
SELECT p.id,
 COALESCE((SELECT SUM(oi.quantity) FROM order_items oi JOIN orders o ON o.id=oi.order_id JOIN product_variants pv ON pv.id=oi.variant_id WHERE pv.product_id=p.id AND o.status='completed'),0),
 COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.product_id=p.id AND r.status='approved'),0),
 COALESCE((SELECT COUNT(*) FROM reviews r WHERE r.product_id=p.id AND r.status='approved'),0)
FROM products p
ON DUPLICATE KEY UPDATE sold_count=VALUES(sold_count),rating_avg=VALUES(rating_avg),review_count=VALUES(review_count),updated_at=CURRENT_TIMESTAMP;
