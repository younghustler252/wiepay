<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = ShopModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php $appConfig = load_config('app'); ?>
<?php $platform = $appConfig['name'] ?? 'the platform'; ?>
<?php
$filters = [
    'q' => $result['search'],
    'category' => $result['category_id'] > 0 ? $result['category_id'] : '',
    'merchant' => $result['merchant'],
    'min_price' => $result['min_price'] > 0 ? $result['min_price'] : '',
    'max_price' => $result['max_price'] > 0 ? $result['max_price'] : '',
    'sort' => $result['sort'],
];

$listUrl = function (array $change = []) use ($filters) {
    $query = array_filter(array_merge($filters, $change), function ($value) {
        return $value !== '' && $value !== null;
    });
    return url('/products' . ($query ? '?' . http_build_query($query) : ''));
};

$priceValue = function ($amount) {
    return $amount > 0 ? htmlspecialchars(rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.')) : '';
};

$categoryName = '';
foreach ($categories as $row) {
    if ($result['category_id'] == (int) $row['id']) {
        $categoryName = $row['name'];
    }
}

$chips = [];
if ($result['search'] !== '') {
    $chips[] = ['label' => 'Search: ' . $result['search'], 'href' => $listUrl(['q' => ''])];
}
if ($result['merchant'] !== '') {
    $chips[] = ['label' => $result['merchant'], 'href' => $listUrl(['merchant' => ''])];
}
if ($result['min_price'] > 0 || $result['max_price'] > 0) {
    if ($result['min_price'] > 0 && $result['max_price'] > 0) {
        $priceLabel = format_money($result['min_price']) . ' – ' . format_money($result['max_price']);
    } elseif ($result['min_price'] > 0) {
        $priceLabel = 'From ' . format_money($result['min_price']);
    } else {
        $priceLabel = 'Up to ' . format_money($result['max_price']);
    }
    $chips[] = ['label' => $priceLabel, 'href' => $listUrl(['min_price' => '', 'max_price' => ''])];
}

$filterCount = ($result['merchant'] !== '' ? 1 : 0)
    + (($result['min_price'] > 0 || $result['max_price'] > 0) ? 1 : 0);

$title = $result['merchant'] !== '' ? $result['merchant'] : ($categoryName !== '' ? $categoryName : 'Explore');
$total = (int) $result['total'];
?>

<div class="mb-6 flex items-center justify-between gap-3">
    <div class="min-w-0">
        <p class="mb-1 text-xs font-semibold text-secondary"><?php echo $result['merchant'] !== '' ? 'Seller on ' . htmlspecialchars($platform) : htmlspecialchars($platform) . ' marketplace'; ?></p>
        <h1 class="m-0 break-words text-2xl font-bold text-primary sm:text-4xl"><?php echo htmlspecialchars($title); ?></h1>
        <p class="mt-2 mb-0 text-sm text-muted-foreground">
            <?php echo $total; ?> product<?php echo $total === 1 ? '' : 's'; ?><?php echo $result['search'] !== '' ? ' for “' . htmlspecialchars($result['search']) . '”' : ''; ?>
        </p>
    </div>
    <?php if ($result['merchant'] !== ''): ?>
        <i class="fas fa-store shrink-0 text-3xl text-secondary" aria-hidden="true"></i>
    <?php endif; ?>
</div>

<form class="mb-5 flex gap-2" method="get" action="<?php echo url('/products'); ?>" role="search" aria-label="Search products">
    <?php foreach (['category', 'merchant', 'min_price', 'max_price', 'sort'] as $keep): ?>
        <?php if ($filters[$keep] !== '' && $filters[$keep] !== null): ?>
            <input type="hidden" name="<?php echo $keep; ?>" value="<?php echo htmlspecialchars((string) $filters[$keep]); ?>">
        <?php endif; ?>
    <?php endforeach; ?>
    <label class="sr-only" for="explore-search">Search products</label>
    <input class="input m-0 min-w-0 flex-1" id="explore-search" type="search" name="q" enterkeyhint="search"
           value="<?php echo htmlspecialchars($result['search']); ?>" placeholder="Search products">
    <button class="btn shrink-0" type="submit"><i class="fas fa-magnifying-glass" aria-hidden="true"></i><span class="sr-only sm:not-sr-only">Search</span></button>
</form>

<nav class="-mx-4 mb-6 flex gap-2 overflow-x-auto px-4 pb-2 no-scrollbar sm:mx-0 sm:px-0" aria-label="Product categories">
    <a class="chip min-h-11 shrink-0<?php echo $result['category_id'] == 0 ? ' active' : ''; ?>"
       href="<?php echo $listUrl(['category' => '']); ?>"
       <?php echo $result['category_id'] == 0 ? 'aria-current="true"' : ''; ?>>All</a>
    <?php foreach ($categories as $row): ?>
        <?php $isCurrent = $result['category_id'] == (int) $row['id']; ?>
        <?php if ((int) $row['product_count'] === 0 && !$isCurrent) { continue; } ?>
        <a class="chip min-h-11 shrink-0<?php echo $isCurrent ? ' active' : ''; ?>"
           href="<?php echo $listUrl(['category' => (int) $row['id']]); ?>"
           <?php echo $isCurrent ? 'aria-current="true"' : ''; ?>><?php echo htmlspecialchars($row['name']); ?></a>
    <?php endforeach; ?>
</nav>

<div class="filter-backdrop" data-filters-close></div>

<div class="mb-6 flex items-center justify-between gap-3 border-y py-3">
    <div class="relative">
        <button type="button" class="inline-flex min-h-11 cursor-pointer items-center gap-2 border-0 bg-transparent p-0 text-sm font-semibold text-foreground"
                data-filters-open aria-controls="filters" aria-expanded="false">
            <i class="fas fa-sliders text-sm" aria-hidden="true"></i> Filters<?php echo $filterCount > 0 ? ' (' . $filterCount . ')' : ''; ?>
        </button>

        <aside id="filters" class="filter-sheet" aria-label="Filters">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="m-0 text-lg font-bold text-primary">Filters</h2>
                <button type="button" class="btn btn-ghost btn-sm lg:hidden" data-filters-close aria-label="Close filters">
                    <i class="fas fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            <form method="GET" action="<?php echo url('/products'); ?>">
                <input type="hidden" name="sort" value="<?php echo htmlspecialchars($result['sort']); ?>">
                <?php if ($result['search'] !== ''): ?>
                    <input type="hidden" name="q" value="<?php echo htmlspecialchars($result['search']); ?>">
                <?php endif; ?>
                <?php if ($result['category_id'] > 0): ?>
                    <input type="hidden" name="category" value="<?php echo (int) $result['category_id']; ?>">
                <?php endif; ?>

                <div class="field">
                    <label class="label" for="merchant">Sold by</label>
                    <select class="input" id="merchant" name="merchant">
                        <option value="">All sellers</option>
                        <?php foreach ($merchants as $row): ?>
                            <option value="<?php echo htmlspecialchars($row['business_name']); ?>"
                                <?php echo $result['merchant'] === $row['business_name'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($row['business_name']); ?> (<?php echo (int) $row['product_count']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field grid grid-cols-2 gap-3">
                    <div class="min-w-0">
                        <label class="label" for="min_price">Min price</label>
                        <input class="input" id="min_price" type="number" name="min_price" min="0" step="0.01" inputmode="decimal"
                               value="<?php echo $priceValue($result['min_price']); ?>"
                               placeholder="<?php echo (int) floor($priceRange['lowest']); ?>">
                    </div>
                    <div class="min-w-0">
                        <label class="label" for="max_price">Max price</label>
                        <input class="input" id="max_price" type="number" name="max_price" min="0" step="0.01" inputmode="decimal"
                               value="<?php echo $priceValue($result['max_price']); ?>"
                               placeholder="<?php echo (int) ceil($priceRange['highest']); ?>">
                    </div>
                </div>

                <button class="btn btn-block" type="submit">Apply filters</button>
                <a class="action-link mt-1 flex w-full justify-center"
                   href="<?php echo $listUrl(['merchant' => '', 'min_price' => '', 'max_price' => '']); ?>">Clear filters</a>
            </form>
        </aside>
    </div>

    <form class="flex min-w-0 items-center gap-2" method="GET" action="<?php echo url('/products'); ?>">
        <?php foreach ($filters as $name => $value): ?>
            <?php if ($name !== 'sort' && $value !== ''): ?>
                <input type="hidden" name="<?php echo htmlspecialchars($name); ?>" value="<?php echo htmlspecialchars((string) $value); ?>">
            <?php endif; ?>
        <?php endforeach; ?>
        <label class="label m-0 hidden text-xs sm:block" for="sort">Sort by</label>
        <select class="input w-auto max-w-44" id="sort" name="sort" aria-label="Sort products" onchange="this.form.submit()">
            <?php foreach ($sortOptions as $key => $label): ?>
                <option value="<?php echo htmlspecialchars($key); ?>" <?php echo $result['sort'] == $key ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<?php load_template('components/filter_chips', ['chips' => $chips, 'clear_href' => url('/products')], ''); ?>

<?php if (empty($result['products'])): ?>
    <?php load_template('components/empty_state', [
        'icon' => 'fa-magnifying-glass',
        'title' => 'No matching products',
        'text' => 'Try another seller, category, or price range.',
        'action_label' => 'Show all products',
        'action_href' => url('/products'),
    ], ''); ?>
<?php else: ?>
    <div class="grid grid-cols-2 gap-x-3 gap-y-7 sm:grid-cols-3 sm:gap-x-5 sm:gap-y-9 lg:gap-x-6">
        <?php foreach ($result['products'] as $product): ?>
            <?php load_template('components/product_card', [
                'product' => $product,
                'image' => $result['images'][(int) $product['id']] ?? null,
                'rating' => $result['ratings'][(int) $product['id']] ?? ['average' => 0, 'reviews' => 0],
                'platform' => $platform,
                'show_category' => true,
            ], ''); ?>
        <?php endforeach; ?>
    </div>

    <?php load_template('components/pagination', [
        'current' => (int) $result['page'],
        'total' => (int) $result['pages'],
        'href' => function ($page) use ($listUrl) {
            return $listUrl(['page' => $page]);
        },
    ], ''); ?>
<?php endif; ?>

<script>
(function () {
    var sheet = document.getElementById('filters');
    var backdrop = document.querySelector('.filter-backdrop');
    var opener = document.querySelector('[data-filters-open]');
    if (!sheet || !backdrop || !opener) { return; }

    function toggle(open) {
        sheet.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-open', open);
        opener.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (window.matchMedia('(max-width: 1023px)').matches) {
            document.documentElement.classList.toggle('overflow-hidden', open);
        }
    }

    opener.addEventListener('click', function () { toggle(!sheet.classList.contains('is-open')); });
    document.querySelectorAll('[data-filters-close]').forEach(function (element) {
        element.addEventListener('click', function () { toggle(false); });
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') { toggle(false); }
    });
}());
</script>

<?php
fe_stop();