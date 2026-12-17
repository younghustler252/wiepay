-- SQLite mirror of schema.sql, for local development with the sqlite driver.
-- Column names and types must stay in step with schema.sql, which is authoritative.

CREATE TABLE settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    value TEXT NOT NULL,
    updated_at TEXT NOT NULL
);

CREATE TABLE banner_slides (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title TEXT NOT NULL,
    subtitle TEXT NOT NULL DEFAULT '',
    image_path TEXT NOT NULL DEFAULT '',
    image_mime TEXT NOT NULL DEFAULT '',
    link_url TEXT NOT NULL DEFAULT '',
    link_label TEXT NOT NULL DEFAULT '',
    position INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'visible',
    created_at TEXT NOT NULL
);

CREATE INDEX banner_slides_status_index ON banner_slides (status);

CREATE TABLE roles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    slug TEXT NOT NULL UNIQUE,
    description TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL
);

CREATE TABLE permissions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    slug TEXT NOT NULL UNIQUE,
    area TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL
);

CREATE TABLE role_permissions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    role_id INTEGER NOT NULL,
    permission_id INTEGER NOT NULL
);

CREATE UNIQUE INDEX role_permissions_unique ON role_permissions (role_id, permission_id);

CREATE TABLE users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NULL,
    password TEXT NOT NULL,
    phone TEXT NOT NULL,
    account_type TEXT NOT NULL DEFAULT 'customer',
    address TEXT NOT NULL DEFAULT '',
    wallet_balance NUMERIC NOT NULL DEFAULT 0,
    wallet_code TEXT NULL UNIQUE,
    phone_verified_at TEXT NULL,
    role_id INTEGER NULL,
    created_at TEXT NOT NULL
);

CREATE INDEX users_role_id_index ON users (role_id);
CREATE UNIQUE INDEX users_phone_unique ON users (phone, account_type);
CREATE UNIQUE INDEX users_email_unique ON users (email, account_type);

CREATE TABLE verification_codes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    purpose TEXT NOT NULL,
    code_hash TEXT NOT NULL,
    attempts INTEGER NOT NULL DEFAULT 0,
    expires_at TEXT NOT NULL,
    used_at TEXT NULL,
    created_at TEXT NOT NULL
);

CREATE INDEX verification_codes_open_index ON verification_codes (user_id, purpose, id);

CREATE TABLE merchants (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE,
    seller_type TEXT NOT NULL DEFAULT 'individual',
    business_name TEXT NOT NULL,
    registration_number TEXT NOT NULL DEFAULT '',
    business_address TEXT NOT NULL,
    business_phone TEXT NOT NULL DEFAULT '',
    status TEXT NOT NULL,
    review_note TEXT NOT NULL DEFAULT '',
    reviewed_by INTEGER NULL,
    reviewed_at TEXT NULL,
    created_at TEXT NOT NULL
);

CREATE INDEX merchants_status_index ON merchants (status);

CREATE TABLE merchant_documents (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    merchant_id INTEGER NOT NULL,
    type TEXT NOT NULL,
    path TEXT NOT NULL,
    original_name TEXT NOT NULL,
    mime_type TEXT NOT NULL,
    size INTEGER NOT NULL,
    created_at TEXT NOT NULL
);

CREATE INDEX merchant_documents_merchant_id_index ON merchant_documents (merchant_id);

CREATE TABLE categories (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    slug TEXT NOT NULL UNIQUE,
    image_path TEXT NOT NULL DEFAULT '',
    image_mime TEXT NOT NULL DEFAULT ''
);

CREATE TABLE products (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    merchant_id INTEGER NULL,
    category_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    slug TEXT NOT NULL UNIQUE,
    description TEXT NOT NULL,
    price NUMERIC NOT NULL,
    old_price NUMERIC NOT NULL DEFAULT 0,
    stock INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'published',
    created_at TEXT NOT NULL
);

CREATE INDEX products_category_id_index ON products (category_id);
CREATE INDEX products_merchant_id_index ON products (merchant_id);
CREATE INDEX products_status_index ON products (status);

