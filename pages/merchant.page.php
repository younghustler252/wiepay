<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = MerchantModule_dashboard();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php if ($application['status'] != 'approved'): ?>

    <?php
    $statusLook = [
        'pending' => ['icon' => 'fa-hourglass-half', 'tile' => 'bg-warning-soft text-warning-foreground'],
        'rejected' => ['icon' => 'fa-circle-xmark', 'tile' => 'bg-destructive/10 text-destructive'],
        'blacklisted' => ['icon' => 'fa-ban', 'tile' => 'bg-destructive/10 text-destructive'],
    ];
    $look = $statusLook[$application['status']] ?? ['icon' => 'fa-store', 'tile' => 'bg-primary-soft text-primary'];
    ?>
    <div class="mx-auto max-w-3xl">
        <?php load_template('components/page_header', [
            'title' => $application['business_name'],
            'subtitle' => 'Applied ' . $application['created_at'],
            'back_href' => url('/account'),
            'back_label' => 'Back to your account',
        ], ''); ?>

        <section class="card mb-6 flex items-start gap-4">
            <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl text-2xl <?php echo $look['tile']; ?>">
                <i class="fas <?php echo $look['icon']; ?>" aria-hidden="true"></i>
            </span>
            <div class="min-w-0 flex-1">
                <span class="pill <?php echo htmlspecialchars($application['status']); ?>">
                    <?php echo htmlspecialchars($statuses[$application['status']] ?? $application['status']); ?>
                </span>

                <?php if ($application['status'] == 'pending'): ?>
                    <h2 class="mt-3 mb-2 text-lg font-bold text-primary">Your application is with a reviewer</h2>
                    <p class="m-0 text-sm text-muted-foreground">
                        We are checking the documents you sent. You will be able to list products
                        as soon as it is approved.
                    </p>
                <?php elseif ($application['status'] == 'rejected'): ?>
                    <h2 class="mt-3 mb-2 text-lg font-bold text-primary">This application was not approved</h2>
                    <p class="mb-3 text-sm text-muted-foreground">Reason given by the reviewer:</p>
                    <p class="flash error mb-0"><?php echo htmlspecialchars($application['review_note']); ?></p>
                <?php elseif ($application['status'] == 'blacklisted'): ?>
                    <h2 class="mt-3 mb-2 text-lg font-bold text-primary">This merchant account is blacklisted</h2>
                    <p class="mb-3 text-sm text-muted-foreground">
                        Your products are no longer shown to customers and you cannot list new ones.
                        Reason given:
                    </p>
                    <p class="flash error mb-0"><?php echo htmlspecialchars($application['review_note']); ?></p>
                <?php endif; ?>
            </div>
        </section>

        <h2 class="mb-3 text-base font-bold text-primary">What you sent</h2>
        <dl class="card-flush m-0 divide-y text-sm">
            <div class="flex items-start justify-between gap-4 px-4 py-3">
                <dt class="shrink-0 text-muted-foreground">Business</dt>
                <dd class="m-0 break-words text-right font-semibold text-foreground"><?php echo htmlspecialchars($application['business_name']); ?></dd>
            </div>
            <div class="flex items-start justify-between gap-4 px-4 py-3">
                <dt class="shrink-0 text-muted-foreground">Registration</dt>
                <dd class="m-0 break-words text-right font-semibold text-foreground"><?php echo htmlspecialchars($application['registration_number'] ?: '—'); ?></dd>
            </div>
            <div class="flex items-start justify-between gap-4 px-4 py-3">
                <dt class="shrink-0 text-muted-foreground">Address</dt>
                <dd class="m-0 break-words text-right font-semibold text-foreground"><?php echo htmlspecialchars($application['business_address']); ?></dd>
            </div>
            <div class="flex items-start justify-between gap-4 px-4 py-3">
                <dt class="shrink-0 text-muted-foreground">Phone</dt>
                <dd class="m-0 break-words text-right font-semibold text-foreground"><?php echo htmlspecialchars($application['business_phone'] ?: '—'); ?></dd>
            </div>
        </dl>
    </div>
