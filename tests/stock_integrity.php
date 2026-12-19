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
        $held = in_array($e->getCode(), [Order_stockShortageCode(), Order_cancelledCode()], true);
        echo ($held ? 'HELD' : 'ERROR ' . $e->getMessage()) . "\n";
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

function makeOrder(array $lines, string $method = 'paystack', bool $guest = false): string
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
        'user_id' => $guest ? null : (int) $user['id'],
        'name' => $user['name'],
        'email' => $user['email'] ?: 'stock-test@example.test',
        'phone' => $user['phone'],
        'address' => '12 Test Street, Lagos',
    ], $items, $total, $method, $reference);

    return $reference->value();
}

function cannotFulfil(string $reference): bool
{
    $order = Order_findByReference(new PaymentReference($reference));
    $admin = db_fetch("SELECT id FROM users ORDER BY id LIMIT 1");
    foreach (['processing', 'out_for_delivery', 'delivered'] as $step) {
        try {
            Order_updateFulfillment((int) $order['id'], $step, (int) $admin['id']);
            return false;
        } catch (Exception $e) {
        }
    }

    return true;
}

function shortage(callable $run, int $code = 0): ?Exception
{
    try {
        $run();
    } catch (Exception $e) {
        return $e->getCode() == ($code ?: Order_stockShortageCode()) ? $e : null;
    }
    return null;
}

function cancelOrder(string $reference): void
{
    db_query("UPDATE orders SET fulfillment_status = ? WHERE reference = ?", ['cancelled', $reference]);
}

