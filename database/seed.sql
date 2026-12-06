SET NAMES utf8mb4;
USE huong_shop;
INSERT INTO users (name,email,password,role,status) VALUES ('Quản trị Hương','admin@huong.vn','$2y$12$.bJzQ7dMDEp5fTAXy9QnPuBewV61zK1H.s.GmRaScAIAdgv2.Ntna','admin','active');
INSERT INTO brands (name,slug,country,description) VALUES
('Chanel','chanel','Pháp','Thương hiệu nước hoa được tuyển chọn tại Hương.'),
('Dior','dior','Pháp','Thương hiệu nước hoa được tuyển chọn tại Hương.'),
('Yves Saint Laurent','yves-saint-laurent','Pháp','Thương hiệu nước hoa được tuyển chọn tại Hương.'),
('Jo Malone London','jo-malone-london','Anh','Thương hiệu nước hoa được tuyển chọn tại Hương.'),
('Maison Margiela','maison-margiela','Pháp','Thương hiệu nước hoa được tuyển chọn tại Hương.');
INSERT INTO categories (name,slug,description,sort_order) VALUES
('Nước hoa nam','nuoc-hoa-nam','Danh mục Nước hoa nam',1),
('Nước hoa nữ','nuoc-hoa-nu','Danh mục Nước hoa nữ',2),
('Unisex','unisex','Danh mục Unisex',3),
('Nước hoa niche','nuoc-hoa-niche','Danh mục Nước hoa niche',4),
('Nước hoa mùa hè','nuoc-hoa-mua-he','Danh mục Nước hoa mùa hè',5),
('Nước hoa mùa đông','nuoc-hoa-mua-dong','Danh mục Nước hoa mùa đông',6),
('Nước hoa văn phòng','nuoc-hoa-van-phong','Danh mục Nước hoa văn phòng',7),
('Gift set','gift-set','Danh mục Gift set',8);
INSERT INTO fragrance_notes (name,slug,family) VALUES
('Bergamot','bergamot','Citrus'),
('Chanh','chanh','Citrus'),
('Hoa nhài','hoa-nhai','Floral'),
('Hoa hồng','hoa-hong','Floral'),
('Xạ hương','xa-huong','Musk'),
('Vanilla','vanilla','Sweet'),
('Gỗ đàn hương','go-dan-huong','Woody'),
('Oải hương','oai-huong','Aromatic'),
('Tiêu hồng','tieu-hong','Spicy'),
('Muối biển','muoi-bien','Marine'),
('Iris','iris','Floral'),
('Táo','tao','Fruity');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (1,1,'Bleu de Chanel','bleu-de-chanel','HUONG-001','men','edp','Pháp','Hương gỗ thơm hiện đại, thanh lịch và tự tin.','Chanh, bạc hà','Gừng, nhục đậu khấu','Gỗ đàn hương, tuyết tùng','8-10 giờ','Tỏa hương vừa-mạnh','Xuân, thu, đông','Công sở, hẹn hò','active',1);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (1,'HUONG-001-10',10,420000,462000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (1,'HUONG-001-50',50,2010000,2211000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (1,'HUONG-001-100',100,2940000,3234000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (1,'https://perfumes.ec/cdn/shop/files/ChanelBleuDeChanel100ml.png?v=1700319988','Bleu de Chanel',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (1,2,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (1,5,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (1,7,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (2,1,'Sauvage Eau de Parfum','sauvage-eau-de-parfum','HUONG-002','men','edp','Pháp','Tươi mát của cam bergamot kết hợp vanilla ấm áp.','Bergamot Calabria','Tiêu, oải hương','Vanilla, ambroxan','8-10 giờ','Mạnh','Quanh năm','Hằng ngày, buổi tối','active',1);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (2,'HUONG-002-10',10,450000,495000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (2,'HUONG-002-50',50,2130000,2343000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (2,'HUONG-002-100',100,3090000,3399000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (2,'https://escentual.com/cdn/shop/files/dior_sauvage_eau_de_parfum_spray_200ml_2024.png?v=1729190092&width=1920','Sauvage Eau de Parfum',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (2,3,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (2,6,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (2,8,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (2,1,'Dior Homme Intense','dior-homme-intense','HUONG-003','men','parfum','Pháp','Phấn iris sang trọng trên nền gỗ và hổ phách.','Oải hương','Iris, ambrette','Gỗ tuyết tùng, vetiver','9-12 giờ','Vừa-mạnh','Thu, đông','Sự kiện, buổi tối','active',1);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (3,'HUONG-003-10',10,480000,528000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (3,'HUONG-003-50',50,2250000,2475000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (3,'HUONG-003-100',100,3240000,3564000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (3,'https://1.bp.blogspot.com/-CmcTbyDG95I/YOxlf36N9-I/AAAAAAAAaJk/9WzkjHM2wsYttAcOzEIMw36X66xGZjNEQCNcBGAsYHQ/s1000/1803%2B-%2BDior%2BHomme%2BIntense%2B%25282011%2529.jpg','Dior Homme Intense',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (3,4,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (3,7,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (3,9,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (1,2,'Coco Mademoiselle','coco-mademoiselle','HUONG-004','women','edp','Pháp','Chypre cam quýt quyến rũ, thanh lịch và hiện đại.','Cam, bergamot','Hoa hồng, nhài','Hoắc hương, vetiver','8-10 giờ','Vừa','Quanh năm','Công sở, tiệc','active',1);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (4,'HUONG-004-10',10,510000,561000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (4,'HUONG-004-50',50,2370000,2607000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (4,'HUONG-004-100',100,3390000,3729000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (4,'https://cdn2.parfumdreams.de/image/product/24351-24949-7-46.webp','Coco Mademoiselle',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (4,5,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (4,8,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (4,10,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (1,2,'Chance Eau Tendre','chance-eau-tendre','HUONG-005','women','edt','Pháp','Hương trái cây hoa nhẹ nhàng, tươi sáng.','Bưởi, mộc qua','Hoa nhài, lục bình','Xạ hương trắng, iris','5-7 giờ','Nhẹ-vừa','Xuân, hè','Hằng ngày, hẹn hò','active',1);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (5,'HUONG-005-10',10,390000,429000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (5,'HUONG-005-50',50,2490000,2739000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (5,'HUONG-005-100',100,3540000,3894000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (5,'https://assets.woolworthsstatic.co.za/Eau-De-Toilette-Spray-50ml-503694470.jpg?V=Zver&o=eyJidWNrZXQiOiJ3dy1vbmxpbmUtaW1hZ2UtcmVzaXplIiwia2V5IjoiaW1hZ2VzL2VsYXN0aWNlcmEvcHJvZHVjdHMvaGVyby8yMDIxLTAxLTI4LzUwMzY5NDQ3MF81ME1MX2hlcm8uanBnIn0&q=75','Chance Eau Tendre',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (5,6,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (5,9,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (5,11,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (2,2,'Miss Dior Blooming Bouquet','miss-dior-blooming-bouquet','HUONG-006','women','edt','Pháp','Bó hoa mẫu đơn và hồng dịu dàng, nữ tính.','Cam bergamot','Mẫu đơn, hoa hồng','Xạ hương trắng','4-6 giờ','Nhẹ','Xuân, hè','Hằng ngày','active',1);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (6,'HUONG-006-10',10,420000,462000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (6,'HUONG-006-50',50,2610000,2871000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (6,'HUONG-006-100',100,2790000,3069000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (6,'https://shopatshams.com.pk/cdn/shop/files/3348900871991_4e88ebfb-2dbc-4494-814f-0200dfccb619_1024x1024.jpg?v=1698665528','Miss Dior Blooming Bouquet',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (6,7,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (6,10,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (6,12,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (3,2,'Libre Eau de Parfum','libre-eau-de-parfum','HUONG-007','women','edp','Pháp','Oải hương và hoa cam tạo nên nét tự do táo bạo.','Cam mandarin','Oải hương, hoa cam','Vanilla, xạ hương','7-9 giờ','Vừa-mạnh','Thu, đông','Tiệc, hẹn hò','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (7,'HUONG-007-10',10,450000,495000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (7,'HUONG-007-50',50,1890000,2079000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (7,'HUONG-007-100',100,2940000,3234000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (7,'https://media.ulta.com/i/ulta/2553366?fmt=auto&h=800&w=800','Libre Eau de Parfum',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (7,8,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (7,11,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (7,1,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (3,1,'Y Eau de Parfum','y-eau-de-parfum','HUONG-008','men','edp','Pháp','Táo xanh tươi mát hòa cùng gỗ và xô thơm.','Táo, bergamot','Xô thơm, bách','Gỗ, tonka','8-10 giờ','Mạnh','Quanh năm','Công sở, tiệc','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (8,'HUONG-008-10',10,480000,528000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (8,'HUONG-008-50',50,2010000,2211000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (8,'HUONG-008-100',100,3090000,3399000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (8,'https://beautyhouse.com/cdn/shop/files/01bdmtewnr.jpg?v=1760981447&width=1492','Y Eau de Parfum',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (8,9,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (8,12,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (8,2,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (4,3,'Wood Sage & Sea Salt','wood-sage-sea-salt','HUONG-009','unisex','edt','Anh','Mùi biển mặn mà, khoáng chất và cây xô thơm.','Ambrette','Muối biển, xô thơm','Gỗ lũa','4-6 giờ','Nhẹ','Xuân, hè','Dạo phố, nghỉ dưỡng','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (9,'HUONG-009-10',10,510000,561000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (9,'HUONG-009-50',50,2130000,2343000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (9,'HUONG-009-100',100,3240000,3564000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (9,'https://hips.hearstapps.com/vader-prod.s3.amazonaws.com/1670444842-screen-shot-2022-12-07-at-3-26-38-pm-1670444827.png?crop=1.00xw%3A1.00xh%3B0%2C0&resize=980%3A%2A','Wood Sage & Sea Salt',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (9,10,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (9,1,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (9,3,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (4,2,'English Pear & Freesia','english-pear-freesia','HUONG-010','women','edc','Anh','Lê chín và hoa lan Nam Phi thanh thoát.','Lê, dưa','Lan Nam Phi','Hoắc hương, xạ hương','4-6 giờ','Nhẹ-vừa','Xuân, thu','Hằng ngày','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (10,'HUONG-010-10',10,390000,429000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (10,'HUONG-010-50',50,2250000,2475000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (10,'HUONG-010-100',100,3390000,3729000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (10,'https://www.sephora.com.tr/on/demandware.static/-/Sites-masterCatalog_Sephora/default/dw8df5a09e/images/hi-res/SKU/SKU_1096/477954_swatch.jpg','English Pear & Freesia',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (10,11,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (10,2,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (10,4,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (4,3,'Myrrh & Tonka','myrrh-tonka','HUONG-011','unisex','cologne','Anh','Nhựa thơm ấm áp, tonka ngọt và mịn.','Hoa oải hương','Nhựa myrrh','Đậu tonka, vanilla','7-9 giờ','Vừa','Thu, đông','Buổi tối','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (11,'HUONG-011-10',10,420000,462000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (11,'HUONG-011-50',50,2370000,2607000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (11,'HUONG-011-100',100,3540000,3894000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (11,'https://images.matas.dk/encode/690251122257_3_20250711180200.jpg','Myrrh & Tonka',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (11,12,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (11,3,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (11,5,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (5,3,'Lazy Sunday Morning','lazy-sunday-morning','HUONG-012','unisex','edt','Pháp','Cảm giác ga giường sạch sẽ và nắng sớm dịu dàng.','Lê, aldehyde','Hoa diên vĩ, hoa hồng','Xạ hương trắng, hoắc hương','5-7 giờ','Nhẹ','Xuân, hè','Hằng ngày, văn phòng','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (12,'HUONG-012-10',10,450000,495000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (12,'HUONG-012-50',50,2490000,2739000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (12,'HUONG-012-100',100,2790000,3069000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (12,'https://images.matas.dk/encode/3614273185820_2_20250425180300.jpg','Lazy Sunday Morning',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (12,1,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (12,4,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (12,6,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (5,4,'By the Fireplace','by-the-fireplace','HUONG-013','unisex','edt','Pháp','Khói gỗ, hạt dẻ rang và vanilla ấm áp.','Đinh hương, tiêu hồng','Hạt dẻ, gỗ guaiac','Vanilla, cashmeran','7-9 giờ','Vừa-mạnh','Thu, đông','Buổi tối','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (13,'HUONG-013-10',10,480000,528000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (13,'HUONG-013-50',50,2610000,2871000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (13,'HUONG-013-100',100,2940000,3234000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (13,'https://cdn.salla.sa/GqxZz/dmE0qWJ5xypwBYnQTJwgqR6AuCeAXv76rr3MSuh8.jpg','By the Fireplace',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (13,2,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (13,5,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (13,7,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (5,3,'Jazz Club','jazz-club','HUONG-014','unisex','edt','Pháp','Không khí quán jazz với rum, thuốc lá và vanilla.','Tiêu hồng, neroli','Rum, xô thơm','Lá thuốc lá, vanilla','7-9 giờ','Vừa','Thu, đông','Tiệc, hẹn hò','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (14,'HUONG-014-10',10,510000,561000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (14,'HUONG-014-50',50,1890000,2079000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (14,'HUONG-014-100',100,3090000,3399000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (14,'https://www.spacenk.com/on/demandware.static/-/Sites-spacenkmastercatalog/default/dw14cf4933/products/MAISON_M/UK200028402_MAISON_M.jpg','Jazz Club',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (14,3,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (14,6,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (14,8,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (1,2,'Chance Eau Fraîche','chance-eau-fraiche','HUONG-015','women','edt','Pháp','Cam chanh xanh và gỗ tạo cảm giác sảng khoái.','Chanh, citron','Hoa nhài, lục bình','Gỗ tếch, hổ phách','5-7 giờ','Vừa','Xuân, hè','Công sở','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (15,'HUONG-015-10',10,390000,429000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (15,'HUONG-015-50',50,2010000,2211000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (15,'HUONG-015-100',100,3240000,3564000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (15,'https://pic12.secooimg.com/imgextra/1/0/57/55/1VMOZP97415d8705454aeeb0b11f5dd1e0155c.jpg','Chance Eau Fraîche',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (15,4,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (15,7,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (15,9,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (1,1,'Allure Homme Sport','allure-homme-sport','HUONG-016','men','edt','Pháp','Tươi mát năng động với cam, aldehyde và tonka.','Cam, aldehyde','Tiêu, neroli','Tonka, xạ hương','6-8 giờ','Vừa-mạnh','Xuân, hè','Thể thao, hằng ngày','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (16,'HUONG-016-10',10,420000,462000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (16,'HUONG-016-50',50,2130000,2343000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (16,'HUONG-016-100',100,3390000,3729000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (16,'https://img.myshopline.com/image/skuImg/2004129914/1674805255704/25a0c488df0f48828c13ffeea8ce9d3c.jpeg?h=2000&w=2000','Allure Homme Sport',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (16,5,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (16,8,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (16,10,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (3,1,'Homme Le Parfum','homme-le-parfum','HUONG-017','men','parfum','Pháp','Gỗ, gia vị và hổ phách với chiều sâu thanh lịch.','Cardamom','Oải hương, phong lữ','Gỗ tuyết tùng, ambergris','8-10 giờ','Vừa-mạnh','Thu, đông','Công việc, sự kiện','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (17,'HUONG-017-10',10,450000,495000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (17,'HUONG-017-50',50,2250000,2475000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (17,'HUONG-017-100',100,3540000,3894000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (17,'https://fragmetics.com/cdn/shop/files/L_Homme_Le_Parfum_for_Men_by_Yves_Saint_Laurent_100_ml_-1.jpg?v=1722946661','Homme Le Parfum',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (17,6,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (17,9,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (17,11,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (4,3,'Pomegranate Noir','pomegranate-noir','HUONG-018','unisex','cologne','Anh','Lựu mọng nước kết hợp gỗ cay bí ẩn.','Lựu, mâm xôi','Hoa huệ, đinh hương','Gỗ guaiac, hoắc hương','5-7 giờ','Vừa','Thu, đông','Buổi tối','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (18,'HUONG-018-10',10,480000,528000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (18,'HUONG-018-50',50,2370000,2607000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (18,'HUONG-018-100',100,2790000,3069000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (18,'https://www.atticadps.gr/images/h2160/4/jpg/files/products/690251009459/10.jpg','Pomegranate Noir',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (18,7,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (18,10,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (18,12,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (5,3,'Replica Sailing Day','replica-sailing-day','HUONG-019','unisex','edt','Pháp','Hơi nước biển, gió mát và cảm giác tự do.','Aldehyde, nước biển','Hoa diên vĩ, rau mùi','Gỗ đỏ, ambergris','5-7 giờ','Vừa','Xuân, hè','Du lịch, ban ngày','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (19,'HUONG-019-10',10,510000,561000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (19,'HUONG-019-50',50,2490000,2739000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (19,'HUONG-019-100',100,2940000,3234000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (19,'https://www.spacenk.com/on/demandware.static/-/Sites-spacenkmastercatalog/default/dwb4518318/products/MAISON_M/UK200028404_MAISON_M.jpg','Replica Sailing Day',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (19,8,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (19,11,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (19,1,'base');
INSERT INTO products (brand_id,category_id,name,slug,sku,gender,concentration,origin,description,top_notes,heart_notes,base_notes,longevity,sillage,season,occasion,status,is_featured) VALUES (1,2,'Gabrielle Essence','gabrielle-essence','HUONG-020','women','edp','Pháp','Hoa trắng rạng rỡ trên nền kem mềm mại.','Cam quýt','Hoa nhài, ylang-ylang','Gỗ đàn hương, vanilla','7-9 giờ','Vừa','Xuân, hè','Tiệc, hẹn hò','active',0);
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (20,'HUONG-020-10',10,390000,429000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (20,'HUONG-020-50',50,2610000,2871000,25,'active');
INSERT INTO product_variants (product_id,sku,size_ml,price,compare_price,stock_quantity,status) VALUES (20,'HUONG-020-100',100,3090000,3399000,25,'active');
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (20,'https://media.ulta.com/i/ulta/2551550','Gabrielle Essence',0,1);
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (20,9,'top');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (20,12,'heart');
INSERT INTO product_notes (product_id,note_id,note_stage) VALUES (20,2,'base');
INSERT INTO coupons (code,description,discount_type,discount_value,min_order_value,max_discount,usage_limit,starts_at,expires_at,status) VALUES ('HUONG10','Giảm 10% cho đơn đủ điều kiện','percent',10,500000,200000,500,'2026-01-01 00:00:00','2027-12-31 23:59:59','active'),('HUONG50K','Giảm 50.000đ cho đơn từ 800.000đ','fixed',50000,800000,NULL,300,'2026-01-01 00:00:00','2027-12-31 23:59:59','active'),('WELCOME15','Ưu đãi khách hàng mới','percent',15,1000000,300000,200,'2026-01-01 00:00:00','2027-12-31 23:59:59','active');
INSERT INTO posts (title,slug,excerpt,content,author_id,status,published_at) VALUES
('Cách chọn nước hoa theo mùa','cach-chon-nuoc-hoa-theo-mua','Cẩm nang nước hoa từ Hương.','<p>Khám phá kiến thức và bí quyết chọn nước hoa phù hợp với cá tính của bạn.</p>',1,'published',NOW()),
('Hiểu về tầng hương đầu, giữa và cuối','hieu-ve-tang-huong','Cẩm nang nước hoa từ Hương.','<p>Khám phá kiến thức và bí quyết chọn nước hoa phù hợp với cá tính của bạn.</p>',1,'published',NOW()),
('EDT và EDP khác nhau thế nào?','edt-va-edp-khac-nhau','Cẩm nang nước hoa từ Hương.','<p>Khám phá kiến thức và bí quyết chọn nước hoa phù hợp với cá tính của bạn.</p>',1,'published',NOW()),
('Bí quyết để nước hoa lưu hương lâu','bi-quyet-luu-huong-lau','Cẩm nang nước hoa từ Hương.','<p>Khám phá kiến thức và bí quyết chọn nước hoa phù hợp với cá tính của bạn.</p>',1,'published',NOW()),
('Xây dựng mùi hương đặc trưng của riêng bạn','mui-huong-dac-trung','Cẩm nang nước hoa từ Hương.','<p>Khám phá kiến thức và bí quyết chọn nước hoa phù hợp với cá tính của bạn.</p>',1,'published',NOW());
INSERT INTO banners (title,subtitle,image_path,link_url,position,sort_order,status) VALUES ('Dấu ấn của riêng bạn','Tìm mùi hương kể câu chuyện của bạn','https://images.unsplash.com/photo-1615634260167-c8cdede054de?auto=format&fit=crop&w=1800&q=85','/san-pham','home',1,'active'),('Khám phá tầng hương','Từ tươi mát đến ấm áp','https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1800&q=85','/san-pham','home',2,'active'),('Quà tặng tinh tế','Trao đi một trải nghiệm đáng nhớ','https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?auto=format&fit=crop&w=1800&q=85','/san-pham','home',3,'active');
INSERT INTO shipping_rates (name,province,min_weight_gram,max_weight_gram,fee,estimated_days,status) VALUES ('Nội thành Hà Nội','Hà Nội',0,1000,25000,'1-2 ngày','active'),('Ngoại thành Hà Nội','Hà Nội',1001,5000,35000,'2-3 ngày','active'),('TP. Hồ Chí Minh','TP. Hồ Chí Minh',0,5000,30000,'2-4 ngày','active'),('Các tỉnh miền Bắc',NULL,0,5000,35000,'2-4 ngày','active'),('Các tỉnh miền Trung và Nam',NULL,0,5000,45000,'3-5 ngày','active');

-- Ảnh phụ biên tập cho thư viện sản phẩm mẫu
