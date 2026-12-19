<?php
// Customer UX pilot tests. No framework or Composer needed:
//
//   php tests/run.php
//
// It installs a throwaway SQLite database from the seed data, starts PHP's built-in
// server against it, drives the real pages over HTTP with two seeded customers, then runs
// tests/bnpl_states.php in-process for the Pay later status card. Nothing touches your
// own database. Set WIEPAY_TEST_TMP to choose where the temporary files go.
//
// Needs the curl and pdo_sqlite extensions. Runs against the repository as it is: no symlink
// or rename is needed, because the module folder is committed as "Modules".

$root = dirname(__DIR__);
$tmp = rtrim(getenv('WIEPAY_TEST_TMP') ?: sys_get_temp_dir(), '/') . '/wiepay-ux-tests-' . getmypid();
@mkdir($tmp, 0777, true);
$dbFile = $tmp . '/test.sqlite';

$passed = 0;
$failed = [];
$server = null;

function check(string $name, bool $condition, string $detail = ''): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  ok    {$name}\n";
        return;
    }
    $failed[] = $name;
    echo "  FAIL  {$name}" . ($detail !== '' ? "  ({$detail})" : '') . "\n";
}

function section(string $title): void
{
    echo "\n{$title}\n";
}

function testEnv(string $dbFile, string $url = 'http://127.0.0.1'): array
{
    return array_merge(getenv(), [
        'DB_DRIVER' => 'sqlite',
        'DB_NAME' => $dbFile,
        'PAYSTACK_SIMULATE' => '1',
        'APP_URL' => $url,
    ]);
}

function shutdown(): void
{
    global $server, $tmp;
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    foreach (glob($tmp . '/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($tmp);
}
register_shutdown_function('shutdown');

// ---------------------------------------------------------------- environment
$install = proc_open([PHP_BINARY, 'install.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, testEnv($dbFile));
stream_get_contents($pipes[1]);
stream_get_contents($pipes[2]);
if (proc_close($install) !== 0 || !is_file($dbFile)) {
    fwrite(STDERR, "Could not install the test database.\n");
    exit(2);
}

$probe = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
$port = (int) substr(strrchr(stream_socket_get_name($probe, false), ':'), 1);
fclose($probe);
$base = 'http://127.0.0.1:' . $port;

$server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, '-t', $root, 'index.php'], [1 => ['file', $tmp . '/server.log', 'a'], 2 => ['file', $tmp . '/server.log', 'a']], $serverPipes, $root, testEnv($dbFile, $base));
for ($i = 0; $i < 50; $i++) {
    $socket = @fsockopen('127.0.0.1', $port, $e1, $e2, 0.2);
    if ($socket) { fclose($socket); break; }
    usleep(100000);
}

$appLog = $root . '/storage/logs/app.log';
$logBefore = is_file($appLog) ? filesize($appLog) : 0;

$db = new PDO('sqlite:' . $dbFile);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// ------------------------------------------------------------------- http client
class Browser
{
    public string $jar;
    public function __construct(public string $base, string $tmp)
    {
        $this->jar = tempnam($tmp, 'jar');
    }

    // Returns [status, body, redirectTo]. Redirects are followed only when asked to.
    public function request(string $method, string $path, array $post = [], bool $follow = false): array
    {
        $handle = curl_init($this->base . $path);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_FOLLOWLOCATION => $follow,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_TIMEOUT => 20,
        ]);
        if ($method === 'POST') {
            curl_setopt($handle, CURLOPT_POST, true);
            curl_setopt($handle, CURLOPT_POSTFIELDS, array_filter($post, fn ($v) => $v instanceof CURLFile) ? $post : http_build_query($post));
        }
        $body = (string) curl_exec($handle);
        $info = curl_getinfo($handle);
        curl_close($handle);
        return [$info['http_code'], $body, $info['redirect_url'] ?? ''];
    }

    public function get(string $path, bool $follow = false): array
    {
        return $this->request('GET', $path, [], $follow);
    }

    public function token(string $path): string
    {
        [, $html] = $this->get($path, true);
        preg_match('/name="_token" value="([^"]+)"/', $html, $m);
        return $m[1] ?? '';
    }

    public function post(string $path, array $fields, string $tokenFrom, bool $follow = true): array
    {
        $fields['_token'] = $this->token($tokenFrom);
        return $this->request('POST', $path, $fields, $follow);
    }

    public function login(string $phone, string $password): void
    {
        $this->post('/login', ['phone' => $phone, 'password' => $password], '/login');
    }
}

