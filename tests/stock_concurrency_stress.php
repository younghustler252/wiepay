<?php
// Concurrency stress for the Stage 2A stock and payment rules. Not part of
// tests/run.php (it is slower and meant to be pointed at the real database engine):
//
//   DB_DRIVER=mysql DB_NAME=... DB_USERNAME=... DB_PASSWORD=... PAYSTACK_SIMULATE=1 \
//       php tests/stock_concurrency_stress.php [rounds]
//
// It adds throwaway products and orders to that database. Each scenario starts many
// real PHP processes at the same instant and then checks the invariants that matter:
//   - stock never goes negative and equals what was there minus what paid orders took;
//   - an order is paid only if its stock was taken, and its paid event fired once;
//   - a Pay later shortage is refunded exactly once and leaves no active plan.

chdir(dirname(__DIR__));
ini_set('display_errors', '1');
error_reporting(E_ALL);

$worker = ($argv[1] ?? '') === '--worker';

$_SERVER['REQUEST_URI'] = '/';
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['HTTP_HOST'] = '127.0.0.1';
@session_start();
$config = require 'config.php';
include_once 'helpers.php';
include_once 'database.php';
include_once 'kernel/plugin_loader.php';
define('PAGES_DIR', getcwd() . '/pages');
$glob_listeners = [];
load_filters();
load_hooks();
load_value_objects();
load_core();
load_modules();

if ($worker) {
    // The paid event logs one line per firing; collect them in a shared file.
    ini_set('log_errors', '1');
    ini_set('error_log', getenv('STRESS_LOG'));

    $mode = $argv[2];
    $reference = $argv[3];
    while (microtime(true) < (float) $argv[4]) {
        usleep(300);
    }
    try {
        if ($mode == 'complete') {
            Checkout_complete(new PaymentReference($reference));
        } elseif ($mode == 'markPaid') {
            Order_markPaid(new PaymentReference($reference));
        } else {
            Bnpl_confirmPaystackPayment(new PaymentReference($reference));
        }
        echo "OK\n";
    } catch (Exception $e) {
        $held = in_array($e->getCode(), [Order_stockShortageCode(), Order_cancelledCode()], true);
        echo ($held ? 'HELD' : 'ERROR ' . $e->getMessage()) . "\n";
    }
    exit(0);
}

$failures = 0;
$logFile = tempnam(sys_get_temp_dir(), 'stress');
putenv('STRESS_LOG=' . $logFile);
$rounds = max(1, (int) ($argv[1] ?? 3));

function expect(string $name, bool $condition, string $detail = ''): void
{
    global $failures;
    if (!$condition) {
        $failures++;
    }
    echo ($condition ? '  ok    ' : '  FAIL  ') . $name . ($condition || $detail === '' ? '' : "  ({$detail})") . "\n";
}

function stockOf(int $productId): int
{
    return (int) db_fetch("SELECT stock FROM products WHERE id = ?", [$productId])['stock'];
}

function statusOf(string $reference): string
{
    return (string) Order_findByReference(new PaymentReference($reference))['status'];
}

function customer(): array
{
    return db_fetch(
        "SELECT users.id, users.name, users.email, users.phone FROM users"
        . " INNER JOIN paylater_profiles ON paylater_profiles.user_id = users.id"
        . " WHERE users.account_type = 'customer' AND paylater_profiles.status = 'approved' ORDER BY users.id LIMIT 1"
    );
}

function product(int $stock, int $price = 1000): array
{
    $category = db_fetch("SELECT id FROM categories ORDER BY id LIMIT 1");
    $id = Product_createForPlatform([
        'name' => 'Stress ' . bin2hex(random_bytes(4)),
        'description' => 'Throwaway product for the concurrency stress test',
        'category_id' => (int) $category['id'],
        'price' => $price,
        'old_price' => 0,
        'stock' => $stock,
    ]);

    return Product_findById($id);
}

function order(array $lines, string $method = 'paystack'): string
{
    $user = customer();
    $items = [];
    $total = 0.0;
    foreach ($lines as [$product, $quantity]) {
        $items[] = ['product_id' => (int) $product['id'], 'name' => $product['name'], 'price' => (float) $product['price'], 'quantity' => $quantity];
        $total += (float) $product['price'] * $quantity;
    }
    $reference = new PaymentReference(generate_reference('ORDER'));
    Order_place([
        'user_id' => (int) $user['id'],
        'name' => $user['name'],
        'email' => $user['email'] ?: 'stress@example.test',
        'phone' => $user['phone'],
        'address' => '12 Test Street, Lagos',
    ], $items, $total, $method, $reference);

    return $reference->value();
}

