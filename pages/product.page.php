<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = ShopModule_show();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php $appConfig = load_config('app'); ?>
<?php $platform = $appConfig['name'] ?? 'the platform'; ?>
<?php
$inStock = (int) $product['stock'] > 0;
$seller = $product['merchant_name'] ?: $platform;
$sellerHref = $product['merchant_name'] ? url('/products?merchant=' . urlencode($product['merchant_name'])) : '';
?>

<nav class="mb-4 text-sm text-muted-foreground" aria-label="Breadcrumb">
    <ol class="m-0 flex list-none items-center gap-2 overflow-x-auto no-scrollbar whitespace-nowrap p-0">
        <li><a class="hover:text-primary" href="<?php echo url('/products'); ?>">Shop</a></li>
        <?php if (!empty($product['category_slug'])): ?>
            <li aria-hidden="true"><i class="fas fa-chevron-right text-[10px]"></i></li>
            <li>
                <a class="hover:text-primary"
                   href="<?php echo url('/products?category=' . urlencode($product['category_slug'])); ?>">
                    <?php echo htmlspecialchars($product['category_name']); ?>
                </a>
            </li>
        <?php endif; ?>
        <li aria-hidden="true"><i class="fas fa-chevron-right text-[10px]"></i></li>
        <li class="truncate font-semibold text-foreground" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
    </ol>
