<?php
$productUrl = url('/product?slug=' . urlencode($product['slug']));
$inStock = (int) $product['stock'] > 0;
$cardAction = $card_action ?? 'cart';
$showCategory = $show_category ?? true;
$seller = $product['merchant_name'] ?: ($platform ?? '');
$sold = (int) ($product['units_sold'] ?? 0);
$rating = $rating ?? ['average' => 0, 'reviews' => 0];
$reviews = (int) $rating['reviews'];

$instalment = null;
if (function_exists('Bnpl_previews')) {
    try {
        $previews = Bnpl_previews((float) $product['price']);
        if (!empty($previews)) {
            $choice = function_exists('Bnpl_defaultChoice') ? (int) Bnpl_defaultChoice() : 0;
            $preview = $previews[$choice] ?? reset($previews);
            $instalment = [
                'count' => (int) $preview['count'],
                'amount' => (float) ((int) $preview['count'] > 1 ? $preview['later'] : $preview['first']),
            ];
        }
    } catch (Exception $e) {
        $instalment = null;
    }
}
?>
<article class="product-card group relative min-w-0">
    <div class="relative overflow-hidden bg-muted">
        <?php if ($image === null): ?>
            <span class="noimage">No image yet</span>
        <?php else: ?>
            <img class="thumb transition-transform duration-500 group-hover:scale-105 motion-reduce:transition-none"
                 src="<?php echo url('/media/product-image?id=' . (int) $image['id']); ?>"
                 alt="" loading="lazy">
        <?php endif; ?>

        <?php if (!$inStock): ?>
            <span class="pill failed absolute left-2 top-2">Out of stock</span>
        <?php endif; ?>

        <?php if ($inStock && $cardAction === 'cart'): ?>
            <form class="js-add-to-cart absolute bottom-2 right-2 z-10" method="POST" action="<?php echo url('/cart/add'); ?>">
                <?php csrf_field(); ?>
                <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                <input type="hidden" name="quantity" value="1">
                <button class="card-cart-btn" type="submit" aria-label="Add <?php echo htmlspecialchars($product['name']); ?> to cart">
                    <i class="fas fa-cart-plus" aria-hidden="true"></i>
                </button>
            </form>
        <?php endif; ?>
    </div>

    <div class="flex min-w-0 flex-1 flex-col p-3 sm:p-4">
        <?php if ($showCategory): ?>
            <p class="m-0 mb-1 truncate text-[10px] uppercase text-muted-foreground">
                <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorised'); ?>
            </p>
        <?php endif; ?>

        <h3 class="m-0 line-clamp-2 min-h-10 text-sm font-semibold leading-5 text-foreground">
            <a class="after:absolute after:inset-0 hover:text-primary" href="<?php echo $productUrl; ?>">
                <?php echo htmlspecialchars($product['name']); ?>
            </a>
        </h3>

        <p class="m-0 mt-1 truncate text-[10px] text-muted-foreground">
            Sold by <span class="text-foreground"><?php echo htmlspecialchars($seller); ?></span>
        </p>

        <div class="my-2 flex items-center gap-1 text-[11px]">
            <?php if ($reviews > 0): ?>
                <i class="fas fa-star shrink-0 text-[11px] text-warning" aria-hidden="true"></i>
                <span class="font-semibold text-foreground"><?php echo number_format((float) $rating['average'], 1); ?></span>
                <span class="truncate text-muted-foreground">(<?php echo number_format($reviews); ?>)</span>
            <?php else: ?>
                <span class="text-muted-foreground">No reviews yet</span>
            <?php endif; ?>
            <?php if ($sold > 0): ?>
                <span class="ml-auto shrink-0 text-muted-foreground"><?php echo $sold; ?> sold</span>
            <?php endif; ?>
        </div>

        <div class="flex flex-wrap items-baseline gap-x-2">
            <?php load_template('components/price_tag', ['product' => $product], ''); ?>
        </div>

        <?php if ($instalment !== null): ?>
            <div class="mt-3 border-t pt-2">
                <p class="m-0 text-[11px] font-semibold text-success amount">
                    <?php echo format_money($instalment['amount']); ?> &times; <?php echo $instalment['count']; ?>
                </p>
                <p class="m-0 mt-0.5 text-[10px] text-muted-foreground">
                    with <?php echo htmlspecialchars($platform ?? 'us'); ?> instalments
                </p>
            </div>
        <?php endif; ?>

        <?php if ($cardAction === 'view'): ?>
            <a class="btn btn-ghost btn-sm btn-block relative z-10 mt-3" href="<?php echo $productUrl; ?>">View</a>
        <?php endif; ?>
    </div>
</article>