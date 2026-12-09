-- Demo catalogue and the roles the back office grants. Portable across the
-- mysql and sqlite schemas.
--
-- Permissions are not listed here. Each module declares the permissions it owns
-- through PermissionFilter, and install.php syncs those declarations into the
-- permissions and role_permissions tables.

INSERT INTO roles (id, name, slug, description, created_at) VALUES
(1, 'Administrator', 'admin', 'Full access to the back office and every decision in it.', '2026-01-01 09:00:00');
INSERT INTO roles (id, name, slug, description, created_at) VALUES
(2, 'Compliance officer', 'compliance', 'Reviews KYC applications and decides who may sell.', '2026-01-01 09:00:00');
INSERT INTO roles (id, name, slug, description, created_at) VALUES
(3, 'Content moderator', 'moderator', 'Hides products and flags images that break the rules.', '2026-01-01 09:00:00');
INSERT INTO roles (id, name, slug, description, created_at) VALUES
(4, 'Merchant', 'merchant', 'Approved seller who can list products and upload images.', '2026-01-01 09:00:00');
INSERT INTO roles (id, name, slug, description, created_at) VALUES
(5, 'Customer', 'customer', 'Shops, pays and keeps a wallet. No back office access.', '2026-01-01 09:00:00');
INSERT INTO roles (id, name, slug, description, created_at) VALUES
(6, 'Agent', 'agent', 'Handles order fulfilment on the warehouse or packing floor.', '2026-01-01 09:00:00');
INSERT INTO roles (id, name, slug, description, created_at) VALUES
(7, 'Dispatcher', 'dispatcher', 'Coordinates dispatch and last-mile delivery for paid orders.', '2026-01-01 09:00:00');

INSERT INTO categories (id, name, slug) VALUES (1, 'Phones', 'phones');
INSERT INTO categories (id, name, slug) VALUES (2, 'Laptops', 'laptops');
INSERT INTO categories (id, name, slug) VALUES (3, 'Audio', 'audio');
INSERT INTO categories (id, name, slug) VALUES (4, 'Accessories', 'accessories');

INSERT INTO products (id, category_id, name, slug, description, price, stock, created_at) VALUES
(1, 1, 'Aurora X1 Phone', 'aurora-x1-phone', 'Flagship handset with a 6.7 inch display and three day battery life.', 685000.00, 12, '2026-01-05 09:00:00');
INSERT INTO products (id, category_id, name, slug, description, price, stock, created_at) VALUES
(2, 1, 'Aurora Lite Phone', 'aurora-lite-phone', 'Everyday phone with the essentials and a clean software build.', 189500.00, 40, '2026-01-09 09:00:00');
INSERT INTO products (id, category_id, name, slug, description, price, stock, created_at) VALUES
(3, 2, 'Nimbus Pro 14 Laptop', 'nimbus-pro-14-laptop', 'Fourteen inch workstation laptop with 32GB memory and a 1TB drive.', 1450000.00, 7, '2026-01-14 09:00:00');
INSERT INTO products (id, category_id, name, slug, description, price, stock, created_at) VALUES
(4, 2, 'Nimbus Air 13 Laptop', 'nimbus-air-13-laptop', 'Thin and light laptop for writing, browsing and light editing.', 780000.00, 15, '2026-01-20 09:00:00');
INSERT INTO products (id, category_id, name, slug, description, price, stock, created_at) VALUES
(5, 3, 'Echo Studio Headphones', 'echo-studio-headphones', 'Over ear headphones with active noise cancelling and 40 hour playback.', 245000.00, 22, '2026-02-02 09:00:00');
INSERT INTO products (id, category_id, name, slug, description, price, stock, created_at) VALUES
(6, 3, 'Echo Buds Wireless', 'echo-buds-wireless', 'Compact wireless earbuds with a pocket sized charging case.', 68500.00, 60, '2026-02-11 09:00:00');
INSERT INTO products (id, category_id, name, slug, description, price, stock, created_at) VALUES
(7, 4, 'Braided USB-C Cable', 'braided-usb-c-cable', 'Two metre braided cable rated for 100W charging.', 7500.00, 200, '2026-02-18 09:00:00');
INSERT INTO products (id, category_id, name, slug, description, price, stock, created_at) VALUES
(8, 4, 'Anywhere Power Bank', 'anywhere-power-bank', '20000mAh power bank that charges a phone and a laptop at once.', 52000.00, 35, '2026-03-01 09:00:00');
INSERT INTO products (id, category_id, name, slug, description, price, stock, created_at) VALUES
(9, 4, 'Desk Stand for Laptops', 'desk-stand-for-laptops', 'Aluminium stand that lifts a laptop to eye level.', 24000.00, 48, '2026-03-06 09:00:00');
INSERT INTO products (id, category_id, name, slug, description, price, stock, created_at) VALUES
(10, 1, 'Aurora Fold Phone', 'aurora-fold-phone', 'Folding phone with an eight inch inner display.', 1280000.00, 4, '2026-03-12 09:00:00');
