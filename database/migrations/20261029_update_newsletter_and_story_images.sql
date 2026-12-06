-- Cập nhật ảnh nền khu vực newsletter được xử lý trong CSS.
-- Gán ảnh bìa thật cho các bài viết mẫu để trang quản trị và trang blog cùng dùng được.
UPDATE posts SET cover_image = 'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=1200&q=85' WHERE slug = 'cach-chon-nuoc-hoa-theo-mua';
UPDATE posts SET cover_image = 'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1200&q=85' WHERE slug = 'hieu-ve-tang-huong';
UPDATE posts SET cover_image = 'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=1200&q=85' WHERE slug = 'edt-va-edp-khac-nhau';
UPDATE posts SET cover_image = 'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?auto=format&fit=crop&w=1200&q=85' WHERE slug = 'bi-quyet-luu-huong-lau';
UPDATE posts SET cover_image = 'https://images.unsplash.com/photo-1615634260167-c8cdede054de?auto=format&fit=crop&w=1200&q=85' WHERE slug = 'mui-huong-dac-trung';
