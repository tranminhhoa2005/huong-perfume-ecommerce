USE huong_shop;

-- Chạy một lần sau các migration Giai đoạn 2, 3, 4 và 5.
-- MySQL/MariaDB hỗ trợ MODIFY ENUM cho coupon freeship.
ALTER TABLE coupons MODIFY discount_type ENUM('percent','fixed','freeship') NOT NULL;
ALTER TABLE reviews ADD COLUMN admin_reply TEXT NULL AFTER content;

CREATE TABLE IF NOT EXISTS order_internal_notes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  note TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_order_internal_notes_order(order_id, created_at),
  CONSTRAINT fk_order_internal_notes_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_order_internal_notes_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admin_activity_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(80) NULL,
  entity_id BIGINT UNSIGNED NULL,
  details TEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_admin_activity_user_date(user_id, created_at),
  INDEX idx_admin_activity_entity(entity_type, entity_id),
  CONSTRAINT fk_admin_activity_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
