-- Hương: thay ảnh SVG minh họa của 20 sản phẩm mẫu bằng ảnh chai nước hoa thật.
-- Chạy một lần trên database huong_shop hiện tại. Không thay đổi schema.
START TRANSACTION;
UPDATE product_images SET image_path = CASE product_id
  WHEN 1 THEN 'https://perfumes.ec/cdn/shop/files/ChanelBleuDeChanel100ml.png?v=1700319988'
  WHEN 2 THEN 'https://escentual.com/cdn/shop/files/dior_sauvage_eau_de_parfum_spray_200ml_2024.png?v=1729190092&width=1920'
  WHEN 3 THEN 'https://1.bp.blogspot.com/-CmcTbyDG95I/YOxlf36N9-I/AAAAAAAAaJk/9WzkjHM2wsYttAcOzEIMw36X66xGZjNEQCNcBGAsYHQ/s1000/1803%2B-%2BDior%2BHomme%2BIntense%2B%25282011%2529.jpg'
  WHEN 4 THEN 'https://cdn2.parfumdreams.de/image/product/24351-24949-7-46.webp'
  WHEN 5 THEN 'https://assets.woolworthsstatic.co.za/Eau-De-Toilette-Spray-50ml-503694470.jpg?V=Zver&o=eyJidWNrZXQiOiJ3dy1vbmxpbmUtaW1hZ2UtcmVzaXplIiwia2V5IjoiaW1hZ2VzL2VsYXN0aWNlcmEvcHJvZHVjdHMvaGVyby8yMDIxLTAxLTI4LzUwMzY5NDQ3MF81ME1MX2hlcm8uanBnIn0&q=75'
  WHEN 6 THEN 'https://shopatshams.com.pk/cdn/shop/files/3348900871991_4e88ebfb-2dbc-4494-814f-0200dfccb619_1024x1024.jpg?v=1698665528'
  WHEN 7 THEN 'https://media.ulta.com/i/ulta/2553366?fmt=auto&h=800&w=800'
  WHEN 8 THEN 'https://beautyhouse.com/cdn/shop/files/01bdmtewnr.jpg?v=1760981447&width=1492'
  WHEN 9 THEN 'https://hips.hearstapps.com/vader-prod.s3.amazonaws.com/1670444842-screen-shot-2022-12-07-at-3-26-38-pm-1670444827.png?crop=1.00xw%3A1.00xh%3B0%2C0&resize=980%3A%2A'
  WHEN 10 THEN 'https://www.sephora.com.tr/on/demandware.static/-/Sites-masterCatalog_Sephora/default/dw8df5a09e/images/hi-res/SKU/SKU_1096/477954_swatch.jpg'
  WHEN 11 THEN 'https://images.matas.dk/encode/690251122257_3_20250711180200.jpg'
  WHEN 12 THEN 'https://images.matas.dk/encode/3614273185820_2_20250425180300.jpg'
  WHEN 13 THEN 'https://cdn.salla.sa/GqxZz/dmE0qWJ5xypwBYnQTJwgqR6AuCeAXv76rr3MSuh8.jpg'
  WHEN 14 THEN 'https://www.spacenk.com/on/demandware.static/-/Sites-spacenkmastercatalog/default/dw14cf4933/products/MAISON_M/UK200028402_MAISON_M.jpg'
  WHEN 15 THEN 'https://pic12.secooimg.com/imgextra/1/0/57/55/1VMOZP97415d8705454aeeb0b11f5dd1e0155c.jpg'
  WHEN 16 THEN 'https://img.myshopline.com/image/skuImg/2004129914/1674805255704/25a0c488df0f48828c13ffeea8ce9d3c.jpeg?h=2000&w=2000'
  WHEN 17 THEN 'https://fragmetics.com/cdn/shop/files/L_Homme_Le_Parfum_for_Men_by_Yves_Saint_Laurent_100_ml_-1.jpg?v=1722946661'
  WHEN 18 THEN 'https://www.atticadps.gr/images/h2160/4/jpg/files/products/690251009459/10.jpg'
  WHEN 19 THEN 'https://www.spacenk.com/on/demandware.static/-/Sites-spacenkmastercatalog/default/dwb4518318/products/MAISON_M/UK200028404_MAISON_M.jpg'
  WHEN 20 THEN 'https://media.ulta.com/i/ulta/2551550'
  ELSE image_path END,
  alt_text = CASE product_id
  WHEN 1 THEN 'Bleu de Chanel'
  WHEN 2 THEN 'Sauvage Eau de Parfum'
  WHEN 3 THEN 'Dior Homme Intense'
  WHEN 4 THEN 'Coco Mademoiselle'
  WHEN 5 THEN 'Chance Eau Tendre'
  WHEN 6 THEN 'Miss Dior Blooming Bouquet'
  WHEN 7 THEN 'Libre Eau de Parfum'
  WHEN 8 THEN 'Y Eau de Parfum'
  WHEN 9 THEN 'Wood Sage & Sea Salt'
  WHEN 10 THEN 'English Pear & Freesia'
  WHEN 11 THEN 'Myrrh & Tonka'
  WHEN 12 THEN 'Lazy Sunday Morning'
  WHEN 13 THEN 'By the Fireplace'
  WHEN 14 THEN 'Jazz Club'
  WHEN 15 THEN 'Chance Eau Fraîche'
  WHEN 16 THEN 'Allure Homme Sport'
  WHEN 17 THEN 'L’Homme Le Parfum'
  WHEN 18 THEN 'Pomegranate Noir'
  WHEN 19 THEN 'Replica Sailing Day'
  WHEN 20 THEN 'Gabrielle Essence'
  ELSE alt_text END
