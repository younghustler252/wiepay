<?php
// Stock and payment integrity. Run by tests/run.php, or on its own against an installed
// database:  php tests/stock_integrity.php   (it adds throwaway orders to that database)
//
// Proves, with the real checkout code and no stubbed stock:
//   - an order is only marked paid when every line's stock was actually taken;
//   - a shortage leaves the order unpaid, takes no stock and keeps the payment on hold;
//   - repeated, or simultaneous, completions take stock once;
//   - two orders racing for the last unit cannot both be paid.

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

// A child process used by the race tests: complete one order and report how it went.
if ($worker) {
    $mode = $argv[2] ?? 'markPaid';
    $reference = new PaymentReference($argv[3] ?? '');
    // Everyone waits for the same instant so the requests really do overlap.
    while (microtime(true) < (float) ($argv[4] ?? 0)) {
        usleep(500);
    }
    try {
        $mode == 'complete' ? Checkout_complete($reference) : Order_markPaid($reference);
        echo "OK\n";
    } catch (Exception $e) {
        echo ($e->getCode() == Order_stockShortageCode() ? 'SHORT' : 'ERROR ' . $e->getMessage()) . "\n";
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

function stockOf(int $productId): int
{
    return (int) db_fetch("SELECT stock FROM products WHERE id = ?", [$productId])['stock'];
}

function statusOf(string $reference): string
{
    return (string) Order_findByReference(new PaymentReference($reference))['status'];
}

// A throwaway product with exactly $stock units, so no seeded stock is touched.
function makeProduct(int $stock): array
{
    $category = db_fetch("SELECT id FROM categories ORDER BY id LIMIT 1");
    $id = Product_createForPlatform([
        'name' => 'Stock test ' . bin2hex(random_bytes(4)),
        'description' => 'Throwaway product for the stock integrity test',
        'category_id' => (int) $category['id'],
        'price' => 1000,
        'old_price' => 0,
        'stock' => $stock,
    ]);

    return Product_findById($id);
}

// The seeded customer with an approved Pay later profile. Looked up by that, not by email,
// because other tests move seeded customers between email and phone sign-in.
function testCustomer(): array
{
    return db_fetch(
        "SELECT users.id, users.name, users.email, users.phone FROM users"
        . " INNER JOIN paylater_profiles ON paylater_profiles.user_id = users.id"
        . " WHERE users.account_type = 'customer' AND paylater_profiles.status = 'approved' ORDER BY users.id LIMIT 1"
    );
}

function makeOrder(array $lines, string $method = 'paystack'): string
{
    $user = testCustomer();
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
        'email' => $user['email'] ?: 'stock-test@example.test',
        'phone' => $user['phone'],
        'address' => '12 Test Street, Lagos',
    ], $items, $total, $method, $reference);

    return $reference->value();
}

function shortage(callable $run): ?Exception
{
    try {
        $run();
    } catch (Exception $e) {
        return $e->getCode() == Order_stockShortageCode() ? $e : null;
    }
    return null;
}

function race(array $jobs): array
{
    $start = microtime(true) + 0.6;
    $procs = [];
    foreach ($jobs as $i => [$mode, $reference]) {
        $procs[$i] = proc_open(
            [PHP_BINARY, __FILE__, '--worker', $mode, $reference, sprintf('%.6f', $start)],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
            getcwd(),
            getenv()
        );
        $procs[$i] = [$procs[$i], $pipes];
    }
    $results = [];
    foreach ($procs as $i => [$proc, $pipes]) {
        $results[$i] = trim(stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]));
        proc_close($proc);
    }
    return $results;
}

echo "Stock and payment integrity\n";

// 1. The normal path is unchanged.
$a = makeProduct(5);
$ref = makeOrder([[$a, 2]]);
$order = Order_markPaid(new PaymentReference($ref));
expect('enough stock: order is paid', $order['status'] == 'paid');
expect('enough stock: stock is reduced by the quantity ordered', stockOf((int) $a['id']) == 3);

// 2. Repeating the completion changes nothing.
Order_markPaid(new PaymentReference($ref));
Order_markPaid(new PaymentReference($ref));
expect('repeated completion does not take stock again', stockOf((int) $a['id']) == 3);
expect('repeated completion leaves the order paid', statusOf($ref) == 'paid');

// 3. A shortage never produces a paid order and takes nothing, on any line.
$low = makeProduct(1);
$plenty = makeProduct(10);
$ref = makeOrder([[$plenty, 3], [$low, 2]]);
$error = shortage(fn () => Order_markPaid(new PaymentReference($ref)));
expect('shortage: marking paid is refused', $error !== null);
expect('shortage: the message names the product', $error !== null && strpos($error->getMessage(), $low['name']) !== false);
expect('shortage: order is not paid', statusOf($ref) != 'paid');
expect('shortage: no stock is taken from the line that had enough', stockOf((int) $plenty['id']) == 10);
expect('shortage: the short product is untouched', stockOf((int) $low['id']) == 1);