// Start every job at the same instant, wait for all, and return their outputs.
function race(array $jobs): array
{
    $start = microtime(true) + 1.0;
    $procs = [];
    foreach ($jobs as $i => [$mode, $reference]) {
        $proc = proc_open(
            [PHP_BINARY, __FILE__, '--worker', $mode, $reference, sprintf('%.6f', $start)],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            getcwd(),
            getenv()
        );
        $procs[$i] = [$proc, $pipes];
    }
    $results = [];
    foreach ($procs as $i => [$proc, $pipes]) {
        $results[$i] = trim(stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]));
        proc_close($proc);
    }

    return $results;
}

function paidEvents(string $reference): int
{
    global $logFile;
    return substr_count((string) file_get_contents($logFile), "paid on {$reference},");
}

function errorsIn(array $results): array
{
    return array_values(array_filter($results, fn ($r) => !in_array($r, ['OK', 'HELD'], true)));
}

echo "Concurrency stress ({$rounds} round(s) of each scenario) on " . db_connect()->getAttribute(PDO::ATTR_DRIVER_NAME) . "\n";

for ($round = 1; $round <= $rounds; $round++) {
    echo "\nRound {$round}\n";

    // A. Twelve different orders, one unit each, three units in stock.
    $p = product(3);
    $refs = [];
    for ($i = 0; $i < 12; $i++) {
        $refs[] = order([[$p, 1]]);
    }
    $results = race(array_map(fn ($r) => ['complete', $r], $refs));
    $paid = count(array_filter($refs, fn ($r) => statusOf($r) == 'paid'));
    $held = count(array_filter($refs, fn ($r) => statusOf($r) == 'payment_review'));
    expect('A: 12 orders for 3 units: exactly 3 are paid, 9 held, no errors', $paid == 3 && $held == 9 && !errorsIn($results), "paid {$paid}, held {$held}, " . json_encode(errorsIn($results)));
    expect('A: stock is exactly zero and never negative', stockOf((int) $p['id']) == 0);
    expect('A: each paid order fired its paid event once, held ones never', count(array_filter($refs, fn ($r) => paidEvents($r) != (statusOf($r) == 'paid' ? 1 : 0))) == 0);

    // B. Orders of two units competing for five.
    $p = product(5);
    $refs = [];
    for ($i = 0; $i < 4; $i++) {
        $refs[] = order([[$p, 2]]);
    }
    $results = race(array_map(fn ($r) => ['complete', $r], $refs));
    $paid = count(array_filter($refs, fn ($r) => statusOf($r) == 'paid'));
    expect('B: 4 orders of 2 for 5 units: exactly 2 paid, 1 unit left', $paid == 2 && stockOf((int) $p['id']) == 1 && !errorsIn($results), "paid {$paid}, stock " . stockOf((int) $p['id']));

    // C. One order, ten simultaneous callbacks of both kinds.
    $p = product(10);
    $ref = order([[$p, 2]]);
    $jobs = [];
    for ($i = 0; $i < 10; $i++) {
        $jobs[] = [$i % 3 == 0 ? 'markPaid' : 'complete', $ref];
    }
    $results = race($jobs);
    expect('C: ten callbacks for one order: paid, no errors', statusOf($ref) == 'paid' && !errorsIn($results), json_encode(errorsIn($results)));
    expect('C: stock taken exactly once', stockOf((int) $p['id']) == 8, (string) stockOf((int) $p['id']));
    expect('C: the paid event fired exactly once', paidEvents($ref) == 1, (string) paidEvents($ref));

    // D. Deadlock probe: orders list the same two products in opposite orders.
    $one = product(15);
    $two = product(15);
    $refs = [];
    for ($i = 0; $i < 10; $i++) {
        $refs[] = order([[$one, 1], [$two, 1]]);
        $refs[] = order([[$two, 1], [$one, 1]]);
    }
    $results = race(array_map(fn ($r) => ['complete', $r], $refs));
    $paid = count(array_filter($refs, fn ($r) => statusOf($r) == 'paid'));
    expect('D: opposite line orders: no deadlock or lock errors', !errorsIn($results), json_encode(errorsIn($results)));
    expect('D: 20 orders for 15+15 units: exactly 15 paid, both stocks zero', $paid == 15 && stockOf((int) $one['id']) == 0 && stockOf((int) $two['id']) == 0, "paid {$paid}, " . stockOf((int) $one['id']) . '/' . stockOf((int) $two['id']));

    // E. Pay later shortage with six simultaneous callbacks for the first instalment.
    $user = customer();
    // Plans from earlier rounds would use up the customer's monthly Pay later limit.
    db_query("UPDATE bnpl_plans SET status = 'settled' WHERE user_id = ? AND status IN ('pending', 'active')", [(int) $user['id']]);
    db_query("UPDATE users SET wallet_balance = 500000 WHERE id = ?", [(int) $user['id']]);
    $p = product(1, 10000);
    $ref = order([[$p, 2]], 'bnpl');
    $placed = Order_findByReference(new PaymentReference($ref));
    $plan = Bnpl_start((int) $placed['id'], (int) $user['id'], (float) $placed['total'], Bnpl_defaultChoice());
    $first = db_fetch("SELECT * FROM bnpl_installments WHERE plan_id = ? AND position = 1", [(int) $plan['id']]);
    $attempt = Bnpl_attemptReference($first['reference'], 1);
    db_query("UPDATE bnpl_installments SET attempts = 1 WHERE id = ?", [(int) $first['id']]);
    $before = (float) Wallet_balance((int) $user['id']);
    $results = race(array_fill(0, 6, ['bnplCallback', $attempt]));
    $first = db_fetch("SELECT * FROM bnpl_installments WHERE id = ?", [(int) $first['id']]);
    $refunds = (int) db_fetch("SELECT COUNT(*) AS c FROM wallet_transactions WHERE reference = ?", ['REFUND-' . $attempt])['c'];
    expect('E: Pay later shortage, 6 callbacks: no errors', !errorsIn($results), json_encode(errorsIn($results)));
    expect('E: the plan is cancelled and none is active for the order', Bnpl_findPlan((int) $plan['id'])['status'] == 'cancelled' && (int) db_fetch("SELECT COUNT(*) AS c FROM bnpl_plans WHERE order_id = ? AND status = 'active'", [(int) $placed['id']])['c'] == 0);
    expect('E: the instalment is marked refunded, not paid', $first['status'] == 'refunded', (string) $first['status']);
    // The instalment was paid at the gateway, so the refund is the wallet's only change.
    expect('E: the refund exists exactly once and the wallet gained exactly the instalment', $refunds == 1 && abs((float) Wallet_balance((int) $user['id']) - ($before + (float) $first['amount'])) < 0.01, "refunds {$refunds}, wallet {$before} -> " . Wallet_balance((int) $user['id']) . ", instalment {$first['amount']}");
    expect('E: the order is never paid and nothing can be fulfilled', statusOf($ref) != 'paid' && stockOf((int) $p['id']) == 1 && paidEvents($ref) == 0);

    // F. Pay later with stock and six simultaneous callbacks: released once.
    $p = product(5, 10000);
    $ref = order([[$p, 1]], 'bnpl');
    $placed = Order_findByReference(new PaymentReference($ref));
    $plan = Bnpl_start((int) $placed['id'], (int) $user['id'], (float) $placed['total'], Bnpl_defaultChoice());
    $first = db_fetch("SELECT * FROM bnpl_installments WHERE plan_id = ? AND position = 1", [(int) $plan['id']]);
    db_query("UPDATE bnpl_installments SET attempts = 1 WHERE id = ?", [(int) $first['id']]);
    $attempt = Bnpl_attemptReference($first['reference'], 1);
    $results = race(array_fill(0, 6, ['bnplCallback', $attempt]));
    expect('F: Pay later with stock, 6 callbacks: no errors', !errorsIn($results), json_encode(errorsIn($results)));
    expect('F: order paid, plan active, stock taken exactly once', statusOf($ref) == 'paid' && Bnpl_findPlan((int) $plan['id'])['status'] == 'active' && stockOf((int) $p['id']) == 4, 'stock ' . stockOf((int) $p['id']));
    expect('F: the order paid event fired exactly once', paidEvents($ref) == 1, (string) paidEvents($ref));
}

unlink($logFile);
echo $failures === 0 ? "\nAll concurrency checks passed\n" : "\n{$failures} concurrency check(s) failed\n";
exit($failures === 0 ? 0 : 1);
