<?php $appConfig = load_config('app'); ?>
<?php $navigation = apply_filter(new NavigationFilter([])); ?>
<?php $platform = $appConfig['name'] ?? 'Store'; ?>
<?php
$normalize = function ($path) {
    $path = rtrim((string) $path, '/');
    return $path === '' ? '/' : $path;
};
$linkKey = function ($uri) use ($normalize) {
    $parts = parse_url(url($uri));
    $path  = $normalize($parts['path'] ?? '/');
    return !empty($parts['query']) ? $path . '?' . $parts['query'] : $path;
};
$pathOf = function ($uri) use ($normalize) {
    return $normalize(parse_url(url($uri), PHP_URL_PATH) ?? '/');
};

$mainAll = $navigation->sorted('main');
$dedupe = function ($links) use ($linkKey) {
    $seen = [];
    $out  = [];
    foreach ($links as $link) {
        $key = $linkKey($link['uri']);
        if (!isset($seen[$key])) {
            $seen[$key] = count($out);
            $out[] = $link;
            continue;
        }
        $i = $seen[$key];
        $children = !empty($out[$i]['children']) ? $out[$i]['children'] : ($link['children'] ?? []);
        if (!empty($out[$i]['shortcut']) && empty($link['shortcut'])) {
            $out[$i] = $link;
        }
        $out[$i]['children'] = $children;
    }
    return $out;
};
$mainAll = $dedupe($mainAll);
$main    = array_values(array_filter($mainAll, function ($l) { return empty($l['shortcut']); }));
$account = $navigation->sorted('account');
$cartAll = $navigation->sorted('cart');
$cart    = $cartAll ? reset($cartAll) : null;
$search  = !empty($navigation->search) ? $navigation->search : null;
$loggedIn = User_isLoggedIn();

$primary = $navigation->sorted('primary');

// Sellers get a seller site: no shop, cart, search or pay later.
$isSeller = $loggedIn && User_isSeller(User_current());
if ($isSeller) {
    $sellerLinks = function (array $links) {
        return array_values(array_filter($links, function ($link) {
            return Access_sellerMayVisit((string) parse_url($link['uri'], PHP_URL_PATH));
        }));
    };
    $primary = $sellerLinks($primary);
    $account = $sellerLinks($account);
    $main = $cartAll = [];
    $cart = $search = null;
}
$info = [
    ['label' => 'About ' . $platform, 'uri' => '/about'],
    ['label' => 'Support', 'uri' => '/support'],
];

$requestParts = parse_url($_SERVER['REQUEST_URI'] ?? '/');
$currentPath  = $normalize($requestParts['path'] ?? '/');
$onPath = function (array $prefixes) use ($currentPath, $pathOf) {
    foreach ($prefixes as $prefix) {
        $path = $pathOf($prefix);
        if ($currentPath === $path || strpos($currentPath, $path . '/') === 0) {
            return true;
        }
    }
    return false;
};
$homeActive = $currentPath === $pathOf('/');

$activePrimary = null;
$bestLength = -1;
foreach ($primary as $index => $link) {
    foreach ((!empty($link['match']) ? $link['match'] : [$link['uri']]) as $prefix) {
        $prefixPath = $pathOf($prefix);
        if ($currentPath === $prefixPath || strpos($currentPath, $prefixPath . '/') === 0) {
            if (strlen($prefixPath) > $bestLength) {
                $bestLength = strlen($prefixPath);
                $activePrimary = $index;
            }
        }
    }
}

$logoSrc    = $appConfig['logo'] ?? null;
$faviconSrc = null;
if ($logoSrc) {
    if (!preg_match('#^(https?:)?//#', $logoSrc)) {
        $logoSrc = url($logoSrc);
    }
    $faviconSrc = $logoSrc;
} else {
    if (is_file(__DIR__ . '/../assets/wiepay-logo.png')) {
        $logoSrc = url('/assets/wiepay-logo.png');
    }
    if (is_file(__DIR__ . '/../assets/wiepay-favicon.png')) {
        $faviconSrc = url('/assets/wiepay-favicon.png');
    }
}
$renderSearch = function ($id) use ($search) {
    echo '<form role="search" method="GET" action="' . url($search['uri']) . '" class="relative w-full min-w-0">'
        . '<i class="fas fa-search pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-muted-foreground" aria-hidden="true"></i>'
        . '<input type="search" id="' . $id . '" name="' . htmlspecialchars($search['name']) . '"'
        . ' value="' . htmlspecialchars($search['value']) . '"'
        . ' placeholder="' . htmlspecialchars($search['placeholder']) . '"'
        . ' aria-label="Search" enterkeyhint="search"'
        . ' class="h-11 w-full rounded-xl border border-transparent bg-muted pl-11 pr-12 text-base text-foreground placeholder:text-muted-foreground transition-colors focus:border-secondary/50 focus:bg-surface focus:outline-none focus:ring-4 focus:ring-secondary/15 sm:text-sm">'
        . '<button type="submit" aria-label="Submit search" class="absolute right-1 top-1 inline-flex size-9 cursor-pointer items-center justify-center rounded-lg border-0 bg-transparent text-muted-foreground transition-colors hover:bg-accent hover:text-foreground">'
        . '<i class="fas fa-chevron-right text-xs" aria-hidden="true"></i></button>'
        . '</form>';
};

$favicon = 'data:image/svg+xml,' . rawurlencode(
    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" rx="12" fill="#161d38"/>'
    . '<path d="M10 15l5.2 12 4.8-8 4.8 8 5.2-12" fill="none" stroke="#fff" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round"/>'
    . '<circle cx="20" cy="10.5" r="2.7" fill="#f5782b"/></svg>'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title><?php echo htmlspecialchars($platform); ?></title>
    <link rel="icon" href="<?php echo htmlspecialchars($faviconSrc ?: $favicon); ?>">
    <?php include 'templates/styles.tpl.php'; ?>
</head>
<body class="min-h-screen flex flex-col" data-shell="store">

<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-lg focus:bg-primary focus:px-4 focus:py-2 focus:text-primary-foreground">Skip to content</a>

<?php include 'templates/partials/header.tpl.php'; ?>

<main id="main" class="mx-auto w-full max-w-7xl flex-1 px-4 pb-8 pt-5 sm:px-6 lg:px-8 lg:pt-8">
    <?php if (!empty($flash)): ?>
        <div class="flash <?php echo htmlspecialchars($flash['type']); ?>"><?php echo htmlspecialchars($flash['message']); ?></div>
    <?php endif; ?>
    <?php echo $content; ?>
</main>

<?php include 'templates/partials/footer.tpl.php'; ?>
<?php include 'templates/partials/bottom-nav.tpl.php'; ?>
<?php include 'templates/partials/scripts.tpl.php'; ?>
<?php include 'templates/partials/soft-nav.tpl.php'; ?>

<script src="<?php echo url('/assets/js/phone-input.js'); ?>" defer data-soft-persist></script>
<script src="<?php echo url('/assets/js/address-search.js'); ?>" defer data-soft-persist></script>
</body>
</html>