<?php else: ?>
    <?php
    $listings = count($products);
    $units = 0;
    $attention = 0;
    foreach ($products as $row) {
        $units += (int) $row['stock'];
        if ((int) $row['stock'] < 1) {
            $attention++;
        }
        $attention += (int) $row['flagged_count'];
    }
    ?>

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <p class="m-0 flex items-center gap-2 font-mono text-xs uppercase text-muted-foreground">
                <i class="fas fa-store text-secondary" aria-hidden="true"></i> Merchant workspace
            </p>
            <h1 class="mt-2 mb-0 break-words text-3xl font-bold text-primary"><?php echo htmlspecialchars($application['business_name']); ?></h1>
            <p class="mt-2 mb-0 flex flex-wrap items-center gap-x-3 gap-y-2 text-sm text-muted-foreground">
                <span class="pill approved">Approved seller</span>
                <span>You can list products and add up to <?php echo (int) $maxImages; ?> images each.</span>
            </p>
        </div>
        <a class="btn" href="<?php echo url('/merchant/store'); ?>">
            Open merchant POS <i class="fas fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i>
        </a>
    </div>

    <div class="mt-7 grid gap-4 border-y py-5 sm:grid-cols-3">
        <?php load_template('components/metric', [
            'icon' => 'fa-box-open',
            'label' => 'Listings',
            'value' => (string) $listings,
            'hint' => 'In your catalogue',
        ], ''); ?>
        <?php load_template('components/metric', [
            'icon' => 'fa-boxes-stacked',
            'label' => 'Units in stock',
            'value' => number_format($units),
            'hint' => 'Across all listings',
        ], ''); ?>
        <?php load_template('components/metric', [
            'icon' => 'fa-triangle-exclamation',
            'label' => 'Needs attention',
            'value' => (string) $attention,
            'hint' => 'Out of stock or flagged images',
            'tone' => $attention > 0 ? 'warning' : 'default',
        ], ''); ?>
    </div>

    <section class="mt-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="m-0 text-xl font-bold text-primary">Your products</h2>
            <div class="flex flex-wrap items-center gap-2">
                <a class="btn btn-ghost" href="<?php echo url('/merchant/products/import'); ?>">
                    <i class="fas fa-file-csv" aria-hidden="true"></i> Import CSV
                </a>
                <a class="btn btn-accent" href="<?php echo url('/merchant/products/new'); ?>">
                    <i class="fas fa-plus" aria-hidden="true"></i> Add a product
                </a>
            </div>
        </div>

        <?php if (empty($products)): ?>
            <div class="mt-4">
                <?php load_template('components/empty_state', [
                    'icon' => 'fa-box-open',
                    'title' => 'Nothing listed yet',
                    'text' => 'List your first product to start selling.',
                    'action_label' => 'List a new product',
                    'action_href' => url('/merchant/products/new'),
                ], ''); ?>
            </div>
        <?php else: ?>
            <ul class="m-0 mt-4 list-none divide-y border-y p-0">
                <?php foreach ($products as $product): ?>
                    <?php $editUrl = url('/merchant/products/edit?id=' . (int) $product['id']); ?>
                    <li class="flex items-start gap-3 py-4 sm:gap-4">
                        <?php $thumb = $images[(int) $product['id']] ?? null; ?>
                        <?php if ($thumb !== null): ?>
                            <img class="size-14 shrink-0 rounded-xl bg-muted object-cover"
                                 src="<?php echo url('/media/product-image?id=' . (int) $thumb['id']); ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <span class="grid size-14 shrink-0 place-items-center rounded-xl bg-muted text-muted-foreground">
                                <i class="fas fa-box" aria-hidden="true"></i>
                            </span>
                        <?php endif; ?>

                        <div class="min-w-0 flex-1">
                            <a class="block truncate font-semibold text-foreground hover:text-primary" href="<?php echo $editUrl; ?>">
                                <?php echo htmlspecialchars($product['name']); ?>
                            </a>
                            <p class="mt-1 mb-0 text-xs text-muted-foreground">
                                <?php echo htmlspecialchars($product['category_name'] ?? '—'); ?> &middot; <?php echo (int) $product['stock']; ?> in stock
                            </p>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <span class="pill <?php echo htmlspecialchars($product['status']); ?>"><?php echo htmlspecialchars($product['status']); ?></span>
                                <a class="text-xs font-semibold text-primary hover:underline"
                                   href="<?php echo url('/merchant/products/images?id=' . (int) $product['id']); ?>">
                                    <?php echo (int) $product['image_count']; ?> of <?php echo (int) $maxImages; ?> images
                                </a>
                                <?php if ((int) $product['flagged_count'] > 0): ?>
                                    <span class="pill flagged"><?php echo (int) $product['flagged_count']; ?> flagged</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="shrink-0 text-right">
                            <p class="m-0 font-semibold text-foreground amount"><?php echo format_money((float) $product['price']); ?></p>
                            <span class="mt-1 block text-xs text-muted-foreground">per item</span>
                            <a class="btn btn-ghost btn-sm mt-2" href="<?php echo $editUrl; ?>">Edit</a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="mt-9 flex flex-wrap items-center justify-between gap-3 border-t pt-6">
        <div class="min-w-0">
            <h2 class="m-0 text-base font-bold text-primary">Settlements</h2>
            <p class="mt-1 mb-0 text-sm text-muted-foreground">Track what has been paid out for your orders.</p>
        </div>
        <a class="btn btn-ghost" href="<?php echo url('/merchant/settlements'); ?>">
            View settlements <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
        </a>
    </section>
<?php endif; ?>

<?php
fe_stop();