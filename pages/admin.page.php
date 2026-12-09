<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = BackOfficeModule_dashboard();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$attention = [];
if ((int) $merchantCounts['pending'] > 0 && can('merchants.view')) {
    $attention[] = ['icon' => 'fa-id-card', 'count' => (int) $merchantCounts['pending'], 'text' => 'merchant application' . ((int) $merchantCounts['pending'] === 1 ? '' : 's') . ' waiting for review', 'href' => url('/admin/merchants?status=pending'), 'cta' => 'Review'];
}
if ((int) $imageCounts['flagged'] > 0 && can('images.moderate')) {
    $attention[] = ['icon' => 'fa-flag', 'count' => (int) $imageCounts['flagged'], 'text' => 'flagged product image' . ((int) $imageCounts['flagged'] === 1 ? '' : 's'), 'href' => url('/admin/images?status=flagged'), 'cta' => 'Open'];
}
if ((int) $hiddenByBlacklist > 0) {
    $attention[] = ['icon' => 'fa-eye-slash', 'count' => (int) $hiddenByBlacklist, 'text' => 'product' . ((int) $hiddenByBlacklist === 1 ? '' : 's') . ' hidden because the seller is blacklisted', 'href' => '', 'cta' => ''];
}
?>

<?php load_template('components/page_header', [
    'title' => $isTeam ? 'Hello, ' . explode(' ', trim($myName))[0] : 'Overview',
    'subtitle' => date('l, j F') . ($isTeam ? ' · your orders for today' : ''),
], ''); ?>

<?php if ($isTeam): ?>
    <section class="mb-8">
        <?php load_template('components/section_header', ['title' => 'Your queue'], ''); ?>
        <?php if (empty($queue)): ?>
            <?php load_template('components/empty_state', ['icon' => 'fa-mug-hot', 'title' => 'You are all caught up', 'text' => 'Orders assigned to you appear here, oldest first.'], ''); ?>
        <?php else: ?>
            <div class="card-flush divide-y">
                <?php foreach ($queue as $row): ?>
                    <?php load_template('components/admin_order_row', ['row' => $row], ''); ?>
                <?php endforeach; ?>
            </div>
            <p class="mt-3 mb-0 text-sm"><a class="action-link" href="<?php echo url('/admin/orders?mine=1'); ?>">See all my orders <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i></a></p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<?php if (!$isTeam): ?>
<div class="mb-8 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
    <?php load_template('components/kpi_card', ['icon' => 'fa-id-card', 'label' => 'Awaiting review', 'value' => (string) (int) $merchantCounts['pending'], 'note' => 'Merchant applications', 'tone' => (int) $merchantCounts['pending'] > 0 ? 'warning' : 'default', 'href' => url('/admin/merchants?status=pending')], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-store', 'label' => 'Approved merchants', 'value' => (string) (int) $merchantCounts['approved'], 'note' => 'Selling now', 'tone' => 'success'], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-flag', 'label' => 'Flagged images', 'value' => (string) (int) $imageCounts['flagged'], 'note' => 'Need a decision', 'tone' => (int) $imageCounts['flagged'] > 0 ? 'danger' : 'default', 'href' => url('/admin/images?status=flagged')], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-eye-slash', 'label' => 'Hidden products', 'value' => (string) (int) $unpublished, 'note' => 'Taken off sale by moderation', 'tone' => 'info'], ''); ?>
</div>

<div class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_22rem]">
    <section class="min-w-0">
        <?php load_template('components/section_header', ['title' => 'Recent decisions'], ''); ?>
        <?php if (empty($log)): ?>
            <?php load_template('components/empty_state', [
                'icon' => 'fa-clipboard-check',
                'title' => 'No decisions yet',
                'text' => 'Approvals, rejections and moderation actions will be listed here.',
            ], ''); ?>
        <?php else: ?>
            <ul class="card-flush m-0 list-none divide-y p-0">
                <?php foreach ($log as $entry): ?>
                    <li class="flex items-start gap-3 px-4 py-3.5 sm:px-5">
                        <?php load_template('components/avatar', ['name' => $entry['admin_name'] ?? 'System', 'size' => 'md'], ''); ?>
                        <div class="min-w-0 flex-1">
                            <p class="m-0 text-sm">
                                <strong><?php echo htmlspecialchars($entry['admin_name'] ?? 'System'); ?></strong>
                                <span class="pill mx-1"><?php echo htmlspecialchars($entry['action']); ?></span>
                                <span class="text-muted-foreground"><?php echo htmlspecialchars($entry['subject_type']); ?> #<?php echo (int) $entry['subject_id']; ?></span>
                            </p>
                            <?php if (!empty($entry['note'])): ?>
                                <p class="mt-0.5 mb-0 text-sm text-muted-foreground"><?php echo htmlspecialchars($entry['note']); ?></p>
                            <?php endif; ?>
                        </div>
                        <time class="shrink-0 text-xs text-muted-foreground" datetime="<?php echo htmlspecialchars($entry['created_at']); ?>">
                            <?php echo htmlspecialchars(date('j M, g:ia', strtotime($entry['created_at']))); ?>
                        </time>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <aside class="min-w-0 xl:sticky xl:top-24" aria-label="Needs attention">
        <?php load_template('components/section_header', ['title' => 'Needs attention'], ''); ?>
        <?php if (empty($attention)): ?>
            <div class="card flex items-center gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-success-soft text-success">
                    <i class="fas fa-check" aria-hidden="true"></i>
                </span>
                <p class="m-0 text-sm text-muted-foreground">Nothing is waiting on you.</p>
            </div>
        <?php else: ?>
            <ul class="card-flush m-0 list-none divide-y p-0">
                <?php foreach ($attention as $row): ?>
                    <li class="flex items-center gap-3 p-4">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-orange-soft text-brand-orange-foreground">
                            <i class="fas <?php echo htmlspecialchars($row['icon']); ?>" aria-hidden="true"></i>
                        </span>
                        <p class="m-0 min-w-0 flex-1 text-sm text-foreground">
                            <strong class="amount"><?php echo $row['count']; ?></strong> <?php echo htmlspecialchars($row['text']); ?>
                        </p>
                        <?php if ($row['href'] !== ''): ?>
                            <a class="action-link shrink-0" href="<?php echo $row['href']; ?>"><?php echo htmlspecialchars($row['cta']); ?></a>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </aside>
</div>

<?php endif; ?>

<?php
admin_stop();
