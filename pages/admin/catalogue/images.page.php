<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = CatalogueModule_images();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php load_template('components/page_header', [
    'title' => $product['name'],
    'subtitle' => count($images) . ' of ' . (int) $maxImages . ' images used. ' . ($remaining > 0 ? 'You can add ' . (int) $remaining . ' more.' : 'At the limit: remove one to add another.'),
    'back_href' => url('/admin/catalogue/edit?id=' . (int) $product['id']),
    'back_label' => 'Product details',
], ''); ?>

<div class="mb-5 h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
    <span class="block h-full rounded-full bg-secondary" style="width: <?php echo $maxImages > 0 ? (int) round(count($images) / $maxImages * 100) : 0; ?>%"></span>
</div>

<div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 lg:gap-4">
    <?php foreach ($images as $i => $image): ?>
        <?php $flagged = $image['status'] == 'flagged'; ?>
        <article class="card-flush flex flex-col overflow-hidden <?php echo $flagged ? 'ring-2 ring-destructive/40' : ''; ?>">
            <div class="relative">
                <img class="aspect-square w-full bg-muted object-cover <?php echo $flagged ? 'opacity-60' : ''; ?>"
                     src="<?php echo url('/media/product-image?id=' . (int) $image['id']); ?>" alt="<?php echo htmlspecialchars($image['original_name']); ?>" loading="lazy">
                <?php if ($i === 0): ?><span class="glass-chip absolute left-2 top-2">Cover</span><?php endif; ?>
                <?php if ($flagged): ?><span class="pill flagged absolute right-2 top-2 shadow-sm">Hidden</span><?php endif; ?>
            </div>
            <div class="flex flex-1 flex-col gap-2 p-3">
                <?php if ($flagged): ?><p class="m-0 text-xs text-muted-foreground"><?php echo htmlspecialchars($image['flag_reason']); ?></p><?php endif; ?>
                <form method="POST" action="<?php echo url('/admin/catalogue/images/delete'); ?>" class="mt-auto">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="id" value="<?php echo (int) $image['id']; ?>">
                    <button class="btn btn-sm btn-ghost btn-block" type="submit"><i class="far fa-trash-can text-xs" aria-hidden="true"></i> Remove</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>

    <?php if ($remaining > 0): ?>
        <form class="flex" method="POST" action="<?php echo url('/admin/catalogue/images/upload'); ?>" enctype="multipart/form-data">
            <?php csrf_field(); ?>
            <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
            <label class="flex min-h-48 w-full cursor-pointer flex-col items-center justify-center gap-2 rounded-2xl border-2 border-dashed bg-card p-4 text-center text-muted-foreground transition-colors hover:border-primary hover:text-primary" for="image">
                <span class="grid size-11 place-items-center rounded-full bg-primary-soft text-primary"><i class="fas fa-arrow-up-from-bracket" aria-hidden="true"></i></span>
                <span class="text-sm font-semibold">Add an image</span>
                <span class="text-xs" id="image-name">JPEG, PNG, WebP or GIF</span>
                <input class="sr-only" id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" required
                       onchange="document.getElementById('image-name').textContent = this.files[0] ? this.files[0].name : ''; this.form.requestSubmit();">
            </label>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($images) && $remaining <= 0): ?>
    <?php load_template('components/empty_state', ['icon' => 'fa-image', 'title' => 'No images', 'text' => 'Customers see a placeholder until you add one.'], ''); ?>
<?php endif; ?>

<?php
admin_stop();
