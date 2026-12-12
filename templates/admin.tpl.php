<?php $appConfig = load_config('app'); ?>
<?php $platform = $appConfig['name'] ?? 'Store'; ?>
<?php $adminMenu = apply_filter(new AdminMenuFilter([])); ?>
<?php
$here = rtrim((string) parse_url((string) get_request_uri(), PHP_URL_PATH), '/') ?: '/';
$here = preg_replace('#^.*?(/admin)#', '$1', $here);

// Modules declare flat menu items. The console groups and icons them here, so a new
// module's item still shows up (under "More") without this file knowing about it.
$sections = [
    'Overview' => ['/admin' => 'fa-gauge-high'],
    'Sales' => ['/admin/orders' => 'fa-bag-shopping', '/admin/bnpl' => 'fa-calendar-check', '/admin/settlements' => 'fa-money-bill-transfer'],
    'Catalogue' => ['/admin/catalogue' => 'fa-boxes-stacked', '/admin/products' => 'fa-tag', '/admin/images' => 'fa-image', '/admin/categories' => 'fa-shapes', '/admin/reviews' => 'fa-star', '/admin/banners' => 'fa-panorama'],
    'Merchants' => ['/admin/merchants' => 'fa-store'],
    'People and access' => ['/admin/users' => 'fa-users', '/admin/roles' => 'fa-user-shield'],
    'System' => ['/admin/settings' => 'fa-sliders', '/admin/cron' => 'fa-clock-rotate-left', '/admin/logs' => 'fa-list-check'],
];

$items = [];
foreach ($adminMenu->sorted() as $item) {
    if ($item['permission'] === '' || can($item['permission'])) {
        $items[$item['uri']] = $item;
    }
}

$grouped = [];
$placed = [];
foreach ($sections as $title => $uris) {
    foreach ($uris as $uri => $icon) {
        if (isset($items[$uri])) {
            $grouped[$title][] = $items[$uri] + ['icon' => $icon];
            $placed[$uri] = true;
        }
    }
}
foreach ($items as $uri => $item) {
    if (!isset($placed[$uri])) {
        $grouped['More'][] = $item + ['icon' => 'fa-circle'];
    }
}

// The open item is the longest menu path that the current path sits under.
$current = '';
foreach ($items as $uri => $item) {
    $path = rtrim((string) parse_url($uri, PHP_URL_PATH), '/');
    if (($here === $path || strpos($here, $path . '/') === 0) && strlen($path) > strlen($current)) {
        $current = $path;
    }
}
$currentLabel = 'Back office';
foreach ($items as $uri => $item) {
    if (rtrim((string) parse_url($uri, PHP_URL_PATH), '/') === $current) {
        $currentLabel = $item['label'];
    }
}
$account = User_current();
$initial = strtoupper(substr(trim((string) ($account['name'] ?? 'A')), 0, 1));

