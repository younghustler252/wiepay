<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = ReviewModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$tabs = [['label' => 'All', 'href' => url('/admin/reviews'), 'active' => $status === '', 'count' => (int) $counts['published'] + (int) $counts['hidden']]];
foreach ($statuses as $key => $label) {
    $tabs[] = ['label' => $label, 'href' => url('/admin/reviews?status=' . urlencode($key)), 'active' => $status == $key, 'count' => (int) ($counts[$key] ?? 0)];
}
?>
<?php load_template('components/page_header', [
    'title' => 'Reviews',
    'subtitle' => 'Everything customers have written, including what the storefront no longer shows. A hidden review stops counting towards the average.',
], ''); ?>

<div class="mb-5 grid grid-cols-2 gap-3 lg:gap-4">
    <?php load_template('components/kpi_card', ['icon' => 'fa-star', 'label' => 'Published', 'value' => (string) (int) $counts['published'], 'tone' => 'success'], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-eye-slash', 'label' => 'Hidden', 'value' => (string) (int) $counts['hidden'], 'tone' => $counts['hidden'] > 0 ? 'warning' : 'default', 'href' => url('/admin/reviews?status=hidden')], ''); ?>
</div>

<section class="card-flush">
    <div class="px-4 pt-1 sm:px-5"><?php load_template('components/segmented', ['items' => $tabs, 'variant' => 'tabs', 'aria' => 'Review status'], ''); ?></div>
    <?php if (empty($reviews)): ?>
        <?php load_template('components/empty_state', ['icon' => 'fa-star', 'title' => 'No reviews here', 'text' => 'Try another filter.'], ''); ?>
    <?php else: ?>
        <ul class="m-0 list-none divide-y p-0">
            <?php foreach ($reviews as $review): ?>
                <?php $live = $review['status'] == 'published'; $author = $review['author_name'] ?? 'Deleted account'; ?>
                <li class="flex gap-3 px-4 py-4 sm:px-5 <?php echo $live ? '' : 'bg-muted/40'; ?>">
                    <?php load_template('components/avatar', ['name' => $author, 'size' => 'md'], ''); ?>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <strong class="text-sm"><?php echo htmlspecialchars($author); ?></strong>
                            <?php load_template('components/stars', ['average' => (float) $review['rating'], 'reviews' => 1, 'count' => false], ''); ?>
                            <span class="pill <?php echo $live ? 'published' : 'hidden'; ?>"><?php echo htmlspecialchars($statuses[$review['status']] ?? $review['status']); ?></span>
                        </div>
                        <p class="mb-0 mt-1 text-sm <?php echo $live ? 'text-foreground' : 'text-muted-foreground'; ?>"><?php echo htmlspecialchars($review['body']); ?></p>
                        <p class="mb-0 mt-1.5 text-xs text-muted-foreground">
                            on <a href="<?php echo url('/product?slug=' . urlencode($review['product_slug'])); ?>"><?php echo htmlspecialchars($review['product_name']); ?></a>
                            &middot; <?php echo htmlspecialchars(date('j M Y', strtotime($review['created_at']))); ?>
                        </p>
                    </div>
                    <form method="POST" action="<?php echo url('/admin/reviews/status'); ?>" class="shrink-0 self-start">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="id" value="<?php echo (int) $review['id']; ?>">
                        <input type="hidden" name="status" value="<?php echo $live ? 'hidden' : 'published'; ?>">
                        <button class="btn btn-sm btn-ghost" type="submit"><?php echo $live ? 'Hide' : 'Restore'; ?></button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php
admin_stop();
