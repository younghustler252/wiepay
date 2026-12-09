<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = ModerationModule_images();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$all = (int) $counts['visible'] + (int) $counts['flagged'];
$tabs = [
    ['label' => 'All', 'href' => url('/admin/images'), 'active' => $status === '', 'count' => $all],
    ['label' => 'Visible', 'href' => url('/admin/images?status=visible'), 'active' => $status == 'visible', 'count' => (int) $counts['visible']],
    ['label' => 'Flagged', 'href' => url('/admin/images?status=flagged'), 'active' => $status == 'flagged', 'count' => (int) $counts['flagged']],
];
?>
<?php load_template('components/page_header', [
    'title' => 'Images',
    'subtitle' => 'A flagged image stays on the product for the seller to see, but customers never receive it: not on the page, not by its direct link.',
], ''); ?>

<div class="mb-5 grid grid-cols-2 gap-3 lg:gap-4">
    <?php load_template('components/kpi_card', ['icon' => 'fa-image', 'label' => 'Visible to customers', 'value' => (string) (int) $counts['visible'], 'tone' => 'success', 'progress' => $all > 0 ? (int) round($counts['visible'] / $all * 100) : 0], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-flag', 'label' => 'Flagged', 'value' => (string) (int) $counts['flagged'], 'note' => $counts['flagged'] > 0 ? 'Hidden from customers' : 'Nothing flagged', 'tone' => $counts['flagged'] > 0 ? 'danger' : 'default', 'href' => url('/admin/images?status=flagged')], ''); ?>
</div>

<div class="mb-5"><?php load_template('components/segmented', ['items' => $tabs, 'variant' => 'tabs', 'aria' => 'Image status'], ''); ?></div>

<?php if (empty($images)): ?>
    <?php load_template('components/empty_state', ['icon' => 'fa-image', 'title' => 'No images here', 'text' => 'Try another filter.'], ''); ?>
<?php else: ?>
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 lg:gap-4">
        <?php foreach ($images as $image): ?>
            <?php $flagged = $image['status'] == 'flagged'; ?>
            <article class="card-flush flex flex-col overflow-hidden <?php echo $flagged ? 'ring-2 ring-destructive/40' : ''; ?>">
                <div class="relative">
                    <img class="aspect-square w-full bg-muted object-cover <?php echo $flagged ? 'opacity-60' : ''; ?>"
                         src="<?php echo url('/media/product-image?id=' . (int) $image['id']); ?>"
                         alt="<?php echo htmlspecialchars($image['original_name']); ?>" loading="lazy">
                    <?php if ($flagged): ?>
                        <span class="pill flagged absolute left-2 top-2 shadow-sm"><i class="fas fa-flag mr-1" aria-hidden="true"></i>Flagged</span>
                    <?php endif; ?>
                </div>
                <div class="flex flex-1 flex-col gap-2 p-3">
                    <div class="min-w-0">
                        <a class="block truncate text-sm font-semibold text-foreground" href="<?php echo url('/product?slug=' . urlencode($image['product_slug'])); ?>"><?php echo htmlspecialchars($image['product_name']); ?></a>
                        <span class="block truncate text-xs text-muted-foreground"><?php echo htmlspecialchars($image['merchant_name'] ?? 'Platform'); ?></span>
                    </div>

                    <?php if ($flagged): ?>
                        <p class="m-0 text-xs text-muted-foreground"><?php echo htmlspecialchars($image['flag_reason']); ?></p>
                        <form method="POST" action="<?php echo url('/admin/images/clear'); ?>" class="mt-auto">
                            <?php csrf_field(); ?>
                            <input type="hidden" name="id" value="<?php echo (int) $image['id']; ?>">
                            <button class="btn btn-sm btn-ghost btn-block" type="submit">Clear flag</button>
                        </form>
                    <?php else: ?>
                        <details class="group mt-auto">
                            <summary class="btn btn-sm btn-ghost btn-block cursor-pointer list-none [&::-webkit-details-marker]:hidden"><i class="far fa-flag" aria-hidden="true"></i> Flag</summary>
                            <form method="POST" action="<?php echo url('/admin/images/flag'); ?>" class="mt-2">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="id" value="<?php echo (int) $image['id']; ?>">
                                <label class="sr-only" for="reason-<?php echo (int) $image['id']; ?>">Reason</label>
                                <input class="input mb-2 text-sm" id="reason-<?php echo (int) $image['id']; ?>" type="text" name="reason" placeholder="Reason, e.g. not the product" required>
                                <button class="btn btn-sm btn-danger btn-block" type="submit">Flag as inappropriate</button>
                            </form>
                        </details>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
admin_stop();
