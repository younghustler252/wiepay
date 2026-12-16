<?php
$productUrl = url('/product?slug=' . urlencode($product['slug']));
$inStock = (int) $product['stock'] > 0;
$cardAction = $card_action ?? 'cart';
$showCategory = $show_category ?? true;
$seller = $product['merchant_name'] ?: ($platform ?? '');
$rating = $rating ?? ['average' => 0, 'reviews' => 0];
$reviews = (int) $rating['reviews'];
$saving = Product_saving($product);
?>
<article class="product-card group relative min-w-0">
    <div class="product-media">
        <?php if ($image === null): ?>
            <span class="noimage">No image yet</span>
        <?php else: ?>
            <img class="thumb transition-transform duration-500 ease-out group-hover:scale-[1.04] motion-reduce:transition-none"
                 src="<?php echo url('/media/product-image?id=' . (int) $image['id']); ?>"
                 alt="" loading="lazy">
        <?php endif; ?>

        <?php if (!$inStock): ?>
            <span class="glass-chip absolute left-2.5 top-2.5 text-destructive">Out of stock</span>
        <?php elseif ($saving['on_sale']): ?>
            <span class="glass-chip absolute left-2.5 top-2.5">&minus;<?php echo (int) $saving['percent']; ?>%</span>
        <?php endif; ?>

        <?php if ($inStock && $cardAction === 'cart'): ?>
            <form class="js-add-to-cart absolute bottom-2.5 right-2.5 z-10" method="POST" action="<?php echo url('/cart/add'); ?>">
                <?php csrf_field(); ?>
                <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                <input type="hidden" name="quantity" value="1">
                <button class="card-cart-btn" type="submit" aria-label="Add <?php echo htmlspecialchars($product['name']); ?> to cart">
                    <i class="fas fa-plus text-sm" aria-hidden="true"></i>
                </button>
            </form>
        <?php endif; ?>
    </div>

    <div class="flex min-w-0 flex-1 flex-col px-0.5 pt-3">
        <?php if ($showCategory && !empty($product['category_name'])): ?>
            <p class="m-0 mb-0.5 truncate text-xs text-muted-foreground"><?php echo htmlspecialchars($product['category_name']); ?></p>
        <?php endif; ?>

        <h3 class="m-0 line-clamp-2 text-sm font-semibold leading-5 text-foreground">
            <a class="after:absolute after:inset-0 hover:text-primary hover:no-underline" href="<?php echo $productUrl; ?>">
                <?php echo htmlspecialchars($product['name']); ?>
            </a>
        </h3>

        <p class="m-0 mt-1 flex min-w-0 items-center gap-1.5 text-xs text-muted-foreground">
            <?php if (!empty($product['merchant_name'])): ?>
                <?php // z-10 lifts this link above the card's full-cover product link so the seller is its own tap target. ?>
                <a class="relative z-10 truncate hover:text-primary hover:underline"
                   href="<?php echo url('/products?merchant=' . urlencode($product['merchant_name'])); ?>"
                   aria-label="More from <?php echo htmlspecialchars($product['merchant_name']); ?>">Sold by <?php echo htmlspecialchars($product['merchant_name']); ?></a>
            <?php else: ?>
                <span class="truncate"><?php echo htmlspecialchars($seller); ?></span>
            <?php endif; ?>
            <?php if ($reviews > 0): ?>
                <span class="flex shrink-0 items-center gap-1">
                    <i class="fas fa-star text-[10px] text-warning" aria-hidden="true"></i>
                    <span class="font-semibold text-foreground"><?php echo number_format((float) $rating['average'], 1); ?></span>
                </span>
            <?php endif; ?>
        </p>

        <div class="mt-auto flex flex-wrap items-baseline gap-x-2 pt-2.5">
            <span class="price text-base sm:text-lg"><?php echo format_money((float) $product['price']); ?></span>
            <?php if ($saving['on_sale']): ?>
                <span class="was text-xs"><?php echo format_money($saving['old_price']); ?></span>
            <?php endif; ?>
        </div>

        <?php if ($cardAction === 'view'): ?>
            <a class="btn btn-ghost btn-sm btn-block relative z-10 mt-3" href="<?php echo $productUrl; ?>">View</a>
        <?php endif; ?>
    </div>
</article>
