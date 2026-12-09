<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = CatalogueModule_edit();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php load_template('components/page_header', [
    'title' => $product['name'],
    'subtitle' => 'Sold by the platform itself.',
    'back_href' => url('/admin/catalogue'),
    'back_label' => 'Platform catalogue',
], ''); ?>

<?php if ($product['status'] != 'published'): ?>
    <p class="-mt-2 mb-5 flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
        <span class="pill <?php echo htmlspecialchars($product['status']); ?>"><?php echo htmlspecialchars($statuses[$product['status']] ?? $product['status']); ?></span>
        Saving leaves it hidden. Visibility is changed under <a href="<?php echo url('/admin/products'); ?>">Products</a>.
    </p>
<?php endif; ?>

<div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_18rem]">
    <?php load_template('components/admin_product_form', ['action' => url('/admin/catalogue/update'), 'product' => $product, 'categories' => $categories], ''); ?>

    <aside class="card">
        <h2 class="mb-1 text-base font-bold">Images</h2>
        <p class="muted mb-4 text-sm"><?php echo (int) $imageCount; ?> uploaded so far.</p>
        <a class="btn btn-ghost btn-block" href="<?php echo url('/admin/catalogue/images?id=' . (int) $product['id']); ?>"><i class="fas fa-images" aria-hidden="true"></i> Manage images</a>
    </aside>
</div>

<?php
admin_stop();