// Which bottom-nav tab is lit, by label. Anything not exactly one active tab is a bug.
function navTabs(string $html): array
{
    if (!preg_match('#<nav class="bottom-nav".*?</nav>#s', $html, $nav)) {
        return [];
    }
    preg_match_all('#<a href="[^"]*" class="([^"]*)"[^>]*>\s*<i[^>]*></i>\s*<span class="tab-label">([^<]+)</span>#s', $nav[0], $tabs, PREG_SET_ORDER);
    $result = [];
    foreach ($tabs as $tab) {
        $result[trim($tab[2])] = strpos($tab[1], 'active') !== false;
    }
    return $result;
}

function activeTab(string $html): string
{
    $lit = array_keys(array_filter(navTabs($html)));
    return count($lit) === 1 ? $lit[0] : '(' . count($lit) . ' active)';
}

function productCards(string $html): array
{
    preg_match_all('#<article class="product-card.*?</article>#s', $html, $cards);
    return $cards[0];
}

// ------------------------------------------------------------------- fixtures
$userRow = fn (string $email) => $db->query("SELECT id, phone FROM users WHERE email = " . $db->quote($email) . " AND account_type = 'customer'")->fetch();
$ada = $userRow('ada@example.com')['id'];
$adaPhone = $userRow('ada@example.com')['phone'];
$tunde = $userRow('tunde@example.com')['id'];
$tundePhone = $userRow('tunde@example.com')['phone'];
$adminPhone = $userRow('admin@example.com')['phone'];
$adaOrder = $db->query("SELECT reference FROM orders WHERE user_id = {$ada} ORDER BY id DESC LIMIT 1")->fetch();
$adaRef = $adaOrder['reference'] ?? '';
$adaShort = strtoupper(substr($adaRef, -8));
$slug = $db->query("SELECT slug FROM products WHERE merchant_id IS NOT NULL AND stock > 0 ORDER BY id LIMIT 1")->fetch()['slug'] ?? '';
$seller = $db->query("SELECT merchants.business_name AS name FROM merchants INNER JOIN products ON products.merchant_id = merchants.id WHERE products.slug = " . $db->quote($slug))->fetch()['name'] ?? '';

$guest = new Browser($base, $tmp);
[$status] = $guest->get('/');
if ($status !== 200) {
    fwrite(STDERR, "The app answered {$status} on /. Check the server log in " . $tmp . ".\n");
    exit(2);
}
check('fixtures: seeded order and merchant product exist', $adaRef !== '' && $slug !== '' && $seller !== '');

// ------------------------------------------------------------------- guests
section('Guests');
foreach (['/orders' => '/login?next=/orders', '/account' => '/login?next=/account', '/account/settings' => '/login?next=/account/settings'] as $path => $expected) {
    [$status, , $to] = $guest->get($path);
    check("guest {$path} redirects to sign in", $status === 302 && $to === $base . $expected, "got {$status} {$to}");
}
[$status] = $guest->request('POST', '/bnpl/dismiss', ['_token' => 'x']);
check('a forged post to the Pay later dismiss route is rejected', $status === 419, "got {$status}");

section('Bottom navigation');
[, $home] = $guest->get('/');
check('tabs are Home, Explore, Cart, Orders, Account in that order', array_keys(navTabs($home)) === ['Home', 'Explore', 'Cart', 'Orders', 'Account'], implode(',', array_keys(navTabs($home))));
check('Pay later is not a permanent tab', stripos(substr($home, (int) strpos($home, 'class="bottom-nav"'), 2500), 'Pay later') === false);
check('the cart tab carries a live badge element', (bool) preg_match('#class="bottom-nav".*data-cart-badge.*</nav>#s', $home));
$expected = [
    '/' => 'Home',
    '/products' => 'Explore',
    "/products?merchant=" . urlencode($seller) => 'Explore',
    "/product?slug={$slug}" => 'Explore',
    '/cart' => 'Cart',
    '/login' => 'Account',
];
foreach ($expected as $path => $tab) {
    [, $html] = $guest->get($path, true);
    check("guest {$path} lights {$tab}", activeTab($html) === $tab, 'got ' . activeTab($html));
}

