<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = CartModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php
$lineCount = count($summary['items']);

$rows = [['label' => 'Subtotal', 'value' => format_money($summary['subtotal'])]];
foreach ($summary['adjustments'] as $adjustment) {
    $rows[] = ['label' => $adjustment['label'], 'value' => format_money($adjustment['amount'])];
}
?>

<?php if (empty($summary['items'])): ?>
    <?php load_template('components/page_header', ['title' => 'Shopping cart'], ''); ?>
    <?php load_template('components/empty_state', [
        'icon' => 'fa-cart-shopping',
        'title' => 'Your cart is empty',
        'text' => 'Browse the shop and add something you like.',
        'action_label' => 'Start shopping',
        'action_href' => url('/products'),
    ], ''); ?>
<?php else: ?>
    <?php load_template('components/page_header', [
        'title' => 'Shopping cart',
        'subtitle' => $lineCount . ' item' . ($lineCount === 1 ? '' : 's'),
    ], ''); ?>

    <div class="flex flex-col items-start gap-6 lg:flex-row lg:gap-8">

        <div class="card-flush w-full min-w-0 flex-1">
            <ul class="m-0 list-none divide-y p-0">
                <?php foreach ($summary['items'] as $item): ?>
                    <?php $itemUrl = url('/product?slug=' . urlencode($item['slug'])); ?>
                    <?php $image = $images[(int) $item['product_id']] ?? null; ?>
                    <li class="flex gap-3 p-3 sm:gap-4 sm:p-4">
                        <a class="shrink-0" href="<?php echo $itemUrl; ?>" tabindex="-1" aria-hidden="true">
                            <?php if (!empty($image['id'])): ?>
                                <img class="size-20 rounded-xl bg-muted object-cover sm:size-24"
                                     src="<?php echo url('/media/product-image?id=' . (int) $image['id']); ?>"
                                     alt="" loading="lazy">
                            <?php else: ?>
                                <span class="flex size-20 items-center justify-center rounded-xl bg-muted text-muted-foreground sm:size-24">
                                    <i class="fas fa-box" aria-hidden="true"></i>
                                </span>
                            <?php endif; ?>
                        </a>

                        <div class="flex min-w-0 flex-1 flex-col gap-2">
                            <div class="flex items-start justify-between gap-3">
                                <a class="line-clamp-2 text-sm font-semibold leading-snug text-foreground hover:text-primary sm:text-base"
                                   href="<?php echo $itemUrl; ?>"><?php echo htmlspecialchars($item['name']); ?></a>
                                <span class="price shrink-0 text-sm sm:text-base"><?php echo format_money($item['subtotal']); ?></span>
                            </div>

                            <p class="m-0 text-xs text-muted-foreground amount"><?php echo format_money($item['price']); ?> each</p>

                            <div class="mt-auto flex items-center justify-between gap-2">
                                <?php load_template('cart_qty', [
                                    'action' => url('/cart/update'),
                                    'fields' => ['product_id' => (int) $item['product_id']],
                                    'quantity' => (int) $item['quantity'],
                                    'max' => $item['stock'] ?? null,
                                    'label' => $item['name'],
                                ], ''); ?>

                                <form method="POST" action="<?php echo url('/cart/remove'); ?>">
                                    <?php csrf_field(); ?>
                                    <input type="hidden" name="product_id" value="<?php echo (int) $item['product_id']; ?>">
                                    <button class="action-link text-destructive hover:text-destructive" type="submit"
                                            aria-label="Remove <?php echo htmlspecialchars($item['name']); ?>">
                                        <i class="fas fa-trash-can" aria-hidden="true"></i>
                                        <span class="hidden sm:inline">Remove</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <aside class="w-full lg:sticky lg:top-24 lg:w-96 lg:shrink-0" aria-label="Order summary">
            <div class="card">
                <h2 class="mb-4 text-lg font-bold text-primary">Order summary</h2>

                <?php load_template('/components/summary_rows', [
                    'rows' => $rows,
                    'total_label' => 'Total',
                    'total_value' => format_money($summary['total']),
                ], ''); ?>

                <a class="btn btn-accent btn-block mt-5" href="<?php echo url('/checkout'); ?>">Proceed to checkout</a>

                <p class="mt-3 mb-0 flex items-center justify-center gap-2 text-xs text-muted-foreground">
                    <i class="fas fa-lock text-secondary" aria-hidden="true"></i> Secure checkout
                </p>

                <form method="POST" action="<?php echo url('/cart/clear'); ?>" class="mt-4">
                    <?php csrf_field(); ?>
                    <button class="btn btn-ghost btn-block" type="submit">Empty cart</button>
                </form>
            </div>
        </aside>
    </div>
<?php endif; ?>

<?php
fe_stop();