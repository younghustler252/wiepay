<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = CatalogueModule_importForm();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php load_template('components/page_header', [
    'title' => 'Import products',
    'subtitle' => 'Fill one product per row, up to ' . (int) $maxRows . ' rows. Category must match an existing slug.',
    'back_href' => url('/admin/catalogue'),
    'back_label' => 'Platform catalogue',
], ''); ?>

<div class="grid items-start gap-5 lg:grid-cols-2">
    <section class="card">
        <?php load_template('components/steps', ['steps' => ['Template', 'Upload'], 'current' => 0], ''); ?>
        <h2 class="mb-2 text-base font-bold">1. Get the template</h2>
        <p class="muted mb-4 text-sm">Headers must be exactly: <code class="text-xs"><?php echo htmlspecialchars(implode(', ', $headers)); ?></code></p>
        <a class="btn btn-ghost" href="<?php echo url('/admin/catalogue/import/template'); ?>" data-no-soft><i class="fas fa-download" aria-hidden="true"></i> Download CSV template</a>

        <?php if (!empty($categories)): ?>
            <h3 class="mb-2 mt-6 text-sm font-bold">Category slugs you can use</h3>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($categories as $category): ?>
                    <span class="chip" title="<?php echo htmlspecialchars($category['name']); ?>"><code><?php echo htmlspecialchars($category['slug']); ?></code></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <form class="card" method="POST" action="<?php echo url('/admin/catalogue/import/upload'); ?>" enctype="multipart/form-data">
        <?php csrf_field(); ?>
        <?php load_template('components/steps', ['steps' => ['Template', 'Upload'], 'current' => 1], ''); ?>
        <h2 class="mb-3 text-base font-bold">2. Upload your file</h2>
        <label class="flex cursor-pointer flex-col items-center gap-2 rounded-2xl border-2 border-dashed p-8 text-center text-muted-foreground transition-colors hover:border-primary hover:text-primary" for="csv">
            <span class="grid size-12 place-items-center rounded-full bg-primary-soft text-primary"><i class="fas fa-file-csv" aria-hidden="true"></i></span>
            <span class="text-sm font-semibold" id="csv-name">Choose a CSV file</span>
            <input class="sr-only" id="csv" type="file" name="csv" accept=".csv,text/csv" required
                   onchange="document.getElementById('csv-name').textContent = this.files[0] ? this.files[0].name : 'Choose a CSV file';">
        </label>
        <button class="btn btn-accent btn-block mt-4" type="submit"><i class="fas fa-file-import" aria-hidden="true"></i> Import products</button>
    </form>
</div>

<?php
admin_stop();
