<?php

// Creates the tables and loads the demo catalogue.
// Run from the project root:  php install.php

// Schema paths and Core/Module loaders use relative paths, so the app has to be
// the working directory however the script was invoked.
chdir(__DIR__);

$config = require 'config.php';
include_once 'helpers.php';
include_once 'database.php';

$databaseConfig = load_config('database');
$driver = isset($databaseConfig['driver']) ? $databaseConfig['driver'] : 'mysql';
$schemaFile = $driver == 'sqlite' ? 'schema.sqlite.sql' : 'schema.sql';

function install_statements(string $file)
{
    if (!file_exists($file)) {
        throw new Exception("Schema file {$file} not found");
    }

    $sql = file_get_contents($file);
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    $statements = [];
    foreach (explode(';', $sql) as $statement) {
        $statement = trim($statement);
        if ($statement !== '') {
            $statements[] = $statement;
        }
    }

    return $statements;
}

function install_run(string $file)
{
    foreach (install_statements($file) as $statement) {
        db_query($statement);
    }
}

// Permissions are not seeded from SQL. Each module declares what it owns through
// PermissionFilter, and this brings the table in line with those declarations
// without disturbing grants an admin has since changed by hand.
function install_sync_permissions()
{
    include_once 'kernel/plugin_loader.php';
    load_filters();
    load_hooks();
    load_value_objects();
    load_core();
    load_modules();

    $declared = apply_filter(new PermissionFilter([]));
    $added = 0;
    $granted = 0;

    foreach ($declared->permissions as $permission) {
        if (Access_findPermissionBySlug($permission['slug']) === null) {
            db_query(
                "INSERT INTO permissions (name, slug, area, created_at) VALUES (?, ?, ?, ?)",
                [$permission['name'], $permission['slug'], $permission['area'], date('Y-m-d H:i:s')]
            );
            $added++;
        }
    }

    // An administrator holds everything that exists; other roles get the defaults
    // the declaring module asked for.
    foreach ($declared->permissions as $permission) {
        $roles = $permission['default_roles'];
        $roles[] = 'admin';

        foreach (array_unique($roles) as $slug) {
            $role = Access_findRoleBySlug($slug);
            if ($role === null) {
                continue;
            }

            if (Access_grant((int) $role['id'], $permission['slug'])) {
                $granted++;
            }
        }
    }

    echo "Permissions: {$added} added, {$granted} role grant(s) applied\n";

    return $declared;
}

// Settings are declared by modules through SettingFilter, exactly like
// permissions. Writing the declared defaults on record means the stored settings
// are the source of truth from the first request, and config.php is only ever
// the fallback.
function install_settings()
{
    Setting_forget();
    $added = Setting_seedDefaults();

    echo "Settings: {$added} default(s) recorded\n";
}

// A demo slide needs a real image on disk, and Upload::store only accepts a
// genuine upload, so the artwork is drawn here instead.
function install_banner_png(string $path, array $colour, string $title)
{
    if (!function_exists('imagecreatetruecolor')) {
        throw new Exception(
            'PHP GD is required to generate demo images. Install the gd extension, or skip banner/category/product image seeding.'
        );
    }

    $width = 1200;
    $height = 400;
    $image = imagecreatetruecolor($width, $height);

    for ($y = 0; $y < $height; $y++) {
        $shade = 1 - (($y / $height) * 0.5);
        $fill = imagecolorallocate(
            $image,
            (int) ($colour[0] * $shade),
            (int) ($colour[1] * $shade),
            (int) ($colour[2] * $shade)
        );
        imageline($image, 0, $y, $width, $y, $fill);
    }

    $white = imagecolorallocate($image, 255, 255, 255);
    imagestring($image, 5, 48, 40, $title, $white);
    imagepng($image, $path);
    chmod($path, 0644);
}