function Checkout_complete_quiet(string $reference): void
{
    try {
        Checkout_complete(new PaymentReference($reference));
    } catch (Exception $e) {
    }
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
expect('payment received but stock short: staff cannot move it into fulfilment', cannotFulfil($ref));
expect('payment received but stock short: customers see it as on hold, not preparing', Order_annotateForDisplay(Order_findByReference(new PaymentReference($ref)))['customer_label'] == 'On hold');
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
$ordersBefore = (int) db_fetch("SELECT COUNT(*) AS c FROM orders")['c'];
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
expect('wallet sale with a shortage leaves no order behind', (int) db_fetch("SELECT COUNT(*) AS c FROM orders")['c'] == $ordersBefore);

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


// 10. A sold out product (zero stock) is refused the same way.
$none = makeProduct(0);
$ref = makeOrder([[$none, 1]]);
expect('sold out product: refused, never paid, stock stays zero', shortage(fn () => Order_markPaid(new PaymentReference($ref))) !== null && statusOf($ref) != 'paid' && stockOf((int) $none['id']) == 0);

// 11. Cancelled orders are never claimable, however late the payment arrives.
$c1 = makeProduct(5);
$ref = makeOrder([[$c1, 2]]);
cancelOrder($ref);
expect('cancelled order: marking paid is refused', shortage(fn () => Order_markPaid(new PaymentReference($ref)), Order_cancelledCode()) !== null);
expect('cancelled order: it is not paid and no stock is taken', statusOf($ref) != 'paid' && stockOf((int) $c1['id']) == 5);
expect('cancelled order: staff cannot move it into fulfilment', cannotFulfil($ref));
$error = shortage(fn () => Checkout_complete(new PaymentReference($ref)), Order_cancelledCode());
expect('cancelled order: a late card callback tells the customer it was cancelled and the payment is held', $error !== null && stripos($error->getMessage(), 'cancelled') !== false && statusOf($ref) == 'payment_review');
Checkout_complete_quiet($ref);
expect('cancelled order: repeated callbacks never complete it', statusOf($ref) == 'payment_review' && stockOf((int) $c1['id']) == 5);
expect('cancelled order: no settlement or paid event exists for it', (int) db_fetch("SELECT COUNT(*) AS c FROM merchant_settlements WHERE order_id = (SELECT id FROM orders WHERE reference = ?)", [$ref])['c'] == 0);
$ref2 = makeOrder([[$c1, 1]]);
db_query("UPDATE orders SET status = 'cancelled' WHERE reference = ?", [$ref2]);
Checkout_complete_quiet($ref2);
expect('an order whose payment status is cancelled stays cancelled', statusOf($ref2) == 'cancelled' && stockOf((int) $c1['id']) == 5);
$ref3 = makeOrder([[$c1, 1]]);
Order_markPaid(new PaymentReference($ref3));
cancelOrder($ref3);
Order_markPaid(new PaymentReference($ref3));
expect('a paid order cancelled afterwards is not charged stock again', statusOf($ref3) == 'paid' && stockOf((int) $c1['id']) == 4);

// 12. Only card orders are completed by a gateway callback.
$d1 = makeProduct(5);
$ref = makeOrder([[$d1, 1]], 'bnpl');
db_query("UPDATE orders SET status = 'failed' WHERE reference = ?", [$ref]);
Checkout_complete_quiet($ref);
expect('a dropped Pay later order cannot be paid through the card callback', statusOf($ref) == 'failed' && stockOf((int) $d1['id']) == 5);

// 13. Keeping the card can never stop a paid order being confirmed.
if (db_connect()->getAttribute(PDO::ATTR_DRIVER_NAME) == 'sqlite') {
    $e1 = makeProduct(3);
    $ref = makeOrder([[$e1, 1]]);
    db_query("CREATE TRIGGER stock_test_refuse_card BEFORE INSERT ON payment_authorizations BEGIN SELECT RAISE(ABORT, 'simulated duplicate card'); END");
    $before = (int) db_fetch("SELECT COUNT(*) AS c FROM payment_authorizations")['c'];
    $row = null;
    try {
        $row = Checkout_complete(new PaymentReference($ref));
    } catch (Exception $e) {
        $row = null;
    }
    db_query("DROP TRIGGER stock_test_refuse_card");
    expect('a card that cannot be saved does not stop the order being confirmed', $row !== null && statusOf($ref) == 'paid' && stockOf((int) $e1['id']) == 2);
}

// 14. A card order with no stock: guests and repeated or simultaneous callbacks.
$g = makeProduct(0);
$ref = makeOrder([[$g, 1]], 'paystack', true);
$error = shortage(fn () => Checkout_complete(new PaymentReference($ref)));
expect('guest card order with no stock is held and its reference is given for the refund', $error !== null && strpos($error->getMessage(), $ref) !== false && statusOf($ref) == 'payment_review');
$h = makeProduct(0);
$ref = makeOrder([[$h, 1]]);
$results = race([['complete', $ref], ['complete', $ref], ['complete', $ref]]);
expect('simultaneous callbacks on a held order all end cleanly', count(array_filter($results, fn ($r) => $r != 'HELD')) == 0, implode(',', $results));
expect('and it stays on payment review with nothing taken', statusOf($ref) == 'payment_review' && stockOf((int) $h['id']) == 0);
db_query("UPDATE products SET stock = 1 WHERE id = ?", [(int) $h['id']]);
$results = race([['complete', $ref], ['complete', $ref], ['complete', $ref]]);
expect('stock returns: simultaneous callbacks complete it once', statusOf($ref) == 'paid' && stockOf((int) $h['id']) == 0, implode(',', $results));

// 15. Pay later, success: the first instalment releases the order and activates the plan.
$ok = makeProduct(3);
db_query("UPDATE products SET price = 10000 WHERE id = ?", [(int) $ok['id']]);
$ok = Product_findById((int) $ok['id']);
$ada = testCustomer();
db_query("UPDATE users SET wallet_balance = 100000 WHERE id = ?", [(int) $ada['id']]);
$ref = makeOrder([[$ok, 1]], 'bnpl');
$order = Order_findByReference(new PaymentReference($ref));
$plan = Bnpl_start((int) $order['id'], (int) $ada['id'], (float) $order['total'], Bnpl_defaultChoice());
$result = Bnpl_collectFirst($plan);
$plan = Bnpl_findPlan((int) $plan['id']);
expect('pay later with stock: the order is paid and stock taken once', $result['status'] == 'paid' && statusOf($ref) == 'paid' && stockOf((int) $ok['id']) == 2);
expect('pay later with stock: the plan is active', $plan['status'] == 'active');

// 16. Pay later, repeat after a shortage: still one refund, never active.
$sold = makeProduct(1);
db_query("UPDATE products SET price = 10000 WHERE id = ?", [(int) $sold['id']]);
$sold = Product_findById((int) $sold['id']);
$ref = makeOrder([[$sold, 2]], 'bnpl');
$order = Order_findByReference(new PaymentReference($ref));
$before = (float) Wallet_balance((int) $ada['id']);
$plan = Bnpl_start((int) $order['id'], (int) $ada['id'], (float) $order['total'], Bnpl_defaultChoice());
Bnpl_collectFirst($plan);
$first = db_fetch("SELECT * FROM bnpl_installments WHERE plan_id = ? AND position = 1", [(int) $plan['id']]);
$afterRefund = (float) Wallet_balance((int) $ada['id']);
expect('pay later shortage: the instalment no longer reads as paid', $first['status'] == 'refunded', (string) $first['status']);
expect('pay later shortage: the order cannot be fulfilled', cannotFulfil($ref));
expect('pay later shortage: the plan is cancelled and nothing is left to collect', Bnpl_findPlan((int) $plan['id'])['status'] == 'cancelled' && (int) db_fetch("SELECT COUNT(*) AS c FROM bnpl_installments JOIN bnpl_plans ON bnpl_plans.id = bnpl_installments.plan_id WHERE bnpl_plans.order_id = ? AND bnpl_plans.status = 'active'", [(int) $order['id']])['c'] == 0);
// A repeated callback for the same payment must not refund it again.
Bnpl_settle(Bnpl_findInstallment((int) $first['id']), 'paystack', Bnpl_attemptReference($first['reference'], (int) $first['attempts']));
Bnpl_settle(Bnpl_findInstallment((int) $first['id']), 'paystack', Bnpl_attemptReference($first['reference'], (int) $first['attempts']));
expect('pay later shortage: repeated callbacks refund exactly once', abs((float) Wallet_balance((int) $ada['id']) - $afterRefund) < 0.01 && abs($afterRefund - $before) < 0.01, "before {$before}, after {$afterRefund}, now " . Wallet_balance((int) $ada['id']));
expect('pay later shortage: the refund exists once in the wallet ledger', (int) db_fetch("SELECT COUNT(*) AS c FROM wallet_transactions WHERE type = 'refund' AND reference LIKE ?", ['REFUND-' . Bnpl_attemptReference($first['reference'], (int) $first['attempts']) . '%'])['c'] == 1);

// 17. Pay later on an order cancelled while the customer was paying: refunded, plan dropped.
$cp = makeProduct(5);
db_query("UPDATE products SET price = 10000 WHERE id = ?", [(int) $cp['id']]);
$cp = Product_findById((int) $cp['id']);
$ref = makeOrder([[$cp, 1]], 'bnpl');
cancelOrder($ref);
$order = Order_findByReference(new PaymentReference($ref));
$before = (float) Wallet_balance((int) $ada['id']);
$plan = Bnpl_start((int) $order['id'], (int) $ada['id'], (float) $order['total'], Bnpl_defaultChoice());
$result = Bnpl_collectFirst($plan);
expect('pay later on a cancelled order: refused, refunded, never paid', $result['status'] == 'failed' && statusOf($ref) != 'paid' && abs((float) Wallet_balance((int) $ada['id']) - $before) < 0.01 && stockOf((int) $cp['id']) == 5);


// 18. A first-instalment callback that stops part way is finished by the next delivery.
if (db_connect()->getAttribute(PDO::ATTR_DRIVER_NAME) == 'sqlite') {
    $stuck = makeProduct(1);
    db_query("UPDATE products SET price = 10000 WHERE id = ?", [(int) $stuck['id']]);
    $stuck = Product_findById((int) $stuck['id']);
    $ref = makeOrder([[$stuck, 2]], 'bnpl');
    $order = Order_findByReference(new PaymentReference($ref));
    $before = (float) Wallet_balance((int) $ada['id']);
    $plan = Bnpl_start((int) $order['id'], (int) $ada['id'], (float) $order['total'], Bnpl_defaultChoice());
    $first = db_fetch("SELECT * FROM bnpl_installments WHERE plan_id = ? AND position = 1", [(int) $plan['id']]);
    db_query("UPDATE bnpl_installments SET attempts = 1 WHERE id = ?", [(int) $first['id']]);
    $attempt = Bnpl_attemptReference($first['reference'], 1);
    // Fail the very last step of the refund transaction.
    db_query("CREATE TRIGGER stock_test_fail_refund BEFORE UPDATE ON orders WHEN NEW.status = 'failed' BEGIN SELECT RAISE(ABORT, 'forced failure'); END");
    $broke = false;
    try {
        Bnpl_confirmPaystackPayment(new PaymentReference($attempt));
    } catch (Exception $e) {
        $broke = true;
    }
    db_query("DROP TRIGGER stock_test_fail_refund");
    $afterBreak = db_fetch("SELECT status FROM bnpl_installments WHERE id = ?", [(int) $first['id']])['status'];
    expect('a failure inside the refund undoes all of it (no refund, plan not cancelled)', $broke && Bnpl_findPlan((int) $plan['id'])['status'] == 'pending' && abs((float) Wallet_balance((int) $ada['id']) - $before) < 0.01 && (int) db_fetch("SELECT COUNT(*) AS c FROM wallet_transactions WHERE reference = ?", ['REFUND-' . $attempt])['c'] == 0, $afterBreak);
    $again = Bnpl_confirmPaystackPayment(new PaymentReference($attempt));
    expect('the next delivery of the same callback finishes it: failed, plan cancelled, instalment refunded', $again['status'] == 'failed' && Bnpl_findPlan((int) $plan['id'])['status'] == 'cancelled' && db_fetch("SELECT status FROM bnpl_installments WHERE id = ?", [(int) $first['id']])['status'] == 'refunded');
    Bnpl_confirmPaystackPayment(new PaymentReference($attempt));
    expect('and a further delivery changes nothing: exactly one refund, order never paid, stock untouched', (int) db_fetch("SELECT COUNT(*) AS c FROM wallet_transactions WHERE reference = ?", ['REFUND-' . $attempt])['c'] == 1 && abs((float) Wallet_balance((int) $ada['id']) - ($before + (float) $first['amount'])) < 0.01 && statusOf($ref) != 'paid' && stockOf((int) $stuck['id']) == 1);
}

echo $failures === 0 ? "\nAll stock integrity checks passed\n" : "\n{$failures} stock integrity check(s) failed\n";
exit($failures === 0 ? 0 : 1);
