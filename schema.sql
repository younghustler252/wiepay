-- Authoritative schema for the storefront.
-- Every column used by Core/ and Modules/ is defined here. Nothing outside this file.

-- Runtime configuration the back office can change. Names are dotted, matching
-- the section and key they override in config.php, so 'app.name' overlays
-- config.php's app => name. Only names a module declares can be written.
CREATE TABLE settings (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    value TEXT NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY settings_name_unique (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Home page carousel. status is 'visible' or 'hidden'.
CREATE TABLE banner_slides (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(190) NOT NULL,
    subtitle VARCHAR(255) NOT NULL DEFAULT '',
    image_path VARCHAR(255) NOT NULL DEFAULT '',
    image_mime VARCHAR(120) NOT NULL DEFAULT '',
    link_url VARCHAR(255) NOT NULL DEFAULT '',
    link_label VARCHAR(120) NOT NULL DEFAULT '',
    position INT NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'visible',
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY banner_slides_status_index (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE roles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY roles_slug_unique (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE permissions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(160) NOT NULL,
    slug VARCHAR(160) NOT NULL,
    area VARCHAR(80) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY permissions_slug_unique (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE role_permissions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role_id INT UNSIGNED NOT NULL,
    permission_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY role_permissions_unique (role_id, permission_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    -- Optional. Null, never blank, so the unique index allows many without one.
    email VARCHAR(190) NULL,
    password VARCHAR(255) NOT NULL,
    -- What the account signs in with, always as +234...
    phone VARCHAR(20) NOT NULL,
    -- 'customer' or 'seller'. A person who does both holds two accounts, so a
    -- number and an email are unique within a type rather than across both.
    account_type VARCHAR(20) NOT NULL DEFAULT 'customer',
    address VARCHAR(255) NOT NULL DEFAULT '',
    wallet_balance DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    -- What a wallet is called when it is pointed at from outside the account:
    -- printed, scanned off a screen, or quoted down a phone. Null until issued,
    -- which is why the uniqueness is an index rather than a default.
    wallet_code VARCHAR(64) NULL,
    -- Null until the number has been proved with a code sent by SMS. Anything
    -- that moves money into or out of the wallet reads this first.
    phone_verified_at DATETIME NULL,
    role_id INT UNSIGNED NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY users_email_unique (email, account_type),
    UNIQUE KEY users_phone_unique (phone, account_type),
    UNIQUE KEY users_wallet_code_unique (wallet_code),
    KEY users_role_id_index (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One time codes emailed to an address to prove it: verifying a new account, or
-- setting a password nobody can remember. Only the hash is kept, so reading this
-- table hands over nothing, and a code is spent the moment it is accepted.
CREATE TABLE verification_codes (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    purpose VARCHAR(30) NOT NULL,
    code_hash VARCHAR(255) NOT NULL,
    attempts INT NOT NULL DEFAULT 0,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY verification_codes_open_index (user_id, purpose, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One KYC application per user. status drives whether the merchant may sell and
-- whether their products are publicly visible.
CREATE TABLE merchants (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    -- 'individual' or 'business'. Only a business has a CAC number.
    seller_type VARCHAR(20) NOT NULL DEFAULT 'individual',
    business_name VARCHAR(190) NOT NULL,
    registration_number VARCHAR(80) NOT NULL DEFAULT '',
    business_address VARCHAR(255) NOT NULL,
    business_phone VARCHAR(40) NOT NULL DEFAULT '',
    status VARCHAR(20) NOT NULL,
    review_note VARCHAR(255) NOT NULL DEFAULT '',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY merchants_user_id_unique (user_id),
    KEY merchants_status_index (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE merchant_documents (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    merchant_id INT UNSIGNED NOT NULL,
    type VARCHAR(40) NOT NULL,
    path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    size INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY merchant_documents_merchant_id_index (merchant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(140) NOT NULL,
    -- One picture per category, so it is a column rather than a table. Empty
    -- until one is uploaded, and the file itself lives outside the document root.
    image_path VARCHAR(255) NOT NULL DEFAULT '',
    image_mime VARCHAR(100) NOT NULL DEFAULT '',
    PRIMARY KEY (id),
    UNIQUE KEY categories_slug_unique (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- merchant_id is null for products the platform itself lists.
CREATE TABLE products (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    merchant_id INT UNSIGNED NULL,
    category_id INT UNSIGNED NOT NULL,
    name VARCHAR(190) NOT NULL,
    slug VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    -- What the product used to cost, so the saving can be shown next to the
    -- price. Zero means it is not on sale, which is why it is not nullable: a
    -- product with no history and one taken off sale are the same thing.
    old_price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    stock INT NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'published',
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY products_slug_unique (slug),
    KEY products_category_id_index (category_id),
    KEY products_merchant_id_index (merchant_id),
    KEY products_status_index (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- status is 'visible' or 'flagged'. A flagged image is never served publicly.
CREATE TABLE product_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id INT UNSIGNED NOT NULL,
    path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    size INT UNSIGNED NOT NULL,
    position INT NOT NULL DEFAULT 0,
    status VARCHAR(20) NOT NULL DEFAULT 'visible',
    flag_reason VARCHAR(255) NOT NULL DEFAULT '',
    flagged_by INT UNSIGNED NULL,
    flagged_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY product_images_product_id_index (product_id),
    KEY product_images_status_index (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- What customers say about a product. One review per customer per product, so a
-- second opinion replaces the first rather than stuffing the page. status is
-- 'published' or 'hidden'; a hidden review is kept for the back office but
-- stops counting towards the average. Whether the reviewer actually bought the
-- product is not stored, because it is answerable from their paid orders and a
-- copy could only go stale.
CREATE TABLE product_reviews (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    rating INT NOT NULL,
    body TEXT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'published',
    updated_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY product_reviews_one_per_customer (product_id, user_id),
    KEY product_reviews_product_id_index (product_id),
    KEY product_reviews_status_index (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Who decided what, kept for compliance review.
CREATE TABLE moderation_logs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    admin_id INT UNSIGNED NULL,
    subject_type VARCHAR(40) NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    action VARCHAR(40) NOT NULL,
    note VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY moderation_logs_subject_index (subject_type, subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE wallet_transactions (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    reference VARCHAR(100) NOT NULL,
    type VARCHAR(20) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    status VARCHAR(20) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY wallet_transactions_reference_unique (reference),
    KEY wallet_transactions_user_id_index (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Where a wallet pays out to. One destination per account: customers and
-- merchants both redeem through the same wallet, so the bank details sit on
-- the user rather than on a merchant application.
CREATE TABLE wallet_payout_accounts (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    bank_code VARCHAR(20) NOT NULL DEFAULT '',
    bank_name VARCHAR(120) NOT NULL DEFAULT '',
    account_number VARCHAR(20) NOT NULL DEFAULT '',
    account_name VARCHAR(120) NOT NULL DEFAULT '',
    -- Paystack transfer recipient, kept so a second redeem does not recreate it.
    recipient_code VARCHAR(100) NOT NULL DEFAULT '',
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY wallet_payout_accounts_user_id_unique (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE orders (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NULL,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    phone VARCHAR(40) NOT NULL,
    address VARCHAR(255) NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    payment_method VARCHAR(20) NOT NULL,
    reference VARCHAR(100) NOT NULL,
    -- Payment outcome only: pending, paid or failed. Fulfilment lives apart.
    status VARCHAR(20) NOT NULL,
    -- 'online' for anything bought on the site, 'store' for a sale rung up at a
    -- merchant's counter, where merchant_id is who served it.
    channel VARCHAR(20) NOT NULL DEFAULT 'online',
    merchant_id INT UNSIGNED NULL,
    -- Logistics progress after payment: unassigned, processing, out_for_delivery,
    -- delivered or cancelled. Kept separate from status so a paid order can still
    -- move through the warehouse without rewriting payment history.
    fulfillment_status VARCHAR(40) NOT NULL DEFAULT 'unassigned',
    assigned_agent_id INT UNSIGNED NULL,
    assigned_dispatcher_id INT UNSIGNED NULL,
    assigned_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY orders_reference_unique (reference),
    KEY orders_user_id_index (user_id),
    KEY orders_merchant_index (merchant_id, id),
    KEY orders_fulfillment_index (fulfillment_status, id),
    KEY orders_assigned_agent_index (assigned_agent_id),
    KEY orders_assigned_dispatcher_index (assigned_dispatcher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE order_items (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    name VARCHAR(190) NOT NULL,
    price DECIMAL(12,2) NOT NULL,
    quantity INT NOT NULL,
    PRIMARY KEY (id),
    KEY order_items_order_id_index (order_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Every time an order is handed to an agent or a dispatcher (or taken off one).
-- The live assignee columns on orders are the current picture; this table is the
-- audit trail, including clears when assignee_id is null.
CREATE TABLE order_assignments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    assignee_type VARCHAR(20) NOT NULL,
    assignee_id INT UNSIGNED NULL,
    assigned_by INT UNSIGNED NULL,
    note VARCHAR(255) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY order_assignments_order_index (order_id, id),
    KEY order_assignments_assignee_index (assignee_type, assignee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Money owed to a merchant after their goods were handed over. due_at is
-- delivered_at plus the configurable hold (default one day = 24 hours). status
-- is 'pending' until the cron credits the merchant wallet, then 'settled'.
CREATE TABLE merchant_settlements (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    merchant_id INT UNSIGNED NOT NULL,
    order_id INT UNSIGNED NOT NULL,
    -- What the seller's goods sold for, what the platform kept, and what the
    -- seller is paid (amount = gross_amount - commission_amount).
    gross_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    commission_rate DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    commission_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    amount DECIMAL(12,2) NOT NULL,
    status VARCHAR(20) NOT NULL,
    delivered_at DATETIME NOT NULL,
    due_at DATETIME NOT NULL,
    settled_at DATETIME NULL,
    reference VARCHAR(100) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY merchant_settlements_reference_unique (reference),
    UNIQUE KEY merchant_settlements_merchant_order_unique (merchant_id, order_id),
    KEY merchant_settlements_due_index (status, due_at),
    KEY merchant_settlements_merchant_index (merchant_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A card the customer has already approved at Paystack, kept so a later payment
-- can be taken while they are away. Only the gateway's token is held here; the
-- card number never reaches this application. status is 'active' or 'revoked'.
CREATE TABLE payment_authorizations (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    email VARCHAR(190) NOT NULL,
    authorization_code VARCHAR(100) NOT NULL,
    last4 VARCHAR(8) NOT NULL DEFAULT '',
    card_type VARCHAR(40) NOT NULL DEFAULT '',
    bank VARCHAR(120) NOT NULL DEFAULT '',
    exp_month VARCHAR(4) NOT NULL DEFAULT '',
    exp_year VARCHAR(8) NOT NULL DEFAULT '',
    status VARCHAR(20) NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY payment_authorizations_code_unique (authorization_code),
    KEY payment_authorizations_user_index (user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One buy now pay later plan per order. intervals is how many payments the total
-- was split into and interval_days how far apart they fall, both copied from the
-- settings at checkout so changing them later does not rewrite a live plan.
-- status is 'pending' until the first payment clears, then 'active', and finally
-- 'settled' or 'defaulted'.
CREATE TABLE bnpl_plans (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    reference VARCHAR(100) NOT NULL,
    total DECIMAL(12,2) NOT NULL,
    intervals INT NOT NULL,
    interval_days INT NOT NULL,
    status VARCHAR(20) NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY bnpl_plans_reference_unique (reference),
    UNIQUE KEY bnpl_plans_order_id_unique (order_id),
    KEY bnpl_plans_user_id_index (user_id),
    KEY bnpl_plans_status_index (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- due_at is the date the payment is expected, and it is what the cron reads to
-- decide what to collect. channel records what settled it, 'wallet' or
-- 'paystack'. status is 'pending', 'paid' or 'failed'.
CREATE TABLE bnpl_installments (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    plan_id INT UNSIGNED NOT NULL,
    position INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    due_at DATETIME NOT NULL,
    status VARCHAR(20) NOT NULL,
    channel VARCHAR(20) NOT NULL DEFAULT '',
    reference VARCHAR(100) NOT NULL,
    attempts INT NOT NULL DEFAULT 0,
    attempted_at DATETIME NULL,
    last_error VARCHAR(255) NOT NULL DEFAULT '',
    paid_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY bnpl_installments_reference_unique (reference),
    UNIQUE KEY bnpl_installments_position_unique (plan_id, position),
    KEY bnpl_installments_due_index (status, due_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per attempt at a scheduled job, which is both the audit trail and how
-- the scheduler works out when a job last succeeded. status is 'running',
-- 'success' or 'failed'.
CREATE TABLE cron_runs (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    job VARCHAR(120) NOT NULL,
    status VARCHAR(20) NOT NULL,
    processed INT NOT NULL DEFAULT 0,
    message VARCHAR(255) NOT NULL DEFAULT '',
    started_at DATETIME NOT NULL,
    finished_at DATETIME NULL,
    PRIMARY KEY (id),
    KEY cron_runs_job_index (job, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Salary details a customer sends to be allowed to pay later. status is
-- 'pending', 'approved' or 'rejected'; verified_salary is the reviewer's figure.
CREATE TABLE paylater_profiles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    employer VARCHAR(190) NOT NULL,
    pay_day INT NOT NULL,
    declared_salary DECIMAL(12,2) NOT NULL,
    verified_salary DECIMAL(12,2) NULL,
    status VARCHAR(20) NOT NULL,
    review_note VARCHAR(255) NOT NULL DEFAULT '',
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME NULL,
    agreement_version VARCHAR(20) NULL,
    agreement_accepted_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY paylater_profiles_user_id_unique (user_id),
    KEY paylater_profiles_status_index (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE paylater_documents (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    profile_id INT UNSIGNED NOT NULL,
    type VARCHAR(40) NOT NULL,
    path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    size INT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY paylater_documents_profile_id_index (profile_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