CREATE TABLE product_images (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL,
    path TEXT NOT NULL,
    original_name TEXT NOT NULL,
    mime_type TEXT NOT NULL,
    size INTEGER NOT NULL,
    position INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'visible',
    flag_reason TEXT NOT NULL DEFAULT '',
    flagged_by INTEGER NULL,
    flagged_at TEXT NULL,
    created_at TEXT NOT NULL
);

CREATE INDEX product_images_product_id_index ON product_images (product_id);
CREATE INDEX product_images_status_index ON product_images (status);

CREATE TABLE product_reviews (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    product_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    rating INTEGER NOT NULL,
    body TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'published',
    updated_at TEXT NULL,
    created_at TEXT NOT NULL
);

CREATE UNIQUE INDEX product_reviews_one_per_customer ON product_reviews (product_id, user_id);
CREATE INDEX product_reviews_product_id_index ON product_reviews (product_id);
CREATE INDEX product_reviews_status_index ON product_reviews (status);

CREATE TABLE moderation_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    admin_id INTEGER NULL,
    subject_type TEXT NOT NULL,
    subject_id INTEGER NOT NULL,
    action TEXT NOT NULL,
    note TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL
);

CREATE INDEX moderation_logs_subject_index ON moderation_logs (subject_type, subject_id);

CREATE TABLE wallet_transactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    reference TEXT NOT NULL UNIQUE,
    type TEXT NOT NULL,
    amount NUMERIC NOT NULL,
    status TEXT NOT NULL,
    created_at TEXT NOT NULL
);

CREATE INDEX wallet_transactions_user_id_index ON wallet_transactions (user_id);

-- Where a wallet pays out to. One destination per account: customers and
-- merchants both redeem through the same wallet, so the bank details sit on
-- the user rather than on a merchant application.
CREATE TABLE wallet_payout_accounts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE,
    bank_code TEXT NOT NULL DEFAULT '',
    bank_name TEXT NOT NULL DEFAULT '',
    account_number TEXT NOT NULL DEFAULT '',
    account_name TEXT NOT NULL DEFAULT '',
    recipient_code TEXT NOT NULL DEFAULT '',
    updated_at TEXT NOT NULL
);

CREATE TABLE orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NULL,
    name TEXT NOT NULL,
    email TEXT NOT NULL,
    phone TEXT NOT NULL,
    address TEXT NOT NULL,
    total NUMERIC NOT NULL,
    payment_method TEXT NOT NULL,
    reference TEXT NOT NULL UNIQUE,
    status TEXT NOT NULL,
    channel TEXT NOT NULL DEFAULT 'online',
    merchant_id INTEGER NULL,
    fulfillment_status TEXT NOT NULL DEFAULT 'unassigned',
    assigned_agent_id INTEGER NULL,
    assigned_dispatcher_id INTEGER NULL,
    assigned_at TEXT NULL,
    created_at TEXT NOT NULL
);

CREATE INDEX orders_user_id_index ON orders (user_id);
CREATE INDEX orders_merchant_index ON orders (merchant_id, id);
CREATE INDEX orders_fulfillment_index ON orders (fulfillment_status, id);
CREATE INDEX orders_assigned_agent_index ON orders (assigned_agent_id);
CREATE INDEX orders_assigned_dispatcher_index ON orders (assigned_dispatcher_id);

CREATE TABLE order_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    product_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    price NUMERIC NOT NULL,
    quantity INTEGER NOT NULL
);

CREATE TABLE order_assignments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    assignee_type TEXT NOT NULL,
    assignee_id INTEGER NULL,
    assigned_by INTEGER NULL,
    note TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL
);

CREATE INDEX order_assignments_order_index ON order_assignments (order_id, id);
CREATE INDEX order_assignments_assignee_index ON order_assignments (assignee_type, assignee_id);

CREATE INDEX order_items_order_id_index ON order_items (order_id);