function install_banner_slide(string $title, string $subtitle, string $link, string $label, array $colour)
{
    if (db_fetch("SELECT id FROM banner_slides WHERE title = ?", [$title]) !== null) {
        return;
    }

    $uploads = load_config('uploads');
    $folder = rtrim($uploads['path'] ?? 'storage/uploads', '/') . '/banners/' . date('Y/m');

    if (!is_dir($folder) && !mkdir($folder, 0775, true)) {
        throw new Exception("Could not create {$folder}");
    }

    $path = $folder . '/' . bin2hex(random_bytes(16)) . '.png';
    install_banner_png($path, $colour, $title);

    db_query(
        "INSERT INTO banner_slides (title, subtitle, image_path, image_mime, link_url, link_label, position, status, created_at)"
        . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [$title, $subtitle, $path, 'image/png', $link, $label, BannerSlide_nextPosition(), 'visible', date('Y-m-d H:i:s')]
    );
}

function install_banner_slides()
{
    install_banner_slide(
        'Phones that keep up',
        'Flagship handsets with a full year of warranty, shipped the same day.',
        '/products?category=phones',
        'See the phones',
        [24, 62, 160]
    );

    install_banner_slide(
        'Sound for the commute',
        'Headphones and speakers picked for battery life over marketing.',
        '/products?category=audio',
        'Shop audio',
        [22, 110, 92]
    );

    echo "Home page:        " . db_count("SELECT * FROM banner_slides") . " banner slide(s)\n";
}

// Categories carry one picture each, and the home page browses by them, so an
// install with none looks like the feature is missing rather than unused.
function install_category_images()
{
    $uploads = load_config('uploads');
    $folder = rtrim($uploads['path'] ?? 'storage/uploads', '/') . '/categories/' . date('Y/m');

    if (!is_dir($folder) && !mkdir($folder, 0775, true)) {
        throw new Exception("Could not create {$folder}");
    }

    $made = 0;

    foreach (db_fetch_all("SELECT * FROM categories WHERE image_path = ''") as $category) {
        $path = $folder . '/' . bin2hex(random_bytes(16)) . '.png';
        install_banner_png($path, install_product_colour($category['slug']), $category['name']);

        db_query(
            "UPDATE categories SET image_path = ?, image_mime = ? WHERE id = ?",
            [$path, 'image/png', (int) $category['id']]
        );

        $made++;
    }

    echo "Category images:  {$made} generated for "
        . db_count("SELECT * FROM categories") . " categor"
        . (db_count("SELECT * FROM categories") == 1 ? 'y' : 'ies') . "\n";
}

// The storefront leads with a large image on every card, so a catalogue with no
// pictures reads as broken rather than empty. One is generated per product from
// its own name, which keeps the demo self-contained and gives each product a
// stable colour rather than a random one.
function install_product_colour(string $name)
{
    $hash = crc32($name);

    return [
        60 + ($hash & 0x7F),
        60 + (($hash >> 8) & 0x7F),
        60 + (($hash >> 16) & 0x7F),
    ];
}

function install_product_png(string $path, array $colour, string $title)
{
    if (!function_exists('imagecreatetruecolor')) {
        throw new Exception(
            'PHP GD is required to generate demo images. Install the gd extension, or skip banner/category/product image seeding.'
        );
    }

    $size = 800;
    $image = imagecreatetruecolor($size, $size);

    for ($y = 0; $y < $size; $y++) {
        $shade = 1 - (($y / $size) * 0.45);
        $fill = imagecolorallocate(
            $image,
            (int) ($colour[0] * $shade),
            (int) ($colour[1] * $shade),
            (int) ($colour[2] * $shade)
        );
        imageline($image, 0, $y, $size, $y, $fill);
    }

    // imagestring only carries a built in font, so a long name is wrapped by hand
    // rather than running off the edge.
    $white = imagecolorallocate($image, 255, 255, 255);
    $line = 0;
    foreach (explode("\n", wordwrap($title, 22, "\n", true)) as $text) {
        imagestring($image, 5, 60, 340 + ($line * 26), $text, $white);
        $line++;
    }

    imagepng($image, $path);
    chmod($path, 0644);
}