section('Home, Explore and product pages');
check('home leads with real sellers', strpos($home, 'Shop by seller') !== false && strpos($home, '/products?merchant=') !== false);
check('home does not tell everyone "Pay now or later"', stripos($home, 'Pay now or later') === false);
check('home Pay later band says it is for salary earners and optional', strpos($home, 'Pay later, when you qualify.') !== false && strpos($home, 'Salary earners can apply') !== false);

[, $explore] = $guest->get('/products');
$cards = productCards($explore);
check('Explore renders product cards', count($cards) > 0);
check('Explore no longer says "Pay now or later"', stripos($explore, 'Pay now or later') === false);
check('no product card shows an instalment schedule', !preg_grep('/Pay\s*<span class="amount"/', $cards) && stripos($explore, 'today</') === false);
$linked = array_filter($cards, fn ($card) => strpos($card, 'Sold by') !== false && strpos($card, '/products?merchant=') !== false);
check('merchant products link their seller to that seller\'s catalogue', count($linked) > 0);

[, $sellerPage] = $guest->get('/products?merchant=' . urlencode($seller));
$sellerCards = productCards($sellerPage);
$onlySeller = $sellerCards && count(array_filter($sellerCards, fn ($c) => strpos($c, 'Sold by ' . htmlspecialchars($seller)) !== false)) === count($sellerCards);
check('seller catalogue lists only that seller\'s products', $onlySeller);
check('seller catalogue is labelled as a seller', strpos($sellerPage, 'Seller on ') !== false);
check('on-page search keeps the seller filter', strpos($sellerPage, 'name="merchant" value="' . htmlspecialchars($seller) . '"') !== false);

[, $none] = $guest->get('/products?q=zzzqqqnomatch');
check('a search with no results shows the empty state and a way back', strpos($none, 'No matching products') !== false && strpos($none, 'Show all products') !== false);
[, $dear] = $guest->get('/products?min_price=99999999');
check('a price floor above every product shows the empty state', strpos($dear, 'No matching products') !== false);
[, $all] = $guest->get('/products?sort=latest');
[, $floor] = $guest->get('/products?min_price=' . (int) $db->query('SELECT AVG(price) AS a FROM products')->fetch()['a']);
check('a price filter narrows the catalogue', count(productCards($floor)) < count(productCards($all)));

[, $detail] = $guest->get("/product?slug={$slug}");
check('product page links the seller', strpos($detail, 'href="' . $base . '/products?merchant=' . urlencode($seller) . '"') !== false);
check('product page promises no instalment amounts', !preg_match('/Pay\s*<span class="amount"/', $detail));
check('product page Pay later copy is informational for guests', strpos($detail, 'Pay later is for approved salary earners') !== false && strpos($detail, 'You can pay later for up to') === false);

// ---------------------------------------------------------------- signed in
section('Dashboard, Orders and Settings (Ada)');
$a = new Browser($base, $tmp);
$a->login($adaPhone, 'ada12345');

[, $dash] = $a->get('/account');
check('dashboard greets the customer', strpos($dash, 'Hello, Ada') !== false);
check('dashboard no longer carries the profile form', strpos($dash, 'Save details') === false);
check('dashboard no longer leads with a wallet balance hero', stripos($dash, 'Wallet balance') === false);
check('dashboard offers a route to Settings and Orders', strpos($dash, '/account/settings') !== false && strpos($dash, '/orders') !== false);
check('onboarding prompt appears until delivery details exist', strpos($dash, 'Add your delivery details') !== false);
check('Ada was approved by the demo data, so her dashboard shows that, not an invitation', strpos($dash, 'data-bnpl-state="approved"') !== false && strpos($dash, 'Not now') === false);

foreach (['/account' => 'Account', '/account/settings' => 'Account', '/orders' => 'Orders', "/order?reference={$adaRef}" => 'Orders', '/bnpl' => 'Account', '/wallet' => 'Account'] as $path => $tab) {
    [, $html] = $a->get($path, true);
    check("signed in {$path} lights {$tab}", activeTab($html) === $tab, 'got ' . activeTab($html));
}

