<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = HomeModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php $appConfig = load_config('app'); ?>
<?php $platform = $appConfig['name'] ?? 'the store'; ?>
<?php
$sellers = [];
foreach ($result['products'] as $product) {
    $sellers[$product['merchant_name'] ?: $platform] = $product['merchant_name'] ? 'Marketplace seller' : 'Platform store';
}
?>

<section class="mb-5 flex items-center justify-between gap-3 sm:mb-6">
    <div class="min-w-0">
        <p class="mb-1 text-xs font-semibold text-secondary">Independent sellers. Together on <?php echo htmlspecialchars($platform); ?>.</p>
        <h1 class="m-0 text-4xl font-bold text-primary sm:text-6xl"><?php echo htmlspecialchars($platform); ?> Marketplace</h1>
        <p class="mt-3 mb-0 text-sm text-muted-foreground sm:text-base">Your next discovery. Your choice of payments.</p>
    </div>
    <a class="flex size-11 shrink-0 items-center justify-center rounded-full border bg-surface text-primary transition-colors hover:bg-accent hover:no-underline"
       href="<?php echo url('/products'); ?>" aria-label="Browse marketplace">
        <i class="fas fa-arrow-right" aria-hidden="true"></i>
    </a>
</section>

<?php if (!empty($slides)): ?>
    <section id="hero" class="mb-6 sm:mb-8" aria-roledescription="carousel" aria-label="Promotional banners">
        <div class="relative overflow-hidden rounded-2xl bg-card ring-1 ring-border">
            <div class="flex transition-transform duration-700 ease-in-out" data-slide-track>
                <?php foreach ($slides as $index => $slide): ?>
                    <?php $slideLabel = trim($slide['title'] . ($slide['subtitle'] !== '' ? ': ' . $slide['subtitle'] : '')); ?>
                    <div class="hero-slide w-full shrink-0" <?php echo $index > 0 ? 'inert' : ''; ?>>
                        <?php if ($slide['link_url'] !== ''): ?>
                            <a class="block" href="<?php echo htmlspecialchars($slide['link_url']); ?>">
                        <?php endif; ?>
                        <img class="aspect-[16/7] w-full object-cover"
                             src="<?php echo url('/media/banner-slide?id=' . (int) $slide['id']); ?>"
                             alt="<?php echo htmlspecialchars($slideLabel); ?>"
                             <?php echo $index > 0 ? 'loading="lazy"' : ''; ?>>
                        <?php if ($slide['link_url'] !== ''): ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (count($slides) > 1): ?>
                <button type="button" data-slide-prev aria-label="Previous banner"
                        class="absolute bottom-2 left-2 z-10 inline-flex size-11 cursor-pointer items-center justify-center rounded-full border-0 bg-card/90 text-foreground backdrop-blur transition-colors hover:bg-card sm:bottom-auto sm:left-4 sm:top-1/2 sm:-translate-y-1/2">
                    <i class="fas fa-chevron-left" aria-hidden="true"></i>
                </button>
                <button type="button" data-slide-next aria-label="Next banner"
                        class="absolute bottom-2 right-2 z-10 inline-flex size-11 cursor-pointer items-center justify-center rounded-full border-0 bg-card/90 text-foreground backdrop-blur transition-colors hover:bg-card sm:bottom-auto sm:right-4 sm:top-1/2 sm:-translate-y-1/2">
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                </button>

                <div class="absolute bottom-1 left-1/2 z-10 flex -translate-x-1/2">
                    <?php foreach ($slides as $index => $slide): ?>
                        <button type="button" data-slide-dot="<?php echo $index; ?>"
                                data-active="<?php echo $index === 0 ? 'true' : 'false'; ?>"
                                aria-label="Go to banner <?php echo $index + 1; ?>"
                                class="group inline-flex size-10 cursor-pointer items-center justify-center rounded-full border-0 bg-transparent">
                            <span class="h-1.5 w-1.5 rounded-full bg-foreground/40 transition-all group-data-[active=true]:w-5 group-data-[active=true]:bg-primary"></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<ul class="card-flush m-0 mb-10 grid list-none grid-cols-3 divide-x p-0 sm:mb-14">
    <li class="flex min-w-0 flex-col items-center gap-2 px-2 py-4 text-center text-[11px] font-semibold text-foreground sm:flex-row sm:justify-center sm:gap-3 sm:text-sm">
        <i class="fas fa-store shrink-0 text-base text-secondary" aria-hidden="true"></i><span>Independent sellers</span>
    </li>
    <li class="flex min-w-0 flex-col items-center gap-2 px-2 py-4 text-center text-[11px] font-semibold text-foreground sm:flex-row sm:justify-center sm:gap-3 sm:text-sm">
        <i class="fas fa-wallet shrink-0 text-base text-secondary" aria-hidden="true"></i><span>Pay now or later</span>
    </li>
    <li class="flex min-w-0 flex-col items-center gap-2 px-2 py-4 text-center text-[11px] font-semibold text-foreground sm:flex-row sm:justify-center sm:gap-3 sm:text-sm">
        <i class="fas fa-shield-halved shrink-0 text-base text-secondary" aria-hidden="true"></i><span>One <?php echo htmlspecialchars($platform); ?> checkout</span>
    </li>