// 4. A payment that cleared at the gateway is held for review, not lost and not paid.
$ref = makeOrder([[$low, 2]]);
$error = shortage(fn () => Checkout_complete(new PaymentReference($ref)));
expect('payment received but stock short: customer is told clearly', $error !== null && stripos($error->getMessage(), 'stock') !== false);
expect('payment received but stock short: order is held for review', statusOf($ref) == 'payment_review');
expect('payment received but stock short: no stock taken', stockOf((int) $low['id']) == 1);
expect('held order has no settlement and no fulfilment', (int) db_fetch("SELECT COUNT(*) AS c FROM merchant_settlements WHERE order_id = (SELECT id FROM orders WHERE reference = ?)", [$ref])['c'] == 0);

// 5. Recoverable: once stock is back, the same callback completes it exactly once.
db_query("UPDATE products SET stock = 4 WHERE id = ?", [(int) $low['id']]);
Checkout_complete(new PaymentReference($ref));
expect('after restock the held order completes', statusOf($ref) == 'paid');
expect('after restock stock is taken once', stockOf((int) $low['id']) == 2);
Checkout_complete(new PaymentReference($ref));
expect('a repeated callback afterwards takes nothing more', stockOf((int) $low['id']) == 2);

// 6. Simultaneous callbacks for one order take stock once.
$b = makeProduct(10);
$ref = makeOrder([[$b, 3]]);
$results = race([['complete', $ref], ['complete', $ref], ['markPaid', $ref], ['complete', $ref]]);
expect('simultaneous callbacks: none errored', count(array_filter($results, fn ($r) => $r != 'OK')) == 0, implode(',', $results));
expect('simultaneous callbacks: stock taken exactly once', stockOf((int) $b['id']) == 7, 'stock ' . stockOf((int) $b['id']));
expect('simultaneous callbacks: order paid', statusOf($ref) == 'paid');

// 7. Two orders racing for the last unit: one wins, the other is held.
$last = makeProduct(1);
$one = makeOrder([[$last, 1]]);
$two = makeOrder([[$last, 1]]);
$results = race([['complete', $one], ['complete', $two]]);
$paid = (statusOf($one) == 'paid' ? 1 : 0) + (statusOf($two) == 'paid' ? 1 : 0);
expect('last unit: exactly one order is paid', $paid == 1, implode(',', $results) . ' / ' . statusOf($one) . ',' . statusOf($two));
expect('last unit: stock is never negative', stockOf((int) $last['id']) == 0);
expect('last unit: the loser is held for review, not failed or paid', in_array('payment_review', [statusOf($one), statusOf($two)], true));

// 8. Wallet payment: a shortage rolls the whole sale back, so nobody is charged for it.
$wallet = makeProduct(1);
$user = testCustomer();
db_query("UPDATE users SET wallet_balance = 50000 WHERE id = ?", [(int) $user['id']]);
$before = (float) Wallet_balance((int) $user['id']);
$reference = new PaymentReference(generate_reference('ORDER'));
$threw = false;
try {
    $opened = db_begin_transaction();
    try {
        $ref = makeOrder([[$wallet, 2]], 'wallet');
        Wallet_debit((int) $user['id'], new PositiveMoney(2000), new PaymentReference($ref));
        Order_markPaid(new PaymentReference($ref));
        if ($opened) {
            db_commit();
        }
    } catch (Exception $e) {
        if ($opened) {
            db_rollback();
        }
        throw $e;
    }
} catch (Exception $e) {
    $threw = $e->getCode() == Order_stockShortageCode();
}
expect('wallet sale with a shortage is refused', $threw);
expect('wallet sale with a shortage does not debit the wallet', (float) Wallet_balance((int) $user['id']) == $before);
expect('wallet sale with a shortage leaves stock alone', stockOf((int) $wallet['id']) == 1);

// 9. Pay later: the first instalment clears but the stock is gone. The plan is cancelled,
// the instalment goes back to the wallet, and the order is never paid.
$credit = makeProduct(1);
db_query("UPDATE products SET price = 10000 WHERE id = ?", [(int) $credit['id']]);
$credit = Product_findById((int) $credit['id']);
$ada = testCustomer();
db_query("UPDATE users SET wallet_balance = 100000 WHERE id = ?", [(int) $ada['id']]);
$before = (float) Wallet_balance((int) $ada['id']);
$ref = makeOrder([[$credit, 2]], 'bnpl');
$order = Order_findByReference(new PaymentReference($ref));
$plan = Bnpl_start((int) $order['id'], (int) $ada['id'], (float) $order['total'], Bnpl_defaultChoice());
$result = Bnpl_collectFirst($plan);
$plan = Bnpl_findPlan((int) $plan['id']);
expect('pay later with a shortage: the first payment is reported as failed', $result['status'] == 'failed', (string) $result['status']);
expect('pay later with a shortage: the plan is cancelled so no more instalments are collected', $plan['status'] == 'cancelled');
expect('pay later with a shortage: what was paid is back in the wallet', abs((float) Wallet_balance((int) $ada['id']) - $before) < 0.01);
expect('pay later with a shortage: the order is not paid', statusOf($ref) != 'paid');
expect('pay later with a shortage: no stock is taken', stockOf((int) $credit['id']) == 1);

echo $failures === 0 ? "\nAll stock integrity checks passed\n" : "\n{$failures} stock integrity check(s) failed\n";
exit($failures === 0 ? 0 : 1);
