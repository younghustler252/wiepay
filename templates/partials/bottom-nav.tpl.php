<?php
// Home, Explore, Cart, Orders, Account. Pay later is deliberately not a permanent tab:
// it is reached from the account area, a contextual invitation, or an eligible checkout.
// $onPath() matches a route and everything nested under it, so product detail, category
// filters, checkout, order detail and account settings all keep their parent tab lit.
$tabs = [
    ['label' => 'Home', 'icon' => 'fa-house', 'uri' => '/', 'on' => $homeActive],
    ['label' => 'Explore', 'icon' => 'fa-compass', 'uri' => '/products', 'on' => $onPath(['/products', '/product'])],
    ['label' => 'Cart', 'icon' => 'fa-bag-shopping', 'uri' => $cart ? $cart['uri'] : '/cart', 'on' => $onPath(['/cart', '/checkout']), 'cart' => true],
    ['label' => 'Orders', 'icon' => 'fa-receipt', 'uri' => $loggedIn ? '/orders' : '/login?next=/orders', 'on' => $onPath(['/orders', '/order'])],
    ['label' => 'Account', 'icon' => 'fa-user', 'uri' => $loggedIn ? '/account' : '/login', 'on' => $onPath(['/account', '/wallet', '/bnpl', '/login', '/register', '/verify'])],
];
if ($isSeller) {
    $tabs = [
        ['label' => 'Dashboard', 'icon' => 'fa-box', 'uri' => '/merchant', 'on' => $onPath(['/merchant']) && !$onPath(['/merchant/store', '/merchant/settlements'])],
        ['label' => 'Counter', 'icon' => 'fa-store', 'uri' => '/merchant/store', 'on' => $onPath(['/merchant/store'])],
        ['label' => 'Earnings', 'icon' => 'fa-money-bill-wave', 'uri' => '/merchant/settlements', 'on' => $onPath(['/merchant/settlements'])],
        ['label' => 'Wallet', 'icon' => 'fa-wallet', 'uri' => '/wallet', 'on' => $onPath(['/wallet'])],
        ['label' => 'Account', 'icon' => 'fa-user', 'uri' => '/account', 'on' => $onPath(['/account'])],
    ];
}
?>
<nav class="bottom-nav" aria-label="Mobile navigation">
    <?php foreach ($tabs as $tab): ?>
        <a href="<?php echo url($tab['uri']); ?>" class="<?php echo $tab['on'] ? 'active' : ''; ?>"
           <?php echo $tab['on'] ? 'aria-current="page"' : ''; ?>
           <?php echo !empty($tab['cart']) ? 'data-cart-link' : ''; ?>>
            <i class="fas <?php echo $tab['icon']; ?>" aria-hidden="true"></i>
            <span class="tab-label"><?php echo htmlspecialchars($tab['label']); ?></span>
            <?php if (!empty($tab['cart'])): ?>
                <?php $badge = $cart ? $cart['badge'] : ''; ?>
                <span data-cart-badge
                      class="absolute left-1/2 top-1 ml-1.5 h-4 min-w-4 rounded-full bg-brand-orange px-1 text-center text-[10px] font-bold leading-4 text-brand-orange-foreground ring-2 ring-surface<?php echo $badge === '' ? ' hidden' : ''; ?>"><?php echo htmlspecialchars($badge !== '' ? $badge : '0'); ?></span>
            <?php endif; ?>
        </a>
    <?php endforeach; ?>
</nav>