</nav>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-2 lg:gap-10">

    <div class="min-w-0 lg:sticky lg:top-24 lg:self-start">
        <?php if (empty($images)): ?>
            <span class="noimage aspect-square h-auto rounded-2xl sm:h-auto">No image yet</span>
        <?php else: ?>
            <img id="mainImage" class="aspect-square w-full rounded-2xl bg-muted object-cover shadow-card"
                 src="<?php echo url('/media/product-image?id=' . (int) $images[0]['id']); ?>"
                 alt="<?php echo htmlspecialchars($product['name']); ?>">

            <?php if (count($images) > 1): ?>
                <div class="mt-3 flex gap-2 overflow-x-auto no-scrollbar pb-1">
                    <?php foreach ($images as $index => $image): ?>
                        <?php $imageUrl = url('/media/product-image?id=' . (int) $image['id']); ?>
                        <button type="button" data-thumb data-full="<?php echo $imageUrl; ?>"
                                class="size-16 shrink-0 cursor-pointer overflow-hidden rounded-xl border-2 bg-muted p-0 sm:size-20 <?php echo $index === 0 ? 'border-primary' : 'border-transparent'; ?>"
                                aria-label="Show image <?php echo $index + 1; ?>"
                                onclick="changeMainImage(this)">
                            <img class="size-full object-cover" src="<?php echo $imageUrl; ?>" alt="" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <div class="min-w-0">
        <h1 class="mb-3 text-3xl font-bold text-primary sm:text-4xl"><?php echo htmlspecialchars($product['name']); ?></h1>

        <div class="mb-3 flex flex-wrap items-center gap-x-3 gap-y-1">
            <a class="no-underline" href="#reviews">
                <?php load_template('stars', ['average' => $summary['average'], 'reviews' => $summary['reviews']], ''); ?>
            </a>
            <span class="text-sm text-muted-foreground">
                <i class="fas fa-store mr-1 text-xs" aria-hidden="true"></i>Sold by
                <?php if ($sellerHref !== ''): ?>
                    <a class="font-semibold text-foreground hover:text-primary" href="<?php echo $sellerHref; ?>"><?php echo htmlspecialchars($seller); ?></a>
                <?php else: ?>
                    <?php echo htmlspecialchars($seller); ?>
                <?php endif; ?>
            </span>
        </div>

        <div class="mb-4 flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <?php load_template('components/price_tag', ['product' => $product, 'size' => 'text-3xl'], ''); ?>
        </div>

        <?php
        // A signed-in customer sees what their own approval allows; everyone else gets the general note.
        $payLaterAccount = User_current();
        $payLater = $payLaterAccount !== null && !User_isSeller($payLaterAccount) ? BnplModule_centre($payLaterAccount) : null;
        ?>
        <p class="mb-5 flex items-start gap-2 rounded-2xl bg-primary-soft p-4 text-sm text-muted-foreground">
            <i class="fas fa-calendar-check mt-0.5 text-primary" aria-hidden="true"></i>
            <?php if ($payLater !== null && in_array($payLater['state'], ['approved', 'active'], true)): ?>
                <span>You can pay later for up to <strong class="text-foreground"><?php echo format_money((float) $payLater['available']); ?></strong> right now.
                    <a class="font-semibold" href="<?php echo url('/bnpl'); ?>">Your Pay later</a></span>
            <?php else: ?>
                <span>Pay later is for approved salary earners, on orders that fit their limit.
                    <a class="font-semibold" href="<?php echo url('/bnpl'); ?>">How it works</a></span>
            <?php endif; ?>
        </p>

        <div class="card mb-5">
            <?php if ($inStock): ?>
                <p class="mb-4 flex items-center gap-2 text-sm font-semibold text-success">
                    <i class="fas fa-circle-check" aria-hidden="true"></i>
                    <?php echo (int) $product['stock']; ?> in stock
                </p>

                <form id="buy-form" class="js-add-to-cart" method="POST" action="<?php echo url('/cart/add'); ?>">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">

                    <span class="label">Quantity</span>
                    <div class="flex items-center gap-3">
                        <?php load_template('qty_input', [
                            'id' => 'quantity',
                            'name' => 'quantity',
                            'value' => 1,
                            'min' => 1,
                            'max' => (int) $product['stock'],
                        ], ''); ?>
                        <button class="btn btn-accent flex-1" type="submit">
                            <i class="fas fa-cart-plus" aria-hidden="true"></i> Add to cart
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <p class="m-0 flex items-center gap-2">
                    <span class="pill failed">Out of stock</span>
                    <span class="text-sm text-muted-foreground">Check back soon.</span>
                </p>
            <?php endif; ?>
        </div>

        <?php if (!empty($product['description'])): ?>
            <h2 class="mb-2 text-base font-bold text-primary">About this product</h2>
            <p class="mb-6 whitespace-pre-line text-sm leading-relaxed text-foreground"><?php echo htmlspecialchars($product['description']); ?></p>
        <?php endif; ?>

        <h2 class="mb-2 text-base font-bold text-primary">Product details</h2>
        <dl class="card-flush m-0 divide-y text-sm">
            <div class="flex items-center justify-between gap-3 px-4 py-3">
                <dt class="text-muted-foreground">Category</dt>
                <dd class="m-0 font-semibold text-foreground">
                    <?php if (!empty($product['category_slug'])): ?>
                        <a class="text-primary hover:underline"
                           href="<?php echo url('/products?category=' . urlencode($product['category_slug'])); ?>">
                            <?php echo htmlspecialchars($product['category_name']); ?>
                        </a>
                    <?php else: ?>
                        <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorised'); ?>
                    <?php endif; ?>
                </dd>
            </div>
            <div class="flex items-center justify-between gap-3 px-4 py-3">
                <dt class="text-muted-foreground">Availability</dt>
                <dd class="m-0 font-semibold text-foreground"><?php echo $inStock ? (int) $product['stock'] . ' in stock' : 'Out of stock'; ?></dd>
            </div>
            <div class="flex items-center justify-between gap-3 px-4 py-3">
                <dt class="text-muted-foreground">Sold by</dt>
                <dd class="m-0 font-semibold text-foreground">
                    <?php if ($sellerHref !== ''): ?>
                        <a href="<?php echo $sellerHref; ?>"><?php echo htmlspecialchars($seller); ?> <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a>
                    <?php else: ?>
                        <?php echo htmlspecialchars($seller); ?>
                    <?php endif; ?>
                </dd>
            </div>
        </dl>
    </div>
