-- Hương: sửa banner đầu trang và loại bỏ ảnh phụ minh họa không cùng sản phẩm.
-- Chạy một lần trên database huong_shop hiện tại. Không xóa ảnh chính.
START TRANSACTION;

-- Cập nhật ảnh cho 3 slide hiện có để slider không còn dùng SVG cũ.
UPDATE banners
SET image_path = CASE sort_order
  WHEN 1 THEN 'https://images.unsplash.com/photo-1615634260167-c8cdede054de?auto=format&fit=crop&w=1800&q=85'
  WHEN 2 THEN 'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1800&q=85'
  WHEN 3 THEN 'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?auto=format&fit=crop&w=1800&q=85'
  ELSE image_path
END
WHERE position = 'home' AND sort_order IN (1,2,3);

-- Xóa ảnh Unsplash chung đã gắn nhầm làm ảnh phụ của chai nước hoa.
-- Ảnh phụ đúng phải là ảnh cùng SKU: chính diện, góc nghiêng, mặt bên/lưng.
DELETE FROM product_images
WHERE product_id BETWEEN 1 AND 20
  AND is_primary = 0
  AND (image_path LIKE '%images.unsplash.com%');

COMMIT;
