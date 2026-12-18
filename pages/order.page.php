<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = CheckoutModule_show();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php
$statusLook = [
    'paid' => ['icon' => 'fa-circle-check', 'tile' => 'bg-success-soft text-success', 'title' => 'Payment received'],
    'pending' => ['icon' => 'fa-clock', 'tile' => 'bg-warning-soft text-warning-foreground', 'title' => 'Waiting for payment'],
    'payment_review' => ['icon' => 'fa-clock', 'tile' => 'bg-warning-soft text-warning-foreground', 'title' => 'Payment received, order on hold'],
    'failed' => ['icon' => 'fa-circle-xmark', 'tile' => 'bg-destructive/10 text-destructive', 'title' => 'Payment failed'],
    'cancelled' => ['icon' => 'fa-circle-xmark', 'tile' => 'bg-destructive/10 text-destructive', 'title' => 'Order cancelled'],
];
$look = $statusLook[$order['status']] ?? ['icon' => 'fa-receipt', 'tile' => 'bg-primary-soft text-primary', 'title' => 'Order details'];
$signedIn = User_id() > 0;
?>

<?php load_template('page_header', [
    'title' => 'Order details',
    'subtitle' => $order['reference'],
    'back_href' => $signedIn ? url('/orders') : url('/products'),
    'back_label' => $signedIn ? 'Back to orders' : 'Back to shop',
], ''); ?>

<section class="card mb-6 flex items-start gap-4">
    <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl text-2xl <?php echo $look['tile']; ?>">
        <i class="fas <?php echo $look['icon']; ?>" aria-hidden="true"></i>
    </span>
    <div class="min-w-0 flex-1">
        <h2 class="m-0 text-lg font-bold text-primary sm:text-xl"><?php echo htmlspecialchars($look['title']); ?></h2>

        <div class="mt-2 flex flex-wrap items-center gap-2">
            <span class="pill <?php echo htmlspecialchars($order['status']); ?>"><?php echo htmlspecialchars($order['payment_label']); ?></span>
            <span class="pill <?php echo htmlspecialchars($order['fulfillment_status']); ?>">
                <?php echo htmlspecialchars($order['customer_label'] ?? $order['fulfillment_label']); ?>
            </span>
        </div>

        <p class="mt-3 mb-0 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-muted-foreground">
            <span><i class="fas fa-calendar mr-1.5 text-xs" aria-hidden="true"></i>Placed <?php echo htmlspecialchars($order['created_at']); ?></span>
            <span><i class="fas fa-credit-card mr-1.5 text-xs" aria-hidden="true"></i>Paid with <?php echo htmlspecialchars($order['payment_method']); ?></span>
        </p>

        <?php if ($order['status'] == 'pending'): ?>
            <p class="mt-3 mb-0 text-sm text-foreground">
                This order is waiting on payment. If you closed the payment page you can start again from your
                <a class="font-bold text-primary underline" href="<?php echo url('/cart'); ?>">cart</a>.
            </p>
        <?php endif; ?>

        <?php if ($order['status'] == 'payment_review'): ?>
            <p class="mt-3 mb-0 text-sm text-foreground">
                Your payment was received, but this order is not confirmed and nothing will be shipped yet. Either an
                item sold out before we could reserve it or the order was cancelled while you were paying. Contact
                <a class="font-bold text-primary underline" href="<?php echo url('/support'); ?>">support</a>
                with reference <?php echo htmlspecialchars($order['reference']); ?> to be refunded or, if it was a
                sell-out, to have it completed when stock returns.
            </p>
        <?php endif; ?>
    </div>
</section>

<div class="flex flex-col items-start gap-6 lg:flex-row lg:gap-8">

    <section class="card w-full min-w-0 flex-1">
        <?php load_template('components/card_title', [
            'icon' => 'fa-bag-shopping',
            'title' => 'Items',
            'subtitle' => count($items) . ' item' . (count($items) === 1 ? '' : 's'),
        ], ''); ?>

        <?php load_template('order_summary', [
            'summary' => ['items' => $items, 'total' => (float) $order['total']],
        ], ''); ?>
    </section>

    <div class="w-full space-y-4 lg:w-96 lg:shrink-0">
        <section class="card">
            <?php load_template('components/card_title', ['icon' => 'fa-truck-fast', 'title' => 'Delivering to'], ''); ?>

            <dl class="m-0 space-y-3 text-sm">
                <div class="flex items-start gap-3">
                    <dt class="mt-0.5 w-4 shrink-0 text-center text-muted-foreground"><i class="fas fa-user" aria-hidden="true"></i><span class="sr-only">Name</span></dt>
                    <dd class="m-0 min-w-0 font-semibold text-foreground"><?php echo htmlspecialchars($order['name']); ?></dd>
                </div>
                <div class="flex items-start gap-3">
                    <dt class="mt-0.5 w-4 shrink-0 text-center text-muted-foreground"><i class="fas fa-location-dot" aria-hidden="true"></i><span class="sr-only">Address</span></dt>
                    <dd class="m-0 min-w-0 whitespace-pre-line text-foreground"><?php echo htmlspecialchars($order['address']); ?></dd>
                </div>
                <?php if (!empty($order['phone'])): ?>
                    <div class="flex items-start gap-3">
                        <dt class="mt-0.5 w-4 shrink-0 text-center text-muted-foreground"><i class="fas fa-phone" aria-hidden="true"></i><span class="sr-only">Phone</span></dt>
                        <dd class="m-0 min-w-0 text-foreground"><?php echo htmlspecialchars($order['phone']); ?></dd>
                    </div>
                <?php endif; ?>
                <?php if (!empty($order['email'])): ?>
                <div class="flex items-start gap-3">
                    <dt class="mt-0.5 w-4 shrink-0 text-center text-muted-foreground"><i class="fas fa-envelope" aria-hidden="true"></i><span class="sr-only">Email</span></dt>
                    <dd class="m-0 min-w-0 break-words text-foreground"><?php echo htmlspecialchars($order['email']); ?></dd>
                </div>
                <?php endif; ?>
            </dl>
        </section>

        <?php foreach ($panels as $panel): ?>
            <section class="card">
                <?php load_template('components/card_title', ['title' => $panel['title']], ''); ?>
                <?php load_template($panel['template'], $panel['data'], ''); ?>
            </section>
        <?php endforeach; ?>
    </div>
</div>

<p class="mt-8 mb-0">
    <a class="btn btn-block sm:w-auto" href="<?php echo url('/products'); ?>">
        <i class="fas fa-bag-shopping" aria-hidden="true"></i> Continue shopping
    </a>
</p>

<?php
fe_stop();