WHERE is_primary = 1 AND product_id BETWEEN 1 AND 20;
DELETE FROM product_images WHERE product_id BETWEEN 1 AND 20 AND is_primary=0;
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (1,'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (1,'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (2,'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (2,'https://images.unsplash.com/photo-1590736969955-71cc94901144?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (3,'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (3,'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (4,'https://images.unsplash.com/photo-1590736969955-71cc94901144?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (4,'https://images.unsplash.com/photo-1615634260167-c8cdede054de?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (5,'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (5,'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (6,'https://images.unsplash.com/photo-1615634260167-c8cdede054de?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (6,'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (7,'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (7,'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (8,'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (8,'https://images.unsplash.com/photo-1590736969955-71cc94901144?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (9,'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (9,'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (10,'https://images.unsplash.com/photo-1590736969955-71cc94901144?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (10,'https://images.unsplash.com/photo-1615634260167-c8cdede054de?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (11,'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (11,'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (12,'https://images.unsplash.com/photo-1615634260167-c8cdede054de?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (12,'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (13,'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (13,'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (14,'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (14,'https://images.unsplash.com/photo-1590736969955-71cc94901144?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (15,'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (15,'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (16,'https://images.unsplash.com/photo-1590736969955-71cc94901144?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (16,'https://images.unsplash.com/photo-1615634260167-c8cdede054de?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (17,'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (17,'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (18,'https://images.unsplash.com/photo-1615634260167-c8cdede054de?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (18,'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (19,'https://images.unsplash.com/photo-1594035910387-fea47794261f?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (19,'https://images.unsplash.com/photo-1592945403244-b3fbafd7f539?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (20,'https://images.unsplash.com/photo-1541643600914-78b084683601?auto=format&fit=crop&w=1200&q=85','Cảm hứng mùi hương - ảnh phong cách',1,0);
INSERT INTO product_images (product_id,image_path,alt_text,sort_order,is_primary) VALUES (20,'https://images.unsplash.com/photo-1590736969955-71cc94901144?auto=format&fit=crop&w=1200&q=85','Không gian hương thơm - ảnh biên tập',2,0);
COMMIT;