</ul>

<?php if (!empty($categories)): ?>
    <section class="mb-10 sm:mb-14">
        <h2 class="mb-5 text-xl font-bold text-primary sm:text-2xl">Shop by category</h2>
        <div class="grid grid-cols-4 gap-3 lg:grid-cols-8">
            <?php foreach ($categories as $category): ?>
                <a class="group min-w-0 text-center hover:no-underline"
                   href="<?php echo url('/products?category=' . urlencode($category['slug'])); ?>">
                    <?php if ($category['image_path'] !== ''): ?>
                        <img class="mb-2 aspect-square w-full rounded-2xl border object-cover transition-colors group-hover:border-secondary"
                             src="<?php echo url('/media/category-image?id=' . (int) $category['id']); ?>"
                             alt="" loading="lazy">
                    <?php else: ?>
                        <span class="mb-2 grid aspect-square w-full place-items-center rounded-2xl border bg-primary-soft text-2xl font-extrabold text-primary transition-colors group-hover:border-secondary">
                            <?php echo htmlspecialchars(strtoupper(substr($category['name'], 0, 1))); ?>
                        </span>
                    <?php endif; ?>
                    <span class="block break-words text-[11px] font-semibold text-foreground sm:text-xs"><?php echo htmlspecialchars($category['name']); ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<section class="mb-10 sm:mb-14">
    <?php load_template('components/section_header', [
        'title' => 'Discover something good',
        'subtitle' => 'Across our sellers. All in one place.',
        'link_label' => 'View all',
        'link_href' => url('/products'),
    ], ''); ?>

    <?php if (empty($result['products'])): ?>
        <?php load_template('components/empty_state', [
            'icon' => 'fa-bag-shopping',
            'title' => 'Nothing is on sale yet',
            'text' => 'Please look again soon.',
        ], ''); ?>
    <?php else: ?>
        <div class="grid grid-cols-2 gap-x-3 gap-y-7 sm:grid-cols-3 sm:gap-x-5 sm:gap-y-9 lg:grid-cols-4">
            <?php foreach ($result['products'] as $product): ?>
                <?php load_template('product_card', [
                    'product' => $product,
                    'image' => $result['images'][(int) $product['id']] ?? null,
                    'rating' => $result['ratings'][(int) $product['id']] ?? ['average' => 0, 'reviews' => 0],
                    'platform' => $platform,
                ], ''); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="brand-band mb-10 grid items-center gap-6 rounded-3xl p-6 sm:mb-14 sm:p-10 md:grid-cols-[1fr_auto]">
    <div>
        <p class="mb-2 text-xs font-semibold text-secondary"><?php echo htmlspecialchars($platform); ?> &middot; Buy now, pay later</p>
        <h2 class="m-0 text-2xl font-bold sm:text-3xl">One basket. Smaller payments.</h2>
        <p class="mt-3 mb-0 max-w-lg text-sm opacity-70">
            Discover products from different sellers and split eligible purchases. See your total and payment plan before you commit.
        </p>
    </div>
    <a class="btn min-h-12 bg-secondary px-6 text-secondary-foreground hover:bg-secondary/90" href="<?php echo url('/bnpl'); ?>">
        Explore payment plans <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
    </a>