function install_product_image(int $productId, string $name)
{
    if (db_fetch("SELECT id FROM product_images WHERE product_id = ?", [$productId]) !== null) {
        return false;
    }

    $uploads = load_config('uploads');
    $folder = rtrim($uploads['path'] ?? 'storage/uploads', '/') . '/products/' . date('Y/m');

    if (!is_dir($folder) && !mkdir($folder, 0775, true)) {
        throw new Exception("Could not create {$folder}");
    }

    $path = $folder . '/' . bin2hex(random_bytes(16)) . '.png';
    install_product_png($path, install_product_colour($name), $name);

    db_query(
        "INSERT INTO product_images (product_id, path, original_name, mime_type, size, position, status, created_at)"
        . " VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $productId,
            $path,
            preg_replace('/[^A-Za-z0-9]+/', '-', strtolower($name)) . '.png',
            'image/png',
            filesize($path),
            0,
            'visible',
            date('Y-m-d H:i:s'),
        ]
    );

    return true;
}

function install_product_images()
{
    $made = 0;
    foreach (db_fetch_all("SELECT id, name FROM products ORDER BY id") as $product) {
        if (install_product_image((int) $product['id'], $product['name'])) {
            $made++;
        }
    }

    echo "Product images:   {$made} generated\n";
}

function install_user(string $name, string $email, string $password, string $roleSlug, string $accountType = 'customer')
{
    $existing = db_fetch("SELECT id FROM users WHERE email = ? AND account_type = ?", [$email, $accountType]);
    if ($existing !== null) {
        return (int) $existing['id'];
    }

    $role = Access_findRoleBySlug($roleSlug);

    // Each demo account gets its own number: 08030000001, 08030000002, ...
    $phone = (new LoginPhone(getenv('ADMIN_PHONE') && $roleSlug == 'admin'
        ? getenv('ADMIN_PHONE')
        : sprintf('0803%07d', db_count("SELECT * FROM users") + 1)))->value();

    // Demo accounts arrive verified. Nobody is watching these inboxes, and every
    // walkthrough starts at a wallet that has to be spendable.
    db_query(
        "INSERT INTO users (name, email, password, phone, account_type, address, wallet_balance, phone_verified_at, role_id, created_at)"
        . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $name,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            $phone,
            $accountType,
            '',
            0,
            date('Y-m-d H:i:s'),
            $role === null ? null : (int) $role['id'],
            date('Y-m-d H:i:s'),
        ]
    );

    return (int) db_insert_id();
}

// A shop where nothing is ever on sale hides the discount feature completely, so
// a few of the seeded products carry what they used to cost. The rest stay off
// sale on purpose, because "no previous price" is the case worth being able to
// look at too.
function install_sale_prices()
{
    $sales = [
        'aurora-lite-phone' => 1.28,
        'echo-buds-wireless' => 1.15,
        'anywhere-power-bank' => 1.40,
        'solar-lantern' => 1.20,
    ];

    $onSale = 0;

    foreach ($sales as $slug => $multiplier) {
        $product = db_fetch("SELECT id, price FROM products WHERE slug = ?", [$slug]);
        if ($product === null) {
            continue;
        }

        // Rounded to the nearest hundred, because a previous price of 242,905.63
        // reads like arithmetic rather than like a price anything was ever sold at.
        $was = round((float) $product['price'] * $multiplier / 100) * 100;

        db_query("UPDATE products SET old_price = ? WHERE id = ?", [$was, (int) $product['id']]);
        $onSale++;
    }

    echo "On sale:          {$onSale} products carry a previous price\n";
}

