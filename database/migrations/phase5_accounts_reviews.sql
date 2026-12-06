USE huong_shop;

-- Chạy một lần sau migration Giai đoạn 4.
ALTER TABLE users ADD COLUMN loyalty_points INT UNSIGNED NOT NULL DEFAULT 0 AFTER status;

CREATE TABLE IF NOT EXISTS review_images (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 review_id BIGINT UNSIGNED NOT NULL,
 image_path VARCHAR(255) NOT NULL,
 sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_review_images_review(review_id),
 CONSTRAINT fk_review_images_review FOREIGN KEY(review_id) REFERENCES reviews(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_status_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 order_id BIGINT UNSIGNED NOT NULL,
 status ENUM('pending','confirmed','processing','shipping','completed','cancelled','refunded') NOT NULL,
 note VARCHAR(255) NULL,
 changed_by BIGINT UNSIGNED NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_order_history_order(order_id,created_at),
 CONSTRAINT fk_order_history_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
 CONSTRAINT fk_order_history_user FOREIGN KEY(changed_by) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS loyalty_transactions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 order_id BIGINT UNSIGNED NOT NULL,
 transaction_type ENUM('earn','reverse') NOT NULL DEFAULT 'earn',
 points INT NOT NULL DEFAULT 0,
 eligible_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
 note VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_loyalty_order_type(order_id,transaction_type),
 INDEX idx_loyalty_user_date(user_id,created_at),
 CONSTRAINT fk_loyalty_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
 CONSTRAINT fk_loyalty_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Cấp điểm cho các đơn đã hoàn thành trước khi cài Giai đoạn 5.
INSERT IGNORE INTO loyalty_transactions(user_id,order_id,transaction_type,points,eligible_amount,note)
SELECT o.user_id,o.id,'earn',FLOOR(o.total_amount/10000),o.total_amount,'Backfill điểm từ đơn hoàn thành trước Giai đoạn 5'
FROM orders o WHERE o.user_id IS NOT NULL AND o.status='completed';
UPDATE users u SET u.loyalty_points=COALESCE((SELECT SUM(lt.points) FROM loyalty_transactions lt WHERE lt.user_id=u.id),0);

-- Backfill trạng thái hiện tại để các đơn đã tồn tại cũng hiện được timeline.
INSERT INTO order_status_history(order_id,status,note,created_at)
SELECT o.id,o.status,'Trạng thái hiện tại trước khi bật lịch sử trạng thái',COALESCE(o.updated_at,o.created_at)
FROM orders o
WHERE NOT EXISTS (SELECT 1 FROM order_status_history h WHERE h.order_id=o.id);

-- Có thể review theo từng đơn hàng đã hoàn thành; kiểm tra quyền mua vẫn được thực hiện trong PHP.
CREATE UNIQUE INDEX uq_reviews_user_order_product ON reviews(user_id,order_id,product_id);
