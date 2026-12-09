<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = MerchantModule_importForm();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php load_template('components/page_header', [
    'title' => 'Import products from CSV',
    'subtitle' => 'Download the template, fill one product per row, then upload. Up to ' . (int) $maxRows . ' rows.',
    'back_href' => url('/merchant'),
    'back_label' => 'Back to your products',
], ''); ?>

<div class="grid grid-cols-1 items-start gap-4 lg:grid-cols-2 lg:gap-6">
    <section class="card">
        <?php load_template('components/card_title', [
            'icon' => 'fa-file-csv',
            'title' => '1. Template',
            'subtitle' => 'Start from the file below so the columns match',
        ], ''); ?>

        <p class="mb-2 text-sm text-muted-foreground">Headers must be exactly:</p>
        <div class="mb-5 flex flex-wrap gap-2">
            <?php foreach ($headers as $header): ?>
                <code class="rounded-lg bg-muted px-2.5 py-1 text-xs font-semibold text-foreground"><?php echo htmlspecialchars($header); ?></code>
            <?php endforeach; ?>
        </div>

        <a class="btn btn-ghost btn-block sm:w-auto" href="<?php echo url('/merchant/products/import/template'); ?>">
            <i class="fas fa-download" aria-hidden="true"></i> Download CSV template
        </a>

        <?php if (!empty($categories)): ?>
            <h3 class="mt-6 mb-2 text-sm font-bold text-primary">Category slugs you can use</h3>
            <p class="mb-3 text-xs text-muted-foreground">Category must match an existing slug.</p>
            <ul class="m-0 list-none divide-y rounded-xl border p-0 text-sm">
                <?php foreach ($categories as $category): ?>
                    <li class="flex items-center justify-between gap-3 px-3 py-2.5">
                        <code class="rounded-md bg-muted px-2 py-0.5 text-xs font-semibold"><?php echo htmlspecialchars($category['slug']); ?></code>
                        <span class="truncate text-muted-foreground"><?php echo htmlspecialchars($category['name']); ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <form class="card" method="POST" action="<?php echo url('/merchant/products/import/upload'); ?>"
          enctype="multipart/form-data">
        <?php csrf_field(); ?>

        <?php load_template('components/card_title', [
            'icon' => 'fa-file-import',
            'title' => '2. Upload',
            'subtitle' => 'Rows that fail are reported, the rest are listed',
        ], ''); ?>

        <div class="field">
            <label class="label" for="csv">CSV file</label>
            <input class="input" id="csv" type="file" name="csv" accept=".csv,text/csv" required>
        </div>

        <button class="btn btn-block sm:w-auto" type="submit">
            <i class="fas fa-file-import" aria-hidden="true"></i> Import products
        </button>
    </form>
</div>

<?php
fe_stop();