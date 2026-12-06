USE huong_shop;

-- Cột đếm đơn vị đã bán phục vụ sắp xếp bán chạy. Chạy migration một lần.
ALTER TABLE products ADD COLUMN sold_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER is_featured;

-- Chỉ mục hỗ trợ lọc và truy vấn chi tiết sản phẩm.
CREATE INDEX idx_products_origin ON products(origin);
CREATE INDEX idx_product_images_primary ON product_images(product_id, is_primary, sort_order);
CREATE INDEX idx_variants_size_price ON product_variants(size_ml, price, status);
