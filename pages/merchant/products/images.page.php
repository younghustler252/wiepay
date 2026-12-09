<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = MerchantModule_images();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php
$used = count($images);
$percent = (int) $maxImages > 0 ? (int) round($used / (int) $maxImages * 100) : 0;
$coverId = null;
foreach ($images as $candidate) {
    if ($candidate['status'] == 'visible') {
        $coverId = (int) $candidate['id'];
        break;
    }
}
?>

<?php load_template('components/page_header', [
    'title' => $product['name'],
    'subtitle' => 'Product images',
    'back_href' => url('/merchant'),
    'back_label' => 'Back to your products',
], ''); ?>

<section class="card mb-8">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="m-0 text-sm font-semibold text-foreground"><?php echo $used; ?> of <?php echo (int) $maxImages; ?> images used</p>
            <p class="mt-1 mb-0 text-sm text-muted-foreground">
                <?php if ($remaining > 0): ?>
                    You can add <?php echo (int) $remaining; ?> more.
                <?php else: ?>
                    This product is at the limit, remove one to add another.
                <?php endif; ?>
            </p>
        </div>
        <a class="action-link" href="<?php echo url('/merchant/products/edit?id=' . (int) $product['id']); ?>">
            <i class="fas fa-pen text-xs" aria-hidden="true"></i> Edit its details
        </a>
    </div>

    <div class="mt-3 h-2 overflow-hidden rounded-full bg-muted" role="progressbar"
         aria-valuenow="<?php echo $percent; ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Images used">
        <div class="h-full rounded-full bg-secondary" style="width:<?php echo $percent; ?>%"></div>
    </div>

    <?php if ($remaining > 0): ?>
        <form class="mt-5 border-t pt-5" method="POST" action="<?php echo url('/merchant/products/images/upload'); ?>"
              enctype="multipart/form-data">
            <?php csrf_field(); ?>
            <input type="hidden" name="product_id" value="<?php echo (int) $product['id']; ?>">
            <div class="field">
                <label class="label" for="image">Add an image</label>
                <input class="input" id="image" type="file" name="image"
                       accept="image/jpeg,image/png,image/webp,image/gif" required>
            </div>
            <button class="btn btn-block sm:w-auto" type="submit">
                <i class="fas fa-upload" aria-hidden="true"></i> Upload image
            </button>
        </form>
    <?php endif; ?>
</section>

<?php load_template('components/section_header', ['title' => 'Images on this product'], ''); ?>

<?php if (empty($images)): ?>
    <?php load_template('components/empty_state', [
        'icon' => 'fa-image',
        'title' => 'No images yet',
        'text' => 'Customers see a placeholder until you add one.',
    ], ''); ?>
<?php else: ?>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
        <?php foreach ($images as $image): ?>
            <article class="card-flush flex flex-col">
                <div class="relative">
                    <img class="aspect-square w-full bg-muted object-cover"
                         src="<?php echo url('/media/product-image?id=' . (int) $image['id']); ?>"
                         alt="<?php echo htmlspecialchars($image['original_name']); ?>" loading="lazy">
                    <?php if ($coverId !== null && (int) $image['id'] === $coverId): ?>
                        <span class="absolute left-2 top-2 rounded-full bg-surface/90 px-2 py-1 text-[11px] font-bold text-foreground backdrop-blur">Cover</span>
                    <?php endif; ?>
                </div>
                <div class="flex flex-1 flex-col gap-2 p-3">
                    <span class="pill <?php echo htmlspecialchars($image['status']); ?> self-start">
                        <?php echo $image['status'] == 'flagged' ? 'Hidden by moderation' : 'Visible'; ?>
                    </span>
                    <?php if ($image['status'] == 'flagged'): ?>
                        <p class="m-0 text-xs text-muted-foreground"><?php echo htmlspecialchars($image['flag_reason']); ?></p>
                    <?php endif; ?>
                    <form class="mt-auto" method="POST" action="<?php echo url('/merchant/products/images/delete'); ?>">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $image['id']; ?>">
                        <button class="btn btn-ghost btn-sm btn-block text-destructive" type="submit">
                            <i class="fas fa-trash-can" aria-hidden="true"></i> Remove
                        </button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
fe_stop();