// Ada is already approved, so pay later can be tried straight away.
function install_paylater_demo()
{
    $ada = db_fetch("SELECT id FROM users WHERE email = ?", ['ada@example.com']);

    if ($ada === null || db_fetch("SELECT id FROM paylater_profiles WHERE user_id = ?", [(int) $ada['id']]) !== null) {
        return;
    }

    $now = date('Y-m-d H:i:s');
    db_query(
        "INSERT INTO paylater_profiles (user_id, employer, pay_day, declared_salary, verified_salary, status, reviewed_at, agreement_version, agreement_accepted_at, created_at)"
        . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [(int) $ada['id'], 'Demo Employer Ltd', 25, 200000, 200000, 'approved', $now, PayLater_agreementVersion(), $now, $now]
    );
}

// Two shoppers and what they thought. Reviews need real accounts behind them:
// the author's name and whether they actually bought the thing are both read
// back from the users and orders tables, never stored on the review.
function install_reviews()
{
    $shoppers = [
        'ada@example.com' => ['Ada Obi', 'ada12345'],
        'tunde@example.com' => ['Tunde Bello', 'tunde12345'],
    ];

    $ids = [];
    foreach ($shoppers as $email => $details) {
        $ids[$email] = install_user($details[0], $email, $details[1], 'customer');
    }

    $reviews = [
        ['aurora-x1-phone', 'ada@example.com', 5, 'Battery lasts two days and the camera is better than my last phone, which cost twice as much.'],
        ['aurora-x1-phone', 'tunde@example.com', 4, 'Very fast. It picks up a little heat when charging, otherwise no complaints.'],
        ['echo-studio-headphones', 'ada@example.com', 4, 'Comfortable for a whole workday. Wish the case were smaller.'],
        ['solar-lantern', 'tunde@example.com', 5, 'Ran all night on one charge during a blackout. Bought a second one.'],
        ['anywhere-power-bank', 'ada@example.com', 3, 'Does the job but takes an age to charge itself.'],
    ];

    $written = 0;
    $now = date('Y-m-d H:i:s');

    foreach ($reviews as $review) {
        list($slug, $email, $rating, $body) = $review;

        $product = db_fetch("SELECT id FROM products WHERE slug = ?", [$slug]);
        $userId = $ids[$email] ?? 0;

        if ($product === null || $userId < 1) {
            continue;
        }

        $already = db_fetch(
            "SELECT id FROM product_reviews WHERE product_id = ? AND user_id = ?",
            [(int) $product['id'], $userId]
        );

        if ($already !== null) {
            continue;
        }

        db_query(
            "INSERT INTO product_reviews (product_id, user_id, rating, body, status, created_at)"
            . " VALUES (?, ?, ?, ?, ?, ?)",
            [(int) $product['id'], $userId, $rating, $body, 'published', $now]
        );

        $written++;
    }

    install_review_purchase($ids['ada@example.com'] ?? 0);

    echo "Reviews:          {$written} written by " . count($ids) . " shoppers\n";
}

// One paid order, so the "verified purchase" marker has something true to say.
// It is derived from orders at read time, which means a seeded review only earns
// the marker if the shopper really has an order carrying that product.
function install_review_purchase(int $userId)
{
    if ($userId < 1) {
        return;
    }

    $account = db_fetch("SELECT * FROM users WHERE id = ?", [$userId]);
    $product = db_fetch("SELECT * FROM products WHERE slug = ?", ['aurora-x1-phone']);

    if ($account === null || $product === null) {
        return;
    }

    if (db_fetch("SELECT id FROM orders WHERE user_id = ? AND status = ?", [$userId, 'paid']) !== null) {
        return;
    }

    db_query(
        "INSERT INTO orders (user_id, name, email, phone, address, total, payment_method, reference, status, channel, created_at)"
        . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $userId,
            $account['name'],
            $account['email'],
            '08010009999',
            '4 Marina Road, Lagos',
            $product['price'],
            'wallet',
            generate_reference('seed'),
            'paid',
            'online',
            date('Y-m-d H:i:s'),
        ]
    );

    $orderId = (int) db_insert_id();

    db_query(
        "INSERT INTO order_items (order_id, product_id, name, price, quantity) VALUES (?, ?, ?, ?, ?)",
        [$orderId, (int) $product['id'], $product['name'], $product['price'], 1]
    );
}

