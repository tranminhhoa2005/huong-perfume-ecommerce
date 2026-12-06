-- Giai đoạn 4: chạy đúng một lần sau phase3_products.sql.
USE huong_shop;

ALTER TABLE coupons
  MODIFY COLUMN discount_type ENUM('percent','fixed','freeship') NOT NULL;

ALTER TABLE orders
  ADD COLUMN order_access_hash CHAR(64) NULL AFTER placed_at;

CREATE INDEX idx_orders_order_access_hash ON orders(order_access_hash);
