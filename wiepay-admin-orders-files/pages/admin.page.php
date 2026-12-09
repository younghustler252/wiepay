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
    'title' => 'Overview',
    'subtitle' => date('l, j F'),
], ''); ?>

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
            <div class="card-flush overflow-x-auto">
                <table class="table admin-table min-w-full">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Who</th>
                            <th>Action</th>
                            <th>Subject</th>
                            <th>Note</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($log as $entry): ?>
                            <tr>
                                <td class="muted whitespace-nowrap"><?php echo htmlspecialchars($entry['created_at']); ?></td>
                                <td><?php echo htmlspecialchars($entry['admin_name'] ?? 'system'); ?></td>
                                <td><span class="pill"><?php echo htmlspecialchars($entry['action']); ?></span></td>
                                <td class="muted whitespace-nowrap">
                                    <?php echo htmlspecialchars($entry['subject_type']); ?>
                                    #<?php echo (int) $entry['subject_id']; ?>
                                </td>
                                <td class="muted"><?php echo htmlspecialchars($entry['note']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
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

<?php
admin_stop();
