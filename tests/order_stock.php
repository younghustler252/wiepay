<?php
// Stock and payment integrity: an order is only 'paid' if its stock was taken, stock never
// goes below zero, and repeated or parallel payment confirmations take it once.
// Run by tests/run.php, or on its own against an installed database:
//   PAYSTACK_SIMULATE=1 php tests/order_stock.php
// (it adds a few throwaway products, customers and orders to that database)
//
// The parallel cases start real PHP processes against the same database file, so they
// prove the claim and the conditional stock update hold under contention, not just in sequence.

chdir(dirname(__DIR__));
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

// ---- worker mode: wait for the start time, then run one action and report what happened
if (($argv[1] ?? '') === 'worker') {
    [, , $action, $startAt, $argument] = $argv;
    while (microtime(true) < (float) $startAt) {
        usleep(200);
    }
    try {
        if ($action === 'markPaid') {
            $row = Order_markPaid(new PaymentReference($argument));
            echo json_encode(['result' => 'paid', 'status' => $row['status']]);
        } elseif ($action === 'complete') {
            $row = Checkout_complete(new PaymentReference($argument));
            echo json_encode(['result' => 'paid', 'status' => $row['status']]);
        }
    } catch (OrderStockShortage $e) {
        echo json_encode(['result' => 'shortage']);
    } catch (Exception $e) {
        echo json_encode(['result' => 'error', 'message' => $e->getMessage()]);
    }
    exit(0);
}

$failures = 0;

function expect(string $name, bool $condition, string $detail = ''): void
{
    global $failures;
    if (!$condition) {
        $failures++;
    }
    echo ($condition ? '  ok    ' : '  FAIL  ') . $name . ($condition || $detail === '' ? '' : "  ({$detail})") . "\n";
}

function makeProduct(int $stock, float $price = 1000.0): int
{
    static $n = 0;
    $n++;
    $category = db_fetch("SELECT id FROM categories ORDER BY id LIMIT 1");
    return Product_create([
        'name' => 'Stock test item ' . $n . ' ' . bin2hex(random_bytes(3)),
        'description' => 'Throwaway product for the stock integrity tests',
        'category_id' => (int) $category['id'],
        'price' => $price,
        'old_price' => 0.0,
        'stock' => $stock,
    ]);
}

function stockOf(int $productId): int
{
    return (int) db_fetch("SELECT stock FROM products WHERE id = ?", [$productId])['stock'];
}

function orderRow(string $reference): array
{
    return db_fetch("SELECT * FROM orders WHERE reference = ?", [$reference]);
}

function customer(): array
{
    // Any customer the Pay later backend has approved: the seeded demo data has one, and
    // other tests may have changed their email, so it is found by standing, not by name.
    return db_fetch(
        "SELECT users.* FROM users INNER JOIN paylater_profiles ON paylater_profiles.user_id = users.id"
        . " WHERE users.account_type = 'customer' AND paylater_profiles.status = 'approved' ORDER BY users.id LIMIT 1"
    );
}

// Places a pending order for the given [productId => quantity] lines and returns its reference.
function placeOrder(array $lines, string $method = 'paystack', bool $guest = false): string
{
    $account = customer();
    $items = [];
    $total = 0.0;
    foreach ($lines as $productId => $quantity) {
        $row = Product_findById($productId);
        $items[] = ['product_id' => $productId, 'name' => $row['name'], 'price' => (float) $row['price'], 'quantity' => $quantity];
        $total += (float) $row['price'] * $quantity;
    }
    $reference = new PaymentReference(generate_reference('ORDER'));
    Order_place([
        'user_id' => $guest ? null : (int) $account['id'],
        'name' => $account['name'],
        'email' => $guest ? 'guest@example.test' : (string) $account['email'],
        'phone' => (string) $account['phone'],
        'address' => '12 Allen Avenue, Ikeja',
    ], $items, $total, $method, $reference);
    return $reference->value();
}

// Starts one process per task at the same instant and returns what each one reported.
function inParallel(array $tasks): array
{
    $startAt = microtime(true) + 0.6;
    $running = [];
    foreach ($tasks as $i => [$action, $reference]) {
        $running[$i] = proc_open(
            [PHP_BINARY, __FILE__, 'worker', $action, (string) $startAt, $reference],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes
        );
        $running[$i] = [$running[$i], $pipes];
    }
    $results = [];
    foreach ($running as $i => [$process, $pipes]) {
        $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        proc_close($process);
        $results[$i] = json_decode(trim($out), true) ?? ['result' => 'unreadable', 'raw' => $out];
    }
    return $results;
}

$ada = customer();
$adaId = (int) $ada['id'];

