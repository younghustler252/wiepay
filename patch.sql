-- Wiepay image-reference recovery patch
-- Generated from the supplied project archive. Safe to run more than once.
-- BACK UP your live database first. This restores image references only; it does not restore deleted orders/users/etc.

-- Product: Aurora X1 Phone
UPDATE product_images SET path='storage/uploads/products/2026/10/4a51695fc65bf26bf82a17651f977917.png', original_name='aurora-x1-phone.png', mime_type='image/png', size=4365, position=0, status='visible' WHERE product_id=(SELECT id FROM products WHERE slug='aurora-x1-phone') AND position=0;
INSERT INTO product_images (product_id,path,original_name,mime_type,size,position,status,created_at) SELECT id,'storage/uploads/products/2026/10/4a51695fc65bf26bf82a17651f977917.png','aurora-x1-phone.png','image/png',4365,0,'visible','2026-10-18 17:37:03' FROM products WHERE slug='aurora-x1-phone' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id=products.id AND position=0);

-- Product: Aurora Lite Phone
UPDATE product_images SET path='storage/uploads/products/2026/10/997c42678c244318d071e0df9f211065.png', original_name='aurora-lite-phone.png', mime_type='image/png', size=4340, position=0, status='visible' WHERE product_id=(SELECT id FROM products WHERE slug='aurora-lite-phone') AND position=0;
INSERT INTO product_images (product_id,path,original_name,mime_type,size,position,status,created_at) SELECT id,'storage/uploads/products/2026/10/997c42678c244318d071e0df9f211065.png','aurora-lite-phone.png','image/png',4340,0,'visible','2026-10-18 17:37:03' FROM products WHERE slug='aurora-lite-phone' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id=products.id AND position=0);

-- Product: Nimbus Pro 14 Laptop
UPDATE product_images SET path='storage/uploads/products/2026/10/ef248befeb6d1c0a5257bf26d1e976c6.png', original_name='nimbus-pro-14-laptop.png', mime_type='image/png', size=4444, position=0, status='visible' WHERE product_id=(SELECT id FROM products WHERE slug='nimbus-pro-14-laptop') AND position=0;
INSERT INTO product_images (product_id,path,original_name,mime_type,size,position,status,created_at) SELECT id,'storage/uploads/products/2026/10/ef248befeb6d1c0a5257bf26d1e976c6.png','nimbus-pro-14-laptop.png','image/png',4444,0,'visible','2026-10-18 17:37:03' FROM products WHERE slug='nimbus-pro-14-laptop' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id=products.id AND position=0);

-- Product: Nimbus Air 13 Laptop
UPDATE product_images SET path='storage/uploads/products/2026/10/2bab77be527b080c6ddf0482526da3b5.png', original_name='nimbus-air-13-laptop.png', mime_type='image/png', size=4379, position=0, status='visible' WHERE product_id=(SELECT id FROM products WHERE slug='nimbus-air-13-laptop') AND position=0;
INSERT INTO product_images (product_id,path,original_name,mime_type,size,position,status,created_at) SELECT id,'storage/uploads/products/2026/10/2bab77be527b080c6ddf0482526da3b5.png','nimbus-air-13-laptop.png','image/png',4379,0,'visible','2026-10-18 17:37:03' FROM products WHERE slug='nimbus-air-13-laptop' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id=products.id AND position=0);

-- Product: Echo Studio Headphones
UPDATE product_images SET path='storage/uploads/products/2026/10/02b6565d61937176fca5cfa8c257a917.png', original_name='echo-studio-headphones.png', mime_type='image/png', size=4480, position=0, status='visible' WHERE product_id=(SELECT id FROM products WHERE slug='echo-studio-headphones') AND position=0;
INSERT INTO product_images (product_id,path,original_name,mime_type,size,position,status,created_at) SELECT id,'storage/uploads/products/2026/10/02b6565d61937176fca5cfa8c257a917.png','echo-studio-headphones.png','image/png',4480,0,'visible','2026-10-18 17:37:03' FROM products WHERE slug='echo-studio-headphones' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id=products.id AND position=0);

-- Product: Echo Buds Wireless
UPDATE product_images SET path='storage/uploads/products/2026/10/e33616e39938fc610efef8d8c8522ce0.png', original_name='echo-buds-wireless.png', mime_type='image/png', size=4465, position=0, status='visible' WHERE product_id=(SELECT id FROM products WHERE slug='echo-buds-wireless') AND position=0;
INSERT INTO product_images (product_id,path,original_name,mime_type,size,position,status,created_at) SELECT id,'storage/uploads/products/2026/10/e33616e39938fc610efef8d8c8522ce0.png','echo-buds-wireless.png','image/png',4465,0,'visible','2026-10-18 17:37:03' FROM products WHERE slug='echo-buds-wireless' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id=products.id AND position=0);

-- Product: Braided USB-C Cable
UPDATE product_images SET path='storage/uploads/products/2026/10/19216238bfb2d095a9db1dbdc88c0081.png', original_name='braided-usb-c-cable.png', mime_type='image/png', size=4408, position=0, status='visible' WHERE product_id=(SELECT id FROM products WHERE slug='braided-usb-c-cable') AND position=0;
INSERT INTO product_images (product_id,path,original_name,mime_type,size,position,status,created_at) SELECT id,'storage/uploads/products/2026/10/19216238bfb2d095a9db1dbdc88c0081.png','braided-usb-c-cable.png','image/png',4408,0,'visible','2026-10-18 17:37:04' FROM products WHERE slug='braided-usb-c-cable' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id=products.id AND position=0);

