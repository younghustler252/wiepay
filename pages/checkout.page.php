<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = CheckoutModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php
$icons = [
    'paystack' => 'fa-credit-card',
    'wallet' => 'fa-wallet',
    'bnpl' => 'fa-calendar-check',
    'instalments' => 'fa-calendar-check',
    'instalment' => 'fa-calendar-check',
];
$lineCount = count($summary['items']);
?>

<?php if (User_isLoggedIn() && Bnpl_eligible((float) $summary['total']) && !Checkout_methods($summary['total'])->has('bnpl')): ?>
    <p class="card mb-4 text-sm">
        <?php $standing = PayLater_standing(User_id()); ?>
        Pay later: <?php echo htmlspecialchars(PayLater_refusal($standing, (float) $summary['total'], 2)); ?>.
        <a class="font-bold text-primary" href="<?php echo url('/bnpl'); ?>">Details</a>
    </p>
<?php endif; ?>

<?php load_template('components/page_header', [
    'title' => 'Checkout',
    'subtitle' => $account === null ? '' : 'Signed in as ' . ($account['email'] ?: $account['phone']),
    'back_href' => url('/cart'),
    'back_label' => 'Back to cart',
], ''); ?>

<?php load_template('steps', ['steps' => ['Cart', 'Checkout', 'Done'], 'current' => 1], ''); ?>

<?php if ($account === null): ?>
    <div class="flash info flex items-start gap-3">
        <i class="fas fa-circle-info mt-0.5" aria-hidden="true"></i>
        <span>
            Checking out as a guest. No account needed &mdash; or
            <a class="font-bold underline" href="<?php echo url('/login?next=/checkout'); ?>">sign in</a>
            to pay from your wallet.
        </span>
    </div>
<?php endif; ?>

<details class="card-flush group mb-4 lg:hidden">
    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-4 [&::-webkit-details-marker]:hidden">
        <span class="flex items-center gap-2 text-sm font-bold text-primary">
            <i class="fas fa-bag-shopping" aria-hidden="true"></i>
            Order summary
            <span class="font-medium text-muted-foreground">(<?php echo $lineCount; ?> item<?php echo $lineCount === 1 ? '' : 's'; ?>)</span>
            <i class="fas fa-chevron-down text-xs transition-transform group-open:rotate-180" aria-hidden="true"></i>
        </span>
        <span class="price text-base"><?php echo format_money($summary['total']); ?></span>
    </summary>
    <div class="border-t p-4">
        <?php load_template('order_summary', ['summary' => $summary], ''); ?>
    </div>
</details>

<div class="flex flex-col items-start gap-6 lg:flex-row lg:gap-8">

    <form class="w-full min-w-0 flex-1 space-y-4" method="POST" action="<?php echo url('/checkout/place'); ?>">
        <?php csrf_field(); ?>

        <section class="card">
            <?php load_template('components/card_title', [
                'icon' => 'fa-truck-fast',
                'title' => 'Delivery details',
                'subtitle' => 'Where should we send your order?',
            ], ''); ?>

            <div class="field">
                <label class="label" for="name">Full name</label>
                <input class="input" id="name" type="text" name="name" required autocomplete="name"
                       value="<?php echo htmlspecialchars($account === null ? '' : $account['name']); ?>">
            </div>

            <div class="grid grid-cols-1 gap-x-4 sm:grid-cols-2">
                <div class="field">
                    <label class="label" for="email">Email <span class="font-normal text-muted-foreground">(optional)</span></label>
                    <input class="input" id="email" type="email" name="email" autocomplete="email"
                           value="<?php echo htmlspecialchars($account === null ? '' : (string) $account['email']); ?>">
                </div>
                <div class="field">
                    <label class="label" for="phone">Phone</label>
                    <input class="input" id="phone" type="tel" data-phone name="phone" required inputmode="tel" autocomplete="tel"
                           value="<?php echo htmlspecialchars($account === null ? '' : $account['phone']); ?>">
                </div>
            </div>

            <div class="field mb-0">
                <label class="label" for="address">Delivery address</label>
                <textarea data-address="<?php echo url('/address/search'); ?>" class="input" id="address" name="address" rows="3" required autocomplete="street-address"><?php echo htmlspecialchars($account === null ? '' : $account['address']); ?></textarea>
            </div>
        </section>

        <section class="card">
            <?php load_template('components/card_title', [
                'icon' => 'fa-credit-card',
                'title' => 'Payment method',
                'subtitle' => 'Choose how you would like to pay',
            ], ''); ?>

            <div class="space-y-3">
                <?php $first = true; ?>
                <?php foreach ($methods as $option): ?>
                    <?php load_template('option_card', [
                        'id' => 'pay-' . $option['key'],
                        'name' => 'payment_method',
                        'value' => $option['key'],
                        'label' => $option['label'],
                        'description' => $option['description'],
                        'icon' => $icons[$option['key']] ?? 'fa-money-check-dollar',
                        'checked' => $first,
                        'fields' => $option['fields'] ?? [],
                    ], ''); ?>
                    <?php $first = false; ?>
                <?php endforeach; ?>
            </div>

            <button class="btn btn-accent btn-block mt-6 min-h-12 text-base" type="submit">
                <i class="fas fa-lock" aria-hidden="true"></i> Pay <?php echo format_money($summary['total']); ?>
            </button>

            <p class="mt-3 mb-0 flex items-center justify-center gap-2 text-xs text-muted-foreground">
                <i class="fas fa-shield-halved text-secondary" aria-hidden="true"></i> Your payment details are handled securely
            </p>
        </section>
    </form>

    <aside class="hidden w-full lg:sticky lg:top-24 lg:block lg:w-96 lg:shrink-0" aria-label="Order summary">
        <div class="card">
            <?php load_template('components/card_title', ['icon' => 'fa-bag-shopping', 'title' => 'Order summary'], ''); ?>
            <?php load_template('order_summary', ['summary' => $summary], ''); ?>
            <a class="action-link -ml-3.5 mt-4" href="<?php echo url('/cart'); ?>">
                <i class="fas fa-pen text-xs" aria-hidden="true"></i> Edit cart
            </a>
        </div>
    </aside>
</div>

<?php
fe_stop();