$logoSrc = $appConfig['logo'] ?? null;
if ($logoSrc && !preg_match('#^(https?:)?//#', $logoSrc)) {
    $logoSrc = url($logoSrc);
}
if (!$logoSrc && is_file(__DIR__ . '/../assets/wiepay-logo.png')) {
    $logoSrc = url('/assets/wiepay-logo.png');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Back office &middot; <?php echo htmlspecialchars($platform); ?></title>
    <?php include 'templates/styles.tpl.php'; ?>
</head>
<body class="min-h-screen bg-background lg:grid lg:grid-cols-[16.5rem_minmax(0,1fr)]" data-shell="admin">

<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground">Skip to content</a>

<div class="filter-backdrop" data-admin-close></div>

<aside id="admin-menu" class="admin-sidebar" aria-label="Back office navigation">
    <div class="flex shrink-0 items-center justify-between gap-3 px-5 pb-2 pt-4">
        <a class="flex min-w-0 items-center gap-3 hover:no-underline" href="<?php echo url('/admin'); ?>">
            <?php if ($logoSrc): ?>
                <img class="size-9 shrink-0 rounded-xl bg-white p-0.5" src="<?php echo htmlspecialchars($logoSrc); ?>" alt="">
            <?php endif; ?>
            <span class="min-w-0">
                <span class="block truncate text-sm font-bold text-white"><?php echo htmlspecialchars($platform); ?></span>
                <span class="block text-xs text-white/50">Back office</span>
            </span>
        </a>
        <button type="button" class="grid size-10 place-items-center rounded-xl border-0 bg-white/10 text-white lg:hidden" data-admin-close aria-label="Close menu">
            <i class="fas fa-xmark" aria-hidden="true"></i>
        </button>
    </div>

    <nav class="admin-nav flex-1 px-3 pb-6" aria-label="Sections">
        <?php foreach ($grouped as $title => $links): ?>
            <p class="mx-2 mb-1.5 mt-5 text-xs font-semibold text-white/40"><?php echo htmlspecialchars($title); ?></p>
            <?php foreach ($links as $link): ?>
                <?php $path = rtrim((string) parse_url($link['uri'], PHP_URL_PATH), '/'); $on = $path === $current; ?>
                <a class="admin-link<?php echo $on ? ' on' : ''; ?>" href="<?php echo url($link['uri']); ?>"<?php echo $on ? ' aria-current="page"' : ''; ?>>
                    <i class="fas <?php echo htmlspecialchars($link['icon']); ?> w-4 text-center text-[13px]" aria-hidden="true"></i>
                    <?php echo htmlspecialchars($link['label']); ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="grid shrink-0 grid-cols-2 gap-1 border-t border-white/10 p-2 pb-[max(0.5rem,env(safe-area-inset-bottom))]">
        <a class="admin-link justify-center gap-2 !px-2 text-[13px]" href="<?php echo url('/'); ?>" data-no-soft>
            <i class="fas fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i> Storefront
        </a>
        <form method="POST" action="<?php echo url('/logout'); ?>">
            <?php csrf_field(); ?>
            <button class="admin-link w-full justify-center gap-2 border-0 bg-transparent !px-2 text-[13px]" type="submit">
                <i class="fas fa-right-from-bracket text-xs" aria-hidden="true"></i> Sign out
            </button>
        </form>
    </div>
</aside>

<div class="min-w-0">
    <header class="sticky top-0 z-30 flex items-center gap-3 border-b bg-surface/90 px-4 py-3 backdrop-blur-xl sm:px-6 lg:px-8">
        <button type="button" class="grid size-10 place-items-center rounded-xl border bg-surface text-primary lg:hidden" data-admin-open aria-controls="admin-menu" aria-label="Open menu">
            <i class="fas fa-bars" aria-hidden="true"></i>
        </button>
        <p class="m-0 min-w-0 flex-1 truncate text-sm font-semibold text-foreground"><?php echo htmlspecialchars($currentLabel); ?></p>
        <span class="hidden text-sm text-muted-foreground sm:block"><?php echo htmlspecialchars((string) (($account['email'] ?? '') ?: ($account['phone'] ?? ''))); ?></span>
        <span class="grid size-9 shrink-0 place-items-center rounded-full bg-primary text-sm font-bold text-primary-foreground" aria-hidden="true"><?php echo htmlspecialchars($initial); ?></span>
    </header>

    <main id="main" class="mx-auto w-full max-w-[90rem] px-4 pb-16 pt-6 sm:px-6 lg:px-8 lg:pt-8">
        <?php if (!empty($flash)): ?>
            <div class="flash <?php echo htmlspecialchars($flash['type']); ?>"><?php echo htmlspecialchars($flash['message']); ?></div>
        <?php endif; ?>
        <?php echo $content; ?>
    </main>
</div>

<script>
(function () {
    var menu = document.getElementById('admin-menu');
    var backdrop = document.querySelector('.filter-backdrop');
    function toggle(open) {
        menu.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-open', open);
        document.documentElement.classList.toggle('overflow-hidden', open);
    }
    document.querySelectorAll('[data-admin-open]').forEach(function (b) { b.addEventListener('click', function () { toggle(true); }); });
    document.querySelectorAll('[data-admin-close]').forEach(function (b) { b.addEventListener('click', function () { toggle(false); }); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { toggle(false); } });
})();
</script>
<?php include 'templates/partials/soft-nav.tpl.php'; ?>
<script src="<?php echo url('/assets/js/phone-input.js'); ?>" defer data-soft-persist></script>
<script src="<?php echo url('/assets/js/address-search.js'); ?>" defer data-soft-persist></script>
</body>
</html>