-- Product: Anywhere Power Bank
UPDATE product_images SET path='storage/uploads/products/2026/10/91f748e276b806ad8a60508b5ac66fdf.png', original_name='anywhere-power-bank.png', mime_type='image/png', size=4503, position=0, status='visible' WHERE product_id=(SELECT id FROM products WHERE slug='anywhere-power-bank') AND position=0;
INSERT INTO product_images (product_id,path,original_name,mime_type,size,position,status,created_at) SELECT id,'storage/uploads/products/2026/10/91f748e276b806ad8a60508b5ac66fdf.png','anywhere-power-bank.png','image/png',4503,0,'visible','2026-10-18 17:37:04' FROM products WHERE slug='anywhere-power-bank' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id=products.id AND position=0);

-- Product: Desk Stand for Laptops
UPDATE product_images SET path='storage/uploads/products/2026/10/53799cce7764e926de9080a9a9e1e3ba.png', original_name='desk-stand-for-laptops.png', mime_type='image/png', size=4495, position=0, status='visible' WHERE product_id=(SELECT id FROM products WHERE slug='desk-stand-for-laptops') AND position=0;
INSERT INTO product_images (product_id,path,original_name,mime_type,size,position,status,created_at) SELECT id,'storage/uploads/products/2026/10/53799cce7764e926de9080a9a9e1e3ba.png','desk-stand-for-laptops.png','image/png',4495,0,'visible','2026-10-18 17:37:04' FROM products WHERE slug='desk-stand-for-laptops' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id=products.id AND position=0);

-- Product: Aurora Fold Phone
UPDATE product_images SET path='storage/uploads/products/2026/10/af1e6183fa0c0fe82a52d08c672827f1.png', original_name='aurora-fold-phone.png', mime_type='image/png', size=4339, position=0, status='visible' WHERE product_id=(SELECT id FROM products WHERE slug='aurora-fold-phone') AND position=0;
INSERT INTO product_images (product_id,path,original_name,mime_type,size,position,status,created_at) SELECT id,'storage/uploads/products/2026/10/af1e6183fa0c0fe82a52d08c672827f1.png','aurora-fold-phone.png','image/png',4339,0,'visible','2026-10-18 17:37:04' FROM products WHERE slug='aurora-fold-phone' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id=products.id AND position=0);

-- Product: Solar Lantern
UPDATE product_images SET path='storage/uploads/products/2026/10/904ef7d6863190e4fe364eb62b5f4da9.png', original_name='solar-lantern.png', mime_type='image/png', size=4230, position=0, status='visible' WHERE product_id=(SELECT id FROM products WHERE slug='solar-lantern') AND position=0;
INSERT INTO product_images (product_id,path,original_name,mime_type,size,position,status,created_at) SELECT id,'storage/uploads/products/2026/10/904ef7d6863190e4fe364eb62b5f4da9.png','solar-lantern.png','image/png',4230,0,'visible','2026-10-18 17:37:04' FROM products WHERE slug='solar-lantern' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id=products.id AND position=0);

UPDATE categories SET image_path='storage/uploads/categories/2026/10/20ac65e593d4decfcbd092c2fd804e2f.png', image_mime='image/png' WHERE slug='phones';
UPDATE categories SET image_path='storage/uploads/categories/2026/10/11912ec0e3183c2672804de87dd11b00.png', image_mime='image/png' WHERE slug='laptops';
UPDATE categories SET image_path='storage/uploads/categories/2026/10/af8778ca64099948a6b41cce7d489aaa.png', image_mime='image/png' WHERE slug='audio';
UPDATE categories SET image_path='storage/uploads/categories/2026/10/7a5e13745d28cf6e9b449fd35825df12.png', image_mime='image/png' WHERE slug='accessories';

UPDATE banner_slides SET subtitle='Flagship handsets with a full year of warranty, shipped the same day.', image_path='storage/uploads/banners/2026/10/25db816004b4d46ff2fe86c2748f95d5.png', image_mime='image/png', link_url='/products?category=phones', link_label='See the phones', position=1, status='visible' WHERE title='Phones that keep up';
INSERT INTO banner_slides (title,subtitle,image_path,image_mime,link_url,link_label,position,status,created_at) SELECT 'Phones that keep up','Flagship handsets with a full year of warranty, shipped the same day.','storage/uploads/banners/2026/10/25db816004b4d46ff2fe86c2748f95d5.png','image/png','/products?category=phones','See the phones',1,'visible','2026-10-18 17:37:02' WHERE NOT EXISTS (SELECT 1 FROM banner_slides WHERE title='Phones that keep up');

UPDATE banner_slides SET subtitle='Headphones and speakers picked for battery life over marketing.', image_path='storage/uploads/banners/2026/10/4a03b79ae258a8a3027b0495a9854c84.png', image_mime='image/png', link_url='/products?category=audio', link_label='Shop audio', position=2, status='visible' WHERE title='Sound for the commute';
INSERT INTO banner_slides (title,subtitle,image_path,image_mime,link_url,link_label,position,status,created_at) SELECT 'Sound for the commute','Headphones and speakers picked for battery life over marketing.','storage/uploads/banners/2026/10/4a03b79ae258a8a3027b0495a9854c84.png','image/png','/products?category=audio','Shop audio',2,'visible','2026-10-18 17:37:02' WHERE NOT EXISTS (SELECT 1 FROM banner_slides WHERE title='Sound for the commute');

