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

<section class="mb-4 sm:mb-6">
    <h1 class="m-0 text-2xl font-extrabold tracking-tight text-primary sm:text-4xl"><?php echo htmlspecialchars($platform); ?> Marketplace</h1>
    <p class="mt-1 mb-0 text-sm text-muted-foreground sm:text-base">Discover products from independent sellers, all in one place.</p>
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
        <i class="fas fa-credit-card shrink-0 text-base text-secondary" aria-hidden="true"></i><span>Card or wallet</span>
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
        'title' => 'Featured products',
        'subtitle' => 'Fresh from our sellers',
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

<?php if (!empty($sellers)): ?>
    <section class="mb-10 sm:mb-14" aria-label="Featured sellers">
        <?php load_template('components/section_header', [
            'title' => 'Shop by seller',
            'subtitle' => 'Independent sellers with products on the shelf',
        ], ''); ?>

        <ul class="m-0 grid list-none grid-cols-2 gap-3 p-0 sm:grid-cols-4">
            <?php foreach ($sellers as $seller): ?>
                <li class="min-w-0">
                    <a class="card flex h-full min-w-0 items-center gap-3 p-4 hover:no-underline"
                       href="<?php echo url('/products?merchant=' . urlencode($seller['business_name'])); ?>">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-sm font-extrabold text-primary" aria-hidden="true">
                            <?php echo htmlspecialchars(strtoupper(substr($seller['business_name'], 0, 1))); ?>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block break-words text-sm font-semibold leading-tight text-foreground"><?php echo htmlspecialchars($seller['business_name']); ?></span>
                            <span class="mt-0.5 block text-xs text-muted-foreground"><?php echo (int) $seller['product_count']; ?> product<?php echo (int) $seller['product_count'] === 1 ? '' : 's'; ?></span>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<?php // Informational only: no eligibility, limit or availability is promised on the home page. ?>
<section class="brand-band mb-10 grid items-center gap-6 rounded-3xl p-6 sm:mb-14 sm:p-10 md:grid-cols-[1fr_auto]">
    <div>
        <p class="mb-2 text-xs font-semibold text-secondary">Pay later</p>
        <h2 class="m-0 text-2xl font-bold sm:text-3xl">Pay later, when you qualify.</h2>
        <p class="mt-3 mb-0 max-w-lg text-sm opacity-70">
            Salary earners can apply once with proof of salary, then split eligible orders into smaller payments.
            Applying is optional, and you can always pay by card or from your wallet.
        </p>
    </div>
    <a class="btn min-h-12 bg-secondary px-6 text-secondary-foreground hover:bg-secondary/90" href="<?php echo url('/bnpl'); ?>">
        How Pay later works <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
    </a>
</section>

<section class="grid items-center gap-3 border-t pt-6 sm:grid-cols-[1fr_auto]">
    <div>
        <h2 class="m-0 text-base font-bold text-primary">Your business, on <?php echo htmlspecialchars($platform); ?>.</h2>
        <p class="mt-1 mb-0 text-sm text-muted-foreground">Bring your products to our marketplace.</p>
    </div>
    <a class="btn btn-ghost min-h-11" href="<?php echo url('/sell'); ?>">
        Sell on <?php echo htmlspecialchars($platform); ?> <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
    </a>
</section>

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