// Wallet codes are issued on first ask, but an installed database should not be
// waiting for anyone to visit a page before every wallet has one.
function install_wallet_codes()
{
    $issued = 0;

    foreach (db_fetch_all("SELECT id FROM users WHERE wallet_code IS NULL OR wallet_code = ''") as $account) {
        Wallet_issueCode((int) $account['id']);
        $issued++;
    }

    echo "Wallet codes:     {$issued} issued, "
        . db_count("SELECT * FROM users WHERE wallet_code IS NOT NULL AND wallet_code <> ''")
        . " of " . db_count("SELECT * FROM users") . " wallets carry one\n";

    echo "Verified emails:  "
        . db_count("SELECT * FROM users WHERE phone_verified_at IS NOT NULL")
        . " of " . db_count("SELECT * FROM users") . " accounts can move money\n";
}

function install_admin()
{
    $email = getenv('ADMIN_EMAIL') ?: 'admin@example.com';
    $password = getenv('ADMIN_PASSWORD') ?: 'admin12345';

    $id = install_user('Platform Admin', $email, $password, 'admin');

    echo "Admin:            {$email} / {$password}\n";

    return $id;
}

// Demo agent and dispatcher so /admin/orders has people to assign without a
// manual trip through /admin/users after every fresh install.
function install_order_staff()
{
    $agentEmail = getenv('AGENT_EMAIL') ?: 'agent@example.com';
    $agentPassword = getenv('AGENT_PASSWORD') ?: 'agent12345';
    $dispatcherEmail = getenv('DISPATCHER_EMAIL') ?: 'dispatcher@example.com';
    $dispatcherPassword = getenv('DISPATCHER_PASSWORD') ?: 'dispatcher12345';

    install_user('Ada Agent', $agentEmail, $agentPassword, 'agent');
    install_user('Demi Dispatcher', $dispatcherEmail, $dispatcherPassword, 'dispatcher');

    echo "Agent:            {$agentEmail} / {$agentPassword}\n";
    echo "Dispatcher:       {$dispatcherEmail} / {$dispatcherPassword}\n";
}