</div>

<section class="mt-12" id="reviews">
    <?php load_template('components/section_header', ['title' => 'Customer reviews'], ''); ?>

    <?php if ((int) $summary['reviews'] > 0): ?>
        <div class="mb-5 flex items-center gap-3">
            <span class="text-3xl font-extrabold text-primary amount"><?php echo number_format((float) $summary['average'], 1); ?></span>
            <?php load_template('stars', ['average' => $summary['average'], 'reviews' => $summary['reviews']], ''); ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 lg:gap-8">

        <div class="space-y-3 lg:col-span-2">
            <?php if (empty($reviews)): ?>
                <?php load_template('components/empty_state', [
                    'icon' => 'fa-comment-dots',
                    'title' => 'No reviews yet',
                    'text' => 'Nobody has reviewed this product yet.',
                ], ''); ?>
            <?php else: ?>
                <?php foreach ($reviews as $review): ?>
                    <?php load_template('review_card', ['review' => $review], ''); ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <div>
            <?php if ($viewer < 1): ?>
                <div class="card">
                    <p class="mb-3 text-sm text-foreground">Bought this, or have an opinion on it?</p>
                    <a class="btn btn-block"
                       href="<?php echo url('/login?next=' . urlencode('/product?slug=' . $product['slug'])); ?>">
                        Sign in to review
                    </a>
                </div>
            <?php else: ?>
                <form class="card" method="POST" action="<?php echo url('/product/reviews'); ?>">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">

                    <h3 class="mb-4 text-lg font-bold text-primary">
                        <?php echo $mine === null ? 'Write a review' : 'Your review'; ?>
                    </h3>

                    <?php
                    $stars = $ratings;
                    krsort($stars);
                    $picked = $mine === null ? 0 : (int) $mine['rating'];
                    ?>

                    <div class="field">
                        <label class="label">Rating</label>

                        <div data-rating>
                            <div class="rating-picker" role="radiogroup" aria-label="Rating">
                                <?php foreach ($stars as $score => $label): ?>
                                    <input class="rating-input sr-only" type="radio"
                                           id="rating-<?php echo (int) $score; ?>"
                                           name="rating"
                                           value="<?php echo (int) $score; ?>"
                                           data-label="<?php echo htmlspecialchars($label); ?>"
                                           <?php echo (int) $score === $picked ? 'checked' : ''; ?>
                                           required>
                                    <label class="rating-star" for="rating-<?php echo (int) $score; ?>">
                                        <i class="fas fa-star" aria-hidden="true"></i>
                                        <span class="sr-only">
                                            <?php echo (int) $score; ?> &mdash; <?php echo htmlspecialchars($label); ?>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                            </div>

                            <p class="mt-1 mb-0 text-sm font-semibold text-primary"
                               data-rating-text aria-live="polite">
                                <?php echo $picked > 0 && isset($ratings[$picked])
                                    ? $picked . ($picked === 1 ? ' star' : ' stars') . ' · ' . htmlspecialchars($ratings[$picked])
                                    : 'Tap a star to rate'; ?>
                            </p>
                        </div>
                    </div>

                    <div class="field">
                        <label class="label" for="body">What did you think?</label>
                        <textarea class="input" id="body" name="body" rows="5" required><?php
                            echo $mine === null ? '' : htmlspecialchars($mine['body']);
                        ?></textarea>
                    </div>

                    <button class="btn btn-block" type="submit">
                        <?php echo $mine === null ? 'Post review' : 'Save changes'; ?>
                    </button>
                </form>

                <?php if ($mine !== null): ?>
                    <form class="mt-3" method="POST" action="<?php echo url('/product/reviews/delete'); ?>">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
                        <button class="btn btn-ghost btn-sm btn-block text-destructive" type="submit">Delete my review</button>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if (!empty($related['products'])): ?>
    <section class="mt-12" id="related">
        <?php load_template('components/section_header', [
            'title' => 'Related products',
            'subtitle' => !empty($product['category_name'])
                ? 'More in ' . $product['category_name']
                : 'Other products you may like',
            'link_label' => !empty($product['category_slug']) ? 'See all' : '',
            'link_href' => !empty($product['category_slug'])
                ? url('/products?category=' . urlencode($product['category_slug']))
                : '',
        ], ''); ?>

        <div class="grid grid-cols-2 gap-x-3 gap-y-7 sm:gap-x-5 lg:grid-cols-4">
            <?php foreach ($related['products'] as $item): ?>
                <?php load_template('product_card', [
                    'product' => $item,
                    'image' => $related['images'][(int) $item['id']] ?? null,
                    'rating' => $related['ratings'][(int) $item['id']] ?? ['average' => 0, 'reviews' => 0],
                    'platform' => $platform,
                    'card_action' => 'view',
                ], ''); ?>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if (count($images) > 1): ?>
    <script>
        // Clicking a thumbnail swaps the big image, as in the theme.
        function changeMainImage(thumbnail) {
            document.getElementById('mainImage').src = thumbnail.dataset.full;
            document.querySelectorAll('[data-thumb]').forEach(function (button) {
                button.classList.remove('border-primary');
                button.classList.add('border-transparent');
            });
            thumbnail.classList.remove('border-transparent');
            thumbnail.classList.add('border-primary');
        }
    </script>