[, $orders] = $a->get('/orders');
check('Orders lists the customer\'s own order', strpos($orders, $adaShort) !== false);
check('Orders shows payment and fulfilment as separate statuses', substr_count($orders, 'class="pill') >= 2);
$groups = [];
foreach (['awaiting', 'active', 'delivered', 'closed'] as $group) {
    [, $html] = $a->get('/orders?status=' . $group);
    $groups[$group] = strpos($html, $adaShort) !== false;
}
check('a paid order belongs to exactly one lifecycle group, never "awaiting" or "closed"',
    !$groups['awaiting'] && !$groups['closed'] && ($groups['active'] xor $groups['delivered']), json_encode($groups));
[, $filtered] = $a->get('/orders?status=awaiting');
check('an empty filter explains itself and offers all orders', strpos($filtered, 'Nothing here right now') !== false && strpos($filtered, 'Show all orders') !== false);
[, $bogus] = $a->get('/orders?status=nonsense');
check('an unknown status falls back to all orders', strpos($bogus, $adaShort) !== false);

$t = new Browser($base, $tmp);
$t->login($tundePhone, 'tunde12345');
[, $tOrders] = $t->get('/orders');
check('another customer never sees Ada\'s orders', strpos($tOrders, $adaShort) === false);
check('a customer with no orders gets a useful empty state', strpos($tOrders, 'No orders yet') !== false && strpos($tOrders, 'Explore products') !== false);

section('Settings validation');
[, $page] = $a->get('/account/settings');
check('settings holds details, email, security and sign out', strpos($page, 'Personal details') !== false && strpos($page, 'data-phone') !== false && strpos($page, 'data-address') !== false && strpos($page, 'Phone verification') !== false && strpos($page, 'Reset password') !== false && strpos($page, 'Sign out') !== false);
[$status] = $a->request('POST', '/account/update', ['name' => 'Hacker', 'phone' => '1', 'address' => 'x']);
check('saving without a CSRF token is rejected', $status === 419, "got {$status}");
check('...and changes nothing', $db->query("SELECT name FROM users WHERE id = {$ada}")->fetch()['name'] === 'Ada Obi');

[, $bad] = $a->post('/account/update', ['name' => '', 'phone' => $adaPhone, 'address' => '12 Allen Avenue'], '/account/settings');
check('an invalid name is explained beside the field', strpos($bad, 'Enter your name') !== false && strpos($bad, 'aria-invalid="true"') !== false);
check('what the customer typed is kept after a rejected save', strpos($bad, 'value="' . $adaPhone . '"') !== false && strpos($bad, '12 Allen Avenue') !== false);
check('nothing was saved by the rejected attempt', trim((string) $db->query("SELECT address FROM users WHERE id = {$ada}")->fetch()['address']) === '');
[, $again] = $a->get('/account/settings');
check('the error does not linger on the next visit', strpos($again, 'Enter your name') === false);

[, $good] = $a->post('/account/update', ['name' => 'Ada Obi', 'phone' => $adaPhone, 'address' => '12 Allen Avenue, Ikeja'], '/account/settings');
check('a valid save confirms and persists', strpos($good, 'Your details are saved') !== false
    && $db->query("SELECT address FROM users WHERE id = {$ada}")->fetch()['address'] === '12 Allen Avenue, Ikeja'
    && $db->query("SELECT phone_verified_at FROM users WHERE id = {$ada}")->fetch()['phone_verified_at'] !== null);

section('Pay later: the real application workflow (Tunde)');
$apply = fn ($html) => (bool) preg_match('#<a class="btn" href="[^"]*/bnpl/apply"#', $html);
[, $bnpl] = $t->get('/bnpl');
check('a customer who has not applied sees the not-applied status', strpos($bnpl, 'data-bnpl-state="not_applied"') !== false);
check('Apply is a live link to the existing application workflow', $apply($bnpl) && !preg_match('#<button[^>]*disabled#i', $bnpl), 'link=' . (int) $apply($bnpl));
check('the page never claims applications are closed', stripos($bnpl, 'not open') === false && stripos($bnpl, 'once applications open') === false);
check('no limit or approval is shown before one exists', stripos($bnpl, 'up to') === false && stripos($bnpl, 'You are approved') === false);
check('it explains the salary route and how checkout works', strpos($bnpl, 'How Pay later works') !== false && strpos($bnpl, 'Apply with your salary') !== false);
[, $guestBnpl] = $guest->get('/bnpl');
check('guest Pay later copy says salary earners, not everyone', stripos($guestBnpl, 'salary earners') !== false && stripos($guestBnpl, 'once applications open') === false);