// Two merchants so both sides of the KYC gate can be tried straight after an
// install: one already approved and selling, one still waiting on a decision.
// The approved merchant is written directly rather than through Merchant::apply,
// because applying requires real uploaded files.
function install_merchants(int $adminId)
{
    $email = getenv('MERCHANT_EMAIL') ?: 'merchant@example.com';
    $password = getenv('MERCHANT_PASSWORD') ?: 'merchant12345';
    $now = date('Y-m-d H:i:s');

    $approvedUser = install_user('Bola Adeyemi', $email, $password, 'merchant', 'seller');

    if (db_fetch("SELECT id FROM merchants WHERE user_id = ?", [$approvedUser]) === null) {
        db_query(
            "INSERT INTO merchants (user_id, seller_type, business_name, registration_number, business_address,"
            . " business_phone, status, review_note, reviewed_by, reviewed_at, created_at)"
            . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $approvedUser,
                'business',
                'Bola Electronics',
                'RC-4471902',
                '7 Broad Street, Lagos Island, Lagos',
                '08050001111',
                'approved',
                'KYC documents checked at onboarding',
                $adminId,
                $now,
                $now,
            ]
        );

        $merchantId = (int) db_insert_id();

        Moderation_log($adminId, 'merchant', $merchantId, 'approved', 'KYC documents checked at onboarding');

        // One live product, so hiding this merchant visibly changes the storefront.
        $category = db_fetch("SELECT id FROM categories WHERE slug = ?", ['accessories']);
        if ($category !== null && db_fetch("SELECT id FROM products WHERE slug = ?", ['solar-lantern']) === null) {
            db_query(
                "INSERT INTO products (merchant_id, category_id, name, slug, description, price, stock, status, created_at)"
                . " VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
                [
                    $merchantId,
                    (int) $category['id'],
                    'Solar Lantern',
                    'solar-lantern',
                    'A rechargeable lantern that runs for eight hours on a full charge. Listed by an approved merchant.',
                    15500,
                    12,
                    'published',
                    $now,
                ]
            );
        }
    }

    $pendingEmail = 'pending@example.com';
    $pendingPassword = 'pending12345';
    $pendingUser = install_user('Rita Nwosu', $pendingEmail, $pendingPassword, 'customer', 'seller');

    if (db_fetch("SELECT id FROM merchants WHERE user_id = ?", [$pendingUser]) === null) {
        db_query(
            "INSERT INTO merchants (user_id, seller_type, business_name, registration_number, business_address,"
            . " business_phone, status, created_at)"
            . " VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $pendingUser,
                'business',
                'Rita Fabrics',
                'RC-8830145',
                '12 Aba Road, Port Harcourt',
                '08030002222',
                'pending',
                $now,
            ]
        );

        $merchantId = (int) db_insert_id();

        Moderation_log($pendingUser, 'merchant', $merchantId, 'applied', 'Rita Fabrics');
    }

    echo "Merchant:         {$email} / {$password} (approved, can list)\n";
    echo "Merchant pending: {$pendingEmail} / {$pendingPassword} (awaiting your decision)\n";
}

try {
    if ($driver == 'sqlite' && !empty($databaseConfig['dbname'])) {
        $directory = dirname($databaseConfig['dbname']);
        if ($directory && !is_dir($directory)) {
            mkdir($directory, 0777, true);
        }
    }

    echo "Driver: {$driver}\n";

   $tables = [
        'cron_runs',
        'bnpl_installments',
        'bnpl_plans',
        'payment_authorizations',
        'merchant_settlements',
        'wallet_payout_accounts',
        'order_assignments',
        'order_items',
        'orders',
        'wallet_transactions',
        'moderation_logs',
        'product_reviews',
        'product_images',
        'products',
        'merchant_documents',
        'paylater_documents',
        'paylater_profiles',
        'merchants',
        'categories',
        'role_permissions',
        'permissions',
        'verification_codes',
        'users',
        'roles',
        'banner_slides',
        'settings',
    ];

    foreach ($tables as $table) {
        try {
            db_query("DROP TABLE IF EXISTS {$table}");
        } catch (Exception $e) {
            // A driver that cannot drop the table will fail again on create, where it matters.
        }
    }

    install_run($schemaFile);
    echo "Schema loaded from {$schemaFile}\n";

    install_run('seed.sql');
    echo "Catalogue seeded with " . db_count("SELECT * FROM products") . " products"
        . " across " . db_count("SELECT * FROM roles") . " roles\n";

    install_sync_permissions();
    install_settings();

    echo "\nSign in with:\n";
    $adminId = install_admin();
    install_merchants($adminId);
    install_order_staff();
    install_banner_slides();
    install_category_images();
    install_product_images();
    install_sale_prices();
    install_reviews();
    install_paylater_demo();
    install_wallet_codes();

    echo "\nCatalogue is now " . db_count("SELECT * FROM products") . " products,"
        . " " . db_count("SELECT * FROM merchants WHERE status = ?", ['pending']) . " application awaiting review\n";
    echo "\nSign in with a phone number (same passwords as above):\n";
    foreach (db_fetch_all("SELECT email, phone FROM users ORDER BY id") as $account) {
        echo "  {$account['phone']}  {$account['email']}\n";
    }

    echo "Done\n";
} catch (Exception $e) {
    echo "Install failed: " . $e->getMessage() . "\n";
    exit(1);
}