echo "\nPaying an order takes its stock\n";
$a = makeProduct(5);
$ref = placeOrder([$a => 2]);
$row = Order_markPaid(new PaymentReference($ref));
expect('a paid order is marked paid', $row['status'] === 'paid');
expect('and its stock is taken exactly once', stockOf($a) === 3, 'stock ' . stockOf($a));

echo "\nRepeating the confirmation\n";
$again = Order_markPaid(new PaymentReference($ref));
expect('confirming a paid order again returns it unchanged', $again['status'] === 'paid');
expect('and does not take stock again', stockOf($a) === 3, 'stock ' . stockOf($a));

echo "\nNot enough stock\n";
$b = makeProduct(1);
$c = makeProduct(10);
$short = placeOrder([$c => 3, $b => 2]);
$threw = false;
try {
    Order_markPaid(new PaymentReference($short));
} catch (OrderStockShortage $e) {
    $threw = true;
}
expect('paying for more than is in stock is refused', $threw);
expect('the order is not marked paid', orderRow($short)['status'] === 'pending', orderRow($short)['status']);
expect('no line of it keeps a partial stock deduction', stockOf($b) === 1 && stockOf($c) === 10, 'b=' . stockOf($b) . ' c=' . stockOf($c));

$z = makeProduct(0);
$none = placeOrder([$z => 1]);
$threw = false;
try {
    Order_markPaid(new PaymentReference($none));
} catch (OrderStockShortage $e) {
    $threw = true;
}
expect('a sold out product is refused and stock stays at zero', $threw && stockOf($z) === 0 && orderRow($none)['status'] === 'pending');

echo "\nWallet checkout and counter sales: the debit goes back with the order\n";
db_query("UPDATE users SET wallet_balance = 50000 WHERE id = ?", [$adaId]);
$w = makeProduct(1, 2000.0);
$walletRef = new PaymentReference(generate_reference('ORDER'));
$ordersBefore = (int) db_fetch("SELECT COUNT(*) AS n FROM orders")['n'];
$balanceBefore = Wallet_balance($adaId);
db_query("UPDATE products SET stock = 0 WHERE id = ?", [$w]);   // sold out between the cart check and payment
$items = [['product_id' => $w, 'name' => 'Wallet item', 'price' => 2000.0, 'quantity' => 1]];
$opened = db_begin_transaction();
$caught = false;
try {
    Order_place(['user_id' => $adaId, 'name' => $ada['name'], 'email' => $ada['email'], 'phone' => $ada['phone'], 'address' => '12 Allen Avenue, Ikeja'], $items, 2000.0, 'wallet', $walletRef);
    Wallet_debit($adaId, new PositiveMoney(2000.0), $walletRef);
    Order_markPaid($walletRef);
    if ($opened) {
        db_commit();
    }
} catch (Exception $e) {
    $caught = $e instanceof OrderStockShortage;
    if ($opened) {
        db_rollback();
    }
}
expect('a wallet payment for sold out stock fails', $caught);
expect('the wallet is not charged', Wallet_balance($adaId) == $balanceBefore, Wallet_balance($adaId) . ' vs ' . $balanceBefore);
expect('and no order is left behind', (int) db_fetch("SELECT COUNT(*) AS n FROM orders")['n'] === $ordersBefore);

echo "\nCard payment confirmed, but the stock is gone\n";
$d = makeProduct(1, 3000.0);
$cardRef = placeOrder([$d => 1]);
db_query("UPDATE products SET stock = 0 WHERE id = ?", [$d]);    // someone else bought the last one
$walletBefore = Wallet_balance($adaId);
$message = '';
try {
    Checkout_complete(new PaymentReference($cardRef));
} catch (Exception $e) {
    $message = $e->getMessage();
}
$order = orderRow($cardRef);
expect('the order is held as stock_failed, never paid', $order['status'] === 'stock_failed', $order['status']);
expect('the customer is told what happened and where their money is', strpos($message, 'sold out') !== false && strpos($message, 'returned to your wallet') !== false, $message);
expect('their payment is returned to their wallet', Wallet_balance($adaId) == $walletBefore + 3000.0, Wallet_balance($adaId) . ' vs ' . ($walletBefore + 3000.0));
expect('stock is untouched and never negative', stockOf($d) === 0);
expect('the order is not in the fulfilment queue or revenue', (int) db_fetch("SELECT COUNT(*) AS n FROM orders WHERE reference = ? AND status = 'paid'", [$cardRef])['n'] === 0);

try {
    Checkout_complete(new PaymentReference($cardRef));
} catch (Exception $e) {
    $message = $e->getMessage();
}
expect('a repeated callback is refused with the same outcome', orderRow($cardRef)['status'] === 'stock_failed' && strpos($message, 'sold out') !== false);
expect('and refunds only once', Wallet_balance($adaId) == $walletBefore + 3000.0, Wallet_balance($adaId) . ' vs ' . ($walletBefore + 3000.0));
$refunds = (int) db_fetch("SELECT COUNT(*) AS n FROM wallet_transactions WHERE reference = ?", ['REFUND-' . $cardRef])['n'];
expect('there is exactly one refund record', $refunds === 1, (string) $refunds);