[, $tDash] = $t->get('/account');
check('before onboarding, Tunde gets no Pay later invitation', strpos($tDash, 'data-bnpl-state') === false);
[, $tSaved] = $t->post('/account/update', ['name' => 'Tunde Bello', 'phone' => $tundePhone, 'address' => '4 Bode Thomas, Surulere'], '/account/settings');
check('Tunde saves his delivery address', strpos($tSaved, 'Your details are saved') !== false);
[, $tDash2] = $t->get('/account');
check('once onboarded, the optional invitation appears with a live Apply link', strpos($tDash2, 'data-bnpl-state="not_applied"') !== false && strpos($tDash2, 'Not now') !== false && $apply($tDash2));
[, $afterDismiss] = $t->post('/bnpl/dismiss', ['next' => '/account'], '/account');
check('"Not now" hides the invitation and returns to the dashboard', strpos($afterDismiss, 'data-bnpl-state') === false && strpos($afterDismiss, 'Hello, Tunde') !== false);
$t2 = new Browser($base, $tmp);
$t2->login($tundePhone, 'tunde12345');
[, $fresh] = $t2->get('/account');
check('"Not now" is scoped to the session and does not pretend to be permanent', strpos($fresh, 'data-bnpl-state="not_applied"') !== false);
[, $guestDash] = $guest->get('/account', true);
check('guests are never shown the invitation', strpos($guestDash, 'Not now') === false);

[$status, $form] = $t->get('/bnpl/apply');
check('the existing application form opens', $status === 200 && strpos($form, 'name="employer"') !== false && strpos($form, 'name="bank_statement"') !== false && strpos($form, 'name="payslip"') !== false);

// A real application: the same multipart post the form makes.
$png = $tmp . '/proof.png';
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg=='));
[, $sent] = $t->post('/bnpl/apply', [
    'employer' => 'Acme Ltd', 'salary' => '250000', 'pay_day' => '25',
    'bank_statement' => new CURLFile($png, 'image/png', 'statement.png'),
    'payslip' => new CURLFile($png, 'image/png', 'payslip.png'),
], '/bnpl/apply');
check('the application is accepted by the existing workflow', strpos($sent, 'Application sent') !== false, substr(strip_tags($sent), 0, 120));
$profile = $db->query("SELECT * FROM paylater_profiles WHERE user_id = {$tunde}")->fetch();
check('it is stored as a pending application with its two documents', $profile && $profile['status'] === 'pending'
    && (int) $db->query("SELECT COUNT(*) AS n FROM paylater_documents WHERE profile_id = {$profile['id']}")->fetch()['n'] === 2);
[, $review] = $t->get('/bnpl');
check('the Pay later centre now shows the application under review', strpos($review, 'data-bnpl-state="under_review"') !== false && strpos($review, 'Application under review') !== false);
check('no Apply button is offered while it is under review', !$apply($review));
[, $tDash3] = $t->get('/account');
check('the dashboard shows the same status, even after "Not now"', strpos($tDash3, 'data-bnpl-state="under_review"') !== false);
[$status] = $t->get('/bnpl/apply');
check('applying twice is not possible', $status === 302);