-- Money owed to a merchant after their goods were handed over. due_at is
-- delivered_at plus the configurable hold (default one day = 24 hours). status
-- is 'pending' until the cron credits the merchant wallet, then 'settled'.
CREATE TABLE merchant_settlements (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    merchant_id INTEGER NOT NULL,
    order_id INTEGER NOT NULL,
    gross_amount NUMERIC NOT NULL DEFAULT 0,
    commission_rate NUMERIC NOT NULL DEFAULT 0,
    commission_amount NUMERIC NOT NULL DEFAULT 0,
    amount NUMERIC NOT NULL,
    status TEXT NOT NULL,
    delivered_at TEXT NOT NULL,
    due_at TEXT NOT NULL,
    settled_at TEXT NULL,
    reference TEXT NOT NULL UNIQUE,
    created_at TEXT NOT NULL
);

CREATE UNIQUE INDEX merchant_settlements_merchant_order_unique ON merchant_settlements (merchant_id, order_id);
CREATE INDEX merchant_settlements_due_index ON merchant_settlements (status, due_at);
CREATE INDEX merchant_settlements_merchant_index ON merchant_settlements (merchant_id, id);

CREATE TABLE payment_authorizations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    email TEXT NOT NULL,
    authorization_code TEXT NOT NULL UNIQUE,
    last4 TEXT NOT NULL DEFAULT '',
    card_type TEXT NOT NULL DEFAULT '',
    bank TEXT NOT NULL DEFAULT '',
    exp_month TEXT NOT NULL DEFAULT '',
    exp_year TEXT NOT NULL DEFAULT '',
    status TEXT NOT NULL DEFAULT 'active',
    created_at TEXT NOT NULL
);

CREATE INDEX payment_authorizations_user_index ON payment_authorizations (user_id, status);

CREATE TABLE bnpl_plans (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL UNIQUE,
    user_id INTEGER NOT NULL,
    reference TEXT NOT NULL UNIQUE,
    total NUMERIC NOT NULL,
    intervals INTEGER NOT NULL,
    interval_days INTEGER NOT NULL,
    status TEXT NOT NULL,
    created_at TEXT NOT NULL
);

CREATE INDEX bnpl_plans_user_id_index ON bnpl_plans (user_id);
CREATE INDEX bnpl_plans_status_index ON bnpl_plans (status);

CREATE TABLE bnpl_installments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    plan_id INTEGER NOT NULL,
    position INTEGER NOT NULL,
    amount NUMERIC NOT NULL,
    due_at TEXT NOT NULL,
    status TEXT NOT NULL,
    channel TEXT NOT NULL DEFAULT '',
    reference TEXT NOT NULL UNIQUE,
    attempts INTEGER NOT NULL DEFAULT 0,
    attempted_at TEXT NULL,
    last_error TEXT NOT NULL DEFAULT '',
    paid_at TEXT NULL,
    created_at TEXT NOT NULL
);

CREATE UNIQUE INDEX bnpl_installments_position_unique ON bnpl_installments (plan_id, position);
CREATE INDEX bnpl_installments_due_index ON bnpl_installments (status, due_at);

CREATE TABLE cron_runs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    job TEXT NOT NULL,
    status TEXT NOT NULL,
    processed INTEGER NOT NULL DEFAULT 0,
    message TEXT NOT NULL DEFAULT '',
    started_at TEXT NOT NULL,
    finished_at TEXT NULL
);

CREATE INDEX cron_runs_job_index ON cron_runs (job, id);

CREATE TABLE paylater_profiles (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE,
    employer TEXT NOT NULL,
    pay_day INTEGER NOT NULL,
    declared_salary NUMERIC NOT NULL,
    verified_salary NUMERIC NULL,
    status TEXT NOT NULL,
    review_note TEXT NOT NULL DEFAULT '',
    reviewed_by INTEGER NULL,
    reviewed_at TEXT NULL,
    agreement_version TEXT NULL,
    agreement_accepted_at TEXT NULL,
    created_at TEXT NOT NULL
);

CREATE INDEX paylater_profiles_status_index ON paylater_profiles (status);

CREATE TABLE paylater_documents (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    profile_id INTEGER NOT NULL,
    type TEXT NOT NULL,
    path TEXT NOT NULL,
    original_name TEXT NOT NULL,
    mime_type TEXT NOT NULL,
    size INTEGER NOT NULL,
    created_at TEXT NOT NULL
);

CREATE INDEX paylater_documents_profile_id_index ON paylater_documents (profile_id);