</section>

<?php if (!empty($sellers)): ?>
    <section>
        <div class="mb-5 flex items-center justify-between gap-3">
            <h2 class="m-0 text-xl font-bold text-primary sm:text-2xl">Meet the sellers</h2>
            <i class="fas fa-store text-secondary" aria-hidden="true"></i>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            <?php foreach ($sellers as $name => $kind): ?>
                <a class="card flex min-w-0 items-center justify-between gap-2 p-4 hover:no-underline sm:p-4"
                   href="<?php echo $kind === 'Platform store' ? url('/products') : url('/products?merchant=' . urlencode($name)); ?>">
                    <span class="min-w-0">
                        <span class="block break-words text-sm font-semibold text-foreground"><?php echo htmlspecialchars($name); ?></span>
                        <span class="mt-1 block text-[10px] text-muted-foreground"><?php echo htmlspecialchars($kind); ?></span>
                    </span>
                    <i class="fas fa-arrow-right shrink-0 text-sm text-secondary" aria-hidden="true"></i>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="mt-8 grid items-center gap-3 border-t pt-6 sm:grid-cols-[1fr_auto]">
            <div>
                <h3 class="m-0 font-bold text-primary">Your business, on <?php echo htmlspecialchars($platform); ?>.</h3>
                <p class="mt-1 mb-0 text-sm text-muted-foreground">Bring your products to our marketplace.</p>
            </div>
            <a class="btn btn-ghost min-h-11" href="<?php echo url('/sell'); ?>">
                Sell on <?php echo htmlspecialchars($platform); ?> <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
            </a>
        </div>
    </section>
<?php endif; ?>

<?php if (count($slides) > 1): ?>
    <script>
        // The theme's slider: one slide visible at a time, stepped by the arrows and
        // advanced on a timer.
        (function () {
            const root = document.getElementById('hero');
            const track = root.querySelector('[data-slide-track]');
            const slides = root.querySelectorAll('.hero-slide');
            const dots = root.querySelectorAll('[data-slide-dot]');
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            let currentSlideIndex = 0;
            let timer = null;
            let startX = 0;

            function showSlide(index) {
                currentSlideIndex = (index + slides.length) % slides.length;
                track.style.transform = 'translateX(-' + (currentSlideIndex * 100) + '%)';
                slides.forEach(function (slide, i) {
                    slide.inert = i !== currentSlideIndex;
                });
                dots.forEach(function (dot, i) {
                    dot.setAttribute('data-active', i === currentSlideIndex ? 'true' : 'false');
                });
            }

            function nextSlide() {
                showSlide(currentSlideIndex + 1);
            }

            function prevSlide() {
                showSlide(currentSlideIndex - 1);
            }

            function play() {
                pause();
                if (!reduceMotion) {
                    timer = setInterval(nextSlide, 5000);
                }
            }

            function pause() {
                if (timer) {
                    clearInterval(timer);
                    timer = null;
                }
            }

            root.querySelector('[data-slide-next]').addEventListener('click', function () { nextSlide(); play(); });
            root.querySelector('[data-slide-prev]').addEventListener('click', function () { prevSlide(); play(); });
            dots.forEach(function (dot, i) {
                dot.addEventListener('click', function () { showSlide(i); play(); });
            });

            root.addEventListener('touchstart', function (event) {
                startX = event.changedTouches[0].clientX;
                pause();
            }, { passive: true });
            root.addEventListener('touchend', function (event) {
                const delta = event.changedTouches[0].clientX - startX;
                if (Math.abs(delta) > 40) {
                    delta < 0 ? nextSlide() : prevSlide();
                }
                play();
            }, { passive: true });

            root.addEventListener('mouseenter', pause);
            root.addEventListener('mouseleave', play);
            root.addEventListener('focusin', pause);
            root.addEventListener('focusout', play);

            play();
        })();
    </script>
<?php endif; ?>

<?php
fe_stop();