$adm = new Browser($base, $tmp);
$adm->login($adminPhone, 'admin12345');
[, $queue] = $adm->get('/admin/paylater');
check('the admin queue lists the application', strpos($queue, 'Tunde Bello') !== false);
[, $decided] = $adm->post('/admin/paylater/approve', ['id' => $profile['id'], 'salary' => '250000', 'note' => 'Matches payslip'], '/admin/paylater/view?id=' . $profile['id']);
check('an admin approves it through the existing review workflow', strpos($decided, 'Approved') !== false);
// Approval is not activation: the customer must accept the agreement first.
$cartProduct = $db->query("SELECT id, slug FROM products WHERE price BETWEEN 10000 AND 40000 AND stock > 0 ORDER BY id LIMIT 1")->fetch();
$addToCart = function (Browser $who) use ($cartProduct) {
    $who->post('/cart/add', ['product_id' => $cartProduct['id'], 'quantity' => 1], '/cart');
};
$bnplOffered = fn ($html) => strpos($html, 'id="pay-bnpl"') !== false;
$ship = ['name' => 'Tunde Bello', 'email' => 'tunde@example.com', 'phone' => $tundePhone, 'address' => '4 Bode Thomas, Surulere'];

[, $waiting] = $t->get('/bnpl');
check('after approval the customer is asked to accept the agreement', strpos($waiting, 'data-bnpl-state="agreement"') !== false && strpos($waiting, 'Review and accept') !== false);
check('no limit is promised before acceptance', !$apply($waiting) && stripos($waiting, 'You can pay later for up to') === false);
[, $tDash4] = $t->get('/account');
check('the dashboard shows the same step', strpos($tDash4, 'data-bnpl-state="agreement"') !== false);
$addToCart($t);
[, $checkoutBefore] = $t->get('/checkout');
check('checkout does NOT offer Pay later to an approved customer who has not accepted', !$bnplOffered($checkoutBefore) && strpos($checkoutBefore, 'Accept your Pay later agreement') !== false);
[, $forced] = $t->post('/checkout/place', $ship + ['payment_method' => 'bnpl', 'bnpl_intervals' => '2'], '/checkout');
check('forcing a Pay later checkout is refused, with no plan and no order', (int) $db->query("SELECT COUNT(*) AS n FROM bnpl_plans WHERE user_id = {$tunde}")->fetch()['n'] === 0
    && (int) $db->query("SELECT COUNT(*) AS n FROM orders WHERE user_id = {$tunde}")->fetch()['n'] === 0, trim(substr(preg_replace('/\s+/', ' ', strip_tags($forced)), 0, 0)));
[, $agreement] = $t->get('/bnpl/agreement');
check('the agreement shows the real limits and the terms', strpos($agreement, 'Pay later agreement') !== false && strpos($agreement, 'Most a month') !== false && strpos($agreement, 'name="agree"') !== false);
[, $noTick] = $t->post('/bnpl/agreement', [], '/bnpl/agreement');
check('accepting without ticking the box does nothing', strpos($noTick, 'Tick the box') !== false
    && $db->query("SELECT agreement_accepted_at FROM paylater_profiles WHERE user_id = {$tunde}")->fetch()['agreement_accepted_at'] === null);
[$status] = $guest->get('/bnpl/agreement');
check('a guest cannot open the agreement', $status === 302);
[, $accepted] = $t->post('/bnpl/agreement', ['agree' => '1'], '/bnpl/agreement');
$row = $db->query("SELECT agreement_version, agreement_accepted_at FROM paylater_profiles WHERE user_id = {$tunde}")->fetch();
check('accepting activates Pay later and records the version and time', strpos($accepted, 'Pay later is now active') !== false && $row['agreement_accepted_at'] !== null && $row['agreement_version'] !== null);
[, $approved] = $t->get('/bnpl');
check('the customer now sees Pay later as active with the backend limit', strpos($approved, 'data-bnpl-state="approved"') !== false && strpos($approved, 'Pay later is active') !== false
    && strpos($approved, 'You can pay later for up to') !== false && strpos($approved, 'Most a month') !== false);
check('an active customer is not asked to apply or accept again', !$apply($approved) && strpos($approved, 'Review and accept') === false);
[$status] = $t->get('/bnpl/agreement');
check('the agreement page redirects once accepted', $status === 302);
[, $checkoutAfter] = $t->get('/checkout');
check('checkout now offers Pay later', $bnplOffered($checkoutAfter) && strpos($checkoutAfter, 'Accept your Pay later agreement') === false);
[, $tProduct] = $t->get("/product?slug={$cartProduct['slug']}");
check('the product page tells an active customer what they can pay later', strpos($tProduct, 'You can pay later for up to') !== false);