<?php endif; ?>

<?php if ($inStock): ?>
    <!-- On a phone the buy button scrolls away; this keeps the price and the action in reach. -->
    <div id="buy-bar" aria-hidden="true"
         class="pointer-events-none fixed inset-x-3 z-30 translate-y-6 opacity-0 transition duration-300 lg:hidden"
         style="bottom: calc(5.75rem + env(safe-area-inset-bottom, 0px));">
        <form class="js-add-to-cart flex items-center gap-3 rounded-2xl border bg-surface/90 p-2.5 pl-4 shadow-pop backdrop-blur-2xl"
              method="POST" action="<?php echo url('/cart/add'); ?>">
            <?php csrf_field(); ?>
            <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
            <input type="hidden" name="quantity" value="1">
            <div class="min-w-0 flex-1">
                <p class="m-0 truncate text-xs text-muted-foreground"><?php echo htmlspecialchars($product['name']); ?></p>
                <p class="price m-0 text-base"><?php echo format_money((float) $product['price']); ?></p>
            </div>
            <button class="btn btn-accent shrink-0" type="submit" tabindex="-1">
                <i class="fas fa-plus text-xs" aria-hidden="true"></i> Add to cart
            </button>
        </form>
    </div>
    <script>
        (function () {
            var bar = document.getElementById('buy-bar');
            var anchor = document.getElementById('buy-form');
            if (!bar || !anchor) { return; }
            var button = bar.querySelector('button');
            function update() {
                var gone = anchor.getBoundingClientRect().bottom < 0;
                bar.classList.toggle('opacity-0', !gone);
                bar.classList.toggle('translate-y-6', !gone);
                bar.classList.toggle('pointer-events-none', !gone);
                bar.setAttribute('aria-hidden', gone ? 'false' : 'true');
                button.tabIndex = gone ? 0 : -1;
            }
            window.addEventListener('scroll', update, { passive: true });
            update();
        })();
    </script>
<?php endif; ?>

<!-- review -->
<script>
    document.addEventListener('change', function (event) {
        var input = event.target.closest('.rating-input');
        if (!input) { return; }
        var score = input.value;
        input.closest('[data-rating]').querySelector('[data-rating-text]').textContent =
            score + (score === '1' ? ' star' : ' stars') + ' · ' + input.dataset.label;
    });
</script>

<?php
fe_stop();