$guestProduct = makeProduct(1, 1500.0);
$guestRef = placeOrder([$guestProduct => 1], 'paystack', true);
db_query("UPDATE products SET stock = 0 WHERE id = ?", [$guestProduct]);
$message = '';
try {
    Checkout_complete(new PaymentReference($guestRef));
} catch (Exception $e) {
    $message = $e->getMessage();
}
expect('a guest order is held for staff with its reference, not lost', orderRow($guestRef)['status'] === 'stock_failed' && strpos($message, $guestRef) !== false, $message);

echo "\nPay later: first instalment cleared, stock gone\n";
$e1 = makeProduct(1, 12000.0);
$bnplRef = placeOrder([$e1 => 1], 'bnpl');
$bnplOrder = orderRow($bnplRef);
db_query("UPDATE users SET wallet_balance = 100000 WHERE id = ?", [$adaId]);
$balance = Wallet_balance($adaId);
$plan = Bnpl_start((int) $bnplOrder['id'], $adaId, 12000.0, 2);
db_query("UPDATE products SET stock = 0 WHERE id = ?", [$e1]);
$result = Bnpl_collectFirst($plan);
expect('the plan is reported as failed, not paid', $result['status'] === 'failed', $result['status']);
expect('the order is held as stock_failed', orderRow($bnplRef)['status'] === 'stock_failed');
expect('the plan is cancelled and cannot be collected', Bnpl_findPlan((int) $plan['id'])['status'] === 'cancelled');
expect('the first instalment went back to the wallet', Wallet_balance($adaId) == $balance, Wallet_balance($adaId) . ' vs ' . $balance);
expect('and the instalment no longer reads as paid', db_fetch("SELECT status FROM bnpl_installments WHERE plan_id = ? AND position = 1", [(int) $plan['id']])['status'] === 'refunded');

echo "\nA successful Pay later order still goes through\n";
$e2 = makeProduct(3, 12000.0);
$okRef = placeOrder([$e2 => 1], 'bnpl');
$okPlan = Bnpl_start((int) orderRow($okRef)['id'], $adaId, 12000.0, 2);
$ok = Bnpl_collectFirst($okPlan);
expect('the first instalment releases the order', $ok['status'] === 'paid' && orderRow($okRef)['status'] === 'paid', $ok['status'] . '/' . orderRow($okRef)['status']);
expect('and takes its stock once', stockOf($e2) === 2, (string) stockOf($e2));

echo "\nParallel requests\n";
$last = makeProduct(1, 1200.0);
$first = placeOrder([$last => 1]);
$second = placeOrder([$last => 1]);
$results = inParallel([['markPaid', $first], ['markPaid', $second]]);
$outcomes = array_column($results, 'result');
sort($outcomes);
expect('two orders racing for the last unit: one is paid, one is refused', $outcomes === ['paid', 'shortage'], json_encode($results));
expect('stock is exactly zero, never negative', stockOf($last) === 0, (string) stockOf($last));
$paidCount = (int) db_fetch("SELECT COUNT(*) AS n FROM orders WHERE reference IN (?, ?) AND status = 'paid'", [$first, $second])['n'];
expect('exactly one of them is paid', $paidCount === 1, (string) $paidCount);

$same = makeProduct(1, 900.0);
$onlyRef = placeOrder([$same => 1]);
$results = inParallel([['complete', $onlyRef], ['complete', $onlyRef], ['complete', $onlyRef]]);
$states = array_unique(array_column($results, 'status'));
expect('three simultaneous callbacks for one order all end with it paid', $states === ['paid'], json_encode($results));
expect('and take its single unit of stock once', stockOf($same) === 0, (string) stockOf($same));

$loser = (orderRow($first)['status'] === 'paid') ? $second : $first;
$walletBefore = Wallet_balance($adaId);
$results = inParallel([['complete', $loser], ['complete', $loser]]);
expect('two simultaneous callbacks for the refused order both fail cleanly', count(array_filter($results, fn ($r) => $r['result'] === 'error' && strpos($r['message'], 'sold out') !== false)) === 2, json_encode($results));
expect('the order ends stock_failed', orderRow($loser)['status'] === 'stock_failed');
expect('and the refund is credited once', Wallet_balance($adaId) == $walletBefore + 1200.0, Wallet_balance($adaId) . ' vs ' . ($walletBefore + 1200.0));

echo "\n" . ($failures === 0 ? 'all stock integrity checks passed' : $failures . ' stock integrity check(s) failed') . "\n";
exit($failures === 0 ? 0 : 1);
