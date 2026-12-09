<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = ModerationModule_products();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$images = empty($products) ? [] : ProductImage_primaryForProducts(array_map('intval', array_column($products, 'id')));
$statusLink = function (string $key) use ($search) {
    return url('/admin/products?' . http_build_query(array_filter(['q' => $search, 'status' => $key], 'strlen')));
};
?>
<?php load_template('components/page_header', [
    'title' => 'Products',
    'subtitle' => 'Everything listed, including what customers cannot currently see.',
], ''); ?>

<form class="mb-3" method="GET" action="<?php echo url('/admin/products'); ?>" role="search">
    <input type="hidden" name="status" value="<?php echo htmlspecialchars($status); ?>">
    <div class="relative">
        <i class="fas fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-muted-foreground" aria-hidden="true"></i>
        <input class="input pl-11" type="search" name="q" placeholder="Search products by name" aria-label="Search products by name"
               value="<?php echo htmlspecialchars($search); ?>">
    </div>
</form>
<div class="mb-5 flex items-center gap-2 overflow-x-auto no-scrollbar">
    <a class="chip shrink-0 <?php echo $status == '' ? 'active' : ''; ?>" href="<?php echo $statusLink(''); ?>">All</a>
    <?php foreach ($statuses as $key => $label): ?>
        <a class="chip shrink-0 <?php echo $status == $key ? 'active' : ''; ?>" href="<?php echo $statusLink($key); ?>"><?php echo htmlspecialchars($label); ?></a>
    <?php endforeach; ?>
</div>

<?php if (empty($products)): ?>
    <div class="card"><p class="m-0">No products match that filter.</p></div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table admin-table rtable min-w-full md:min-w-[44rem]">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Seller</th>
                    <th>Price</th>
                    <th>Status</th>
                    <th>Public</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <?php $blacklisted = $product['merchant_id'] !== null && $product['merchant_status'] != 'approved'; ?>
                    <?php $public = $product['status'] == 'published' && !$blacklisted; ?>
                    <tr>
                        <?php $image = $images[(int) $product['id']] ?? null; ?>
                        <td>
                            <div class="flex items-center gap-3">
                                <?php if (!empty($image['id'])): ?>
                                    <img class="size-12 shrink-0 rounded-xl bg-muted object-cover"
                                         src="<?php echo url('/media/product-image?id=' . (int) $image['id']); ?>" alt="" loading="lazy">
                                <?php else: ?>
                                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-muted text-muted-foreground"><i class="fas fa-box" aria-hidden="true"></i></span>
                                <?php endif; ?>
                                <span class="min-w-0">
                                    <span class="block truncate font-semibold"><?php echo htmlspecialchars($product['name']); ?></span>
                                    <span class="block truncate text-xs font-normal text-muted-foreground"><?php echo htmlspecialchars($product['category_name'] ?? '—'); ?></span>
                                </span>
                            </div>
                        </td>
                        <td data-label="Seller" class="muted">
                            <?php echo htmlspecialchars($product['merchant_name'] ?? 'Platform'); ?>
                            <?php if ($product['merchant_id'] !== null): ?>
                                <span class="pill <?php echo htmlspecialchars($product['merchant_status']); ?> ml-1"><?php echo htmlspecialchars($product['merchant_status']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Price" class="font-semibold"><?php echo format_money((float) $product['price']); ?></td>
                        <td data-label="Status">
                            <span class="pill <?php echo htmlspecialchars($product['status']); ?>"><?php echo htmlspecialchars($product['status']); ?></span>
                        </td>
                        <td data-label="Public">
                            <span class="pill <?php echo $public ? 'approved' : 'blacklisted'; ?>"><?php echo $public ? 'Yes' : 'No'; ?></span>
                            <?php if ($blacklisted): ?><span class="muted text-xs ml-1">seller not approved</span><?php endif; ?>
                        </td>
                        <td class="row-actions text-right">
                            <form method="POST" action="<?php echo url('/admin/products/status'); ?>">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo (int) $product['id']; ?>">
                                <input type="hidden" name="status" value="<?php echo $product['status'] == 'published' ? 'unpublished' : 'published'; ?>">
                                <button class="btn btn-sm btn-ghost" type="submit">
                                    <?php echo $product['status'] == 'published' ? 'Hide' : 'Publish'; ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php
admin_stop();