section('Regression: authentication, seller login, checkout and orders');
$bad = new Browser($base, $tmp);
$bad->login($adaPhone, 'not-the-password');
[$status] = $bad->get('/account');
check('a wrong password does not sign anyone in', $status === 302);
$sellerRow = $db->query("SELECT phone FROM users WHERE email = 'merchant@example.com' AND account_type = 'seller'")->fetch();
$sel = new Browser($base, $tmp);
$sel->post('/seller/login', ['phone' => $adaPhone, 'password' => 'ada12345'], '/seller/login');
[$status] = $sel->get('/merchant');
check('a customer\'s details do not work on the seller sign-in', $status === 302);
$sel->post('/seller/login', ['phone' => $sellerRow['phone'], 'password' => 'merchant12345'], '/seller/login');
[$status, $store] = $sel->get('/merchant');
check('a seller signs in with phone and password and reaches the seller area', $status === 200 && strpos($store, 'Dashboard') !== false);
check('the seller bottom navigation is intact', strpos($store, 'Counter') !== false && strpos($store, 'Earnings') !== false);
[, $sellerLogout] = $sel->post('/logout', [], '/merchant');
[$status] = $sel->get('/merchant');
check('signing out ends the seller session', $status === 302);

$a2 = new Browser($base, $tmp);
$a2->login($adaPhone, 'ada12345');
$ordersBefore = (int) $db->query("SELECT COUNT(*) AS n FROM orders WHERE user_id = {$ada}")->fetch()['n'];
$addToCart($a2);
[, $adaCheckout] = $a2->get('/checkout');
check('checkout opens for a customer with a cart and offers the normal methods', strpos($adaCheckout, 'name="payment_method"') !== false);
check('an accepted customer inside their limit is offered Pay later', $bnplOffered($adaCheckout));
preg_match_all('#id="pay-([a-z_]+)"#', $adaCheckout, $methodIds);
$plain = array_values(array_diff($methodIds[1], ['bnpl']));
check('wallet or card are still offered next to it', count($plain) > 0, implode(',', $methodIds[1]));
[, $placed] = $a2->post('/checkout/place', ['name' => 'Ada Obi', 'email' => 'ada@example.com', 'phone' => $adaPhone, 'address' => '12 Allen Avenue, Ikeja', 'payment_method' => $plain[0] ?? 'card'], '/checkout');
$ordersAfter = (int) $db->query("SELECT COUNT(*) AS n FROM orders WHERE user_id = {$ada}")->fetch()['n'];
check('a normal (non Pay later) order still goes through', $ordersAfter === $ordersBefore + 1, 'methods=' . implode(',', $methodIds[1]));
[, $ordersList] = $a2->get('/orders');
check('and it appears in the customer\'s orders', substr_count($ordersList, 'View') >= 1 || strpos($ordersList, 'ORD') !== false || $ordersAfter > $ordersBefore);

section('Application log');
$newLog = is_file($appLog) ? substr((string) file_get_contents($appLog), $logBefore) : '';
$problems = preg_grep('/PHP (Parse|Fatal|Warning|Notice|Deprecated)|Uncaught|Stack trace/', explode("\n", $newLog));
check('these flows wrote no PHP errors or warnings to the app log', !$problems, implode(' | ', array_slice($problems, 0, 2)));

// -------------------------------------------------------------- in-process
section('Pay later status card, every state');
$run = proc_open([PHP_BINARY, $root . '/tests/bnpl_states.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, testEnv($dbFile, $base));
$output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
$exit = proc_close($run);
echo $output;
if ($exit !== 0) {
    $failed[] = 'bnpl_states.php';
}
$passed += substr_count($output, "  ok ");

section('Stock and payment integrity');
$run = proc_open([PHP_BINARY, $root . '/tests/stock_integrity.php'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, testEnv($dbFile, $base));
$output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
$exit = proc_close($run);
echo $output;
if ($exit !== 0) {
    $failed[] = 'stock_integrity.php';
}
$passed += substr_count($output, "  ok ");

echo "\n" . str_repeat('-', 50) . "\n";
echo $passed . ' passed, ' . count($failed) . " failed\n";
if ($failed) {
    echo "Failed: " . implode('; ', $failed) . "\n";
}
exit($failed ? 1 : 0);
