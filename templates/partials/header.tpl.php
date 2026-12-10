<?php
$menuRow = function ($label, $uri) {
    ?>
    <a class="flex min-h-11 items-center justify-between rounded-xl px-3 text-sm font-semibold text-foreground hover:bg-accent"
       href="<?php echo url($uri); ?>">
        <?php echo htmlspecialchars($label); ?>
        <i class="fas fa-chevron-right text-xs text-muted-foreground" aria-hidden="true"></i>
    </a>
    <?php
};
?>
<header class="sticky top-0 z-50 border-b bg-surface/95 backdrop-blur-xl">
    <div class="mx-auto grid max-w-7xl grid-cols-[minmax(0,1fr)_auto] items-center gap-3 px-4 py-3 sm:flex sm:justify-between sm:gap-6 sm:px-6 lg:px-8">

        <div class="flex min-w-0 items-center gap-6 sm:order-1">
            <a href="<?php echo url('/'); ?>" aria-label="<?php echo htmlspecialchars($platform); ?> home" class="shrink-0">
                <?php $logo = ['on' => 'light', 'size' => 32, 'name' => $platform, 'src' => $logoSrc]; include 'templates/logo.tpl.php'; ?>
            </a>
            <nav class="hidden items-center gap-5 lg:flex" aria-label="Main navigation">
                <?php foreach ($primary as $index => $link): ?>
                    <?php $on = $index === $activePrimary; ?>
                    <a class="py-2 text-sm transition-colors hover:text-primary<?php echo $on ? ' font-bold text-primary underline decoration-brand-orange decoration-2 underline-offset-8' : ' font-medium text-foreground'; ?>"
                       href="<?php echo url($link['uri']); ?>"
                       <?php echo $on ? 'aria-current="page"' : ''; ?>><?php echo htmlspecialchars($link['label']); ?></a>
                <?php endforeach; ?>
            </nav>
        </div>

        <div class="flex shrink-0 items-center gap-2 sm:order-3">
            <?php if ($cart): ?>
                <a class="relative inline-flex size-11 items-center justify-center rounded-xl text-foreground transition-colors hover:bg-muted"
                   href="<?php echo url($cart['uri']); ?>"
                   title="<?php echo htmlspecialchars($cart['label']); ?>"
                   aria-label="<?php echo htmlspecialchars($cart['label']); ?>" data-cart-link>
                    <i class="fas fa-bag-shopping text-lg" aria-hidden="true"></i>
                    <span id="cart-badge" data-cart-badge
                          class="absolute right-0.5 top-0.5 h-5 min-w-5 rounded-full bg-brand-orange px-1 text-center text-[11px] font-bold leading-5 text-brand-orange-foreground ring-2 ring-surface<?php echo $cart['badge'] === '' ? ' hidden' : ''; ?>"><?php echo htmlspecialchars($cart['badge'] !== '' ? $cart['badge'] : '0'); ?></span>
                </a>
            <?php endif; ?>

            <?php if ($loggedIn): ?>
                <details class="nav-menu relative hidden lg:block">
                    <summary class="btn btn-ghost min-h-10 cursor-pointer px-4">
                        <i class="fas fa-user text-xs" aria-hidden="true"></i>
                        Account
                        <i class="fas fa-chevron-down text-[10px]" aria-hidden="true"></i>
                    </summary>
                    <div class="nav-menu-panel right-0 grid w-60 gap-1 p-2">
                        <?php foreach ($account as $link): ?>
                            <?php if ($link['method'] == 'GET'): ?>
                                <?php $menuRow($link['label'], $link['uri']); ?>
                            <?php else: ?>
                                <form method="POST" action="<?php echo url($link['uri']); ?>">
                                    <?php csrf_field(); ?>
                                    <button class="flex min-h-11 w-full cursor-pointer items-center justify-between rounded-xl border-0 bg-transparent px-3 text-left text-sm font-semibold text-foreground hover:bg-accent"
                                            type="submit"><?php echo htmlspecialchars($link['label']); ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php else: ?>
                <a class="btn btn-ghost hidden min-h-10 px-4 sm:inline-flex" href="<?php echo url('/login'); ?>">Sign in</a>
                <a class="btn hidden min-h-10 px-4 lg:inline-flex" href="<?php echo url('/register'); ?>">Create account</a>
            <?php endif; ?>

            <details class="nav-menu relative lg:hidden">
                <summary class="grid size-11 cursor-pointer place-items-center rounded-xl text-foreground hover:bg-muted" aria-label="Open navigation">
                    <i class="fas fa-bars text-lg" aria-hidden="true"></i>
                </summary>
                <nav class="nav-menu-panel right-0 grid w-64 gap-1 p-2" aria-label="More navigation">
                    <?php if ($loggedIn): ?>
                        <?php foreach ($account as $link): ?>
                            <?php if ($link['method'] == 'GET'): ?>
                                <?php $menuRow($link['label'], $link['uri']); ?>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <?php $menuRow('Sign in', '/login'); ?>
                        <?php $menuRow('Create account', '/register'); ?>
                    <?php endif; ?>

                    <div class="my-1 border-t"></div>

                    <?php foreach ($primary as $link): ?>
                        <?php $menuRow($link['label'], $link['uri']); ?>
                    <?php endforeach; ?>
                    <?php foreach ($info as $link): ?>
                        <?php $menuRow($link['label'], $link['uri']); ?>
                    <?php endforeach; ?>

                    <?php if ($loggedIn): ?>
                        <?php foreach ($account as $link): ?>
                            <?php if ($link['method'] != 'GET'): ?>
                                <form method="POST" action="<?php echo url($link['uri']); ?>">
                                    <?php csrf_field(); ?>
                                    <button class="flex min-h-11 w-full cursor-pointer items-center justify-between rounded-xl border-0 bg-transparent px-3 text-left text-sm font-semibold text-foreground hover:bg-accent"
                                            type="submit"><?php echo htmlspecialchars($link['label']); ?></button>
                                </form>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </nav>
            </details>
        </div>

        <?php if ($search): ?>
            <div class="col-span-2 min-w-0 sm:order-2 sm:col-auto sm:max-w-sm sm:flex-1 lg:max-w-md">
                <?php $renderSearch('site-search'); ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="brand-band px-4 py-2 text-center text-xs font-medium">
        <?php if ($isSeller): ?>
            <?php echo htmlspecialchars($platform); ?> <span class="font-semibold text-secondary">Seller Centre</span>
        <?php else: ?>
            Many sellers. One marketplace.
            <span class="font-semibold text-secondary">Pay your way with <?php echo htmlspecialchars($platform); ?>.</span>
        <?php endif; ?>
    </div>
</header>
