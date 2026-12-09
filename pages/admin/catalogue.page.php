<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = CatalogueModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);

$images = empty($products) ? [] : ProductImage_primaryForProducts(array_map('intval', array_column($products, 'id')));
?>
<?php load_template('components/page_header', [
    'title' => 'Platform catalogue',
    'subtitle' => 'Products the platform sells itself. They carry no merchant, so customers see the platform\'s own name against them.',
], ''); ?>

<div class="mb-6 flex flex-wrap gap-3">
    <a class="btn btn-accent" href="<?php echo url('/admin/catalogue/new'); ?>">
        <i class="fas fa-plus" aria-hidden="true"></i> New product
    </a>
    <a class="btn btn-ghost" href="<?php echo url('/admin/catalogue/import'); ?>">
        <i class="fas fa-file-csv" aria-hidden="true"></i> Import CSV
    </a>
</div>

<?php if (empty($products)): ?>
    <?php load_template('components/empty_state', [
        'icon' => 'fa-box-open',
        'title' => 'Nothing listed yet',
        'text' => 'Add a product or import a CSV to start the platform catalogue.',
    ], ''); ?>
<?php else: ?>
    <div class="table-wrap">
        <table class="table admin-table rtable min-w-full md:min-w-[44rem]">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Status</th>
                    <th>Images</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <?php $image = $images[(int) $product['id']] ?? null; ?>
                    <?php $editUrl = url('/admin/catalogue/edit?id=' . (int) $product['id']); ?>
                    <tr>
                        <td>
                            <a class="flex items-center gap-3 text-foreground hover:no-underline" href="<?php echo $editUrl; ?>">
                                <?php if (!empty($image['id'])): ?>
                                    <img class="size-12 shrink-0 rounded-xl bg-muted object-cover"
                                         src="<?php echo url('/media/product-image?id=' . (int) $image['id']); ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-muted text-muted-foreground">
                                        <i class="fas fa-box" aria-hidden="true"></i>
                                    </span>
                                <?php endif; ?>
                                <span class="min-w-0">
                                    <span class="block truncate font-semibold"><?php echo htmlspecialchars($product['name']); ?></span>
                                    <span class="block truncate text-xs font-normal text-muted-foreground"><?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorised'); ?></span>
                                </span>
                            </a>
                        </td>
                        <td data-label="Price" class="font-semibold"><?php echo format_money((float) $product['price']); ?></td>
                        <td data-label="Stock" class="muted"><?php echo (int) $product['stock']; ?></td>
                        <td data-label="Status">
                            <span class="pill <?php echo htmlspecialchars($product['status']); ?>">
                                <?php echo $product['status'] == 'published' ? 'Published' : 'Hidden'; ?>
                            </span>
                        </td>
                        <td data-label="Images">
                            <a class="text-primary hover:underline" href="<?php echo url('/admin/catalogue/images?id=' . (int) $product['id']); ?>">
                                <?php echo (int) $product['image_count']; ?> of <?php echo (int) $maxImages; ?>
                            </a>
                            <?php if ((int) $product['flagged_count'] > 0): ?>
                                <span class="pill flagged ml-1"><?php echo (int) $product['flagged_count']; ?> flagged</span>
                            <?php endif; ?>
                        </td>
                        <td class="row-actions text-right">
                            <a class="btn btn-sm btn-ghost" href="<?php echo $editUrl; ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php
admin_stop();
