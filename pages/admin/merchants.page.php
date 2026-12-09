<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = BackOfficeModule_merchants();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);

$total = array_sum($counts);
$tabs = [['label' => 'All', 'href' => url('/admin/merchants'), 'active' => $status === '', 'count' => $total]];
foreach ($statuses as $key => $label) {
    $tabs[] = ['label' => $label, 'href' => url('/admin/merchants?status=' . urlencode($key)), 'active' => $status == $key, 'count' => (int) $counts[$key]];
}
?>
<?php load_template('components/page_header', [
    'title' => 'KYC applications',
    'subtitle' => 'Nobody sells here until an application on this list is approved.',
], ''); ?>

<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
    <?php load_template('components/kpi_card', ['icon' => 'fa-hourglass-half', 'label' => 'Awaiting review', 'value' => (string) (int) ($counts['pending'] ?? 0), 'note' => ($counts['pending'] ?? 0) > 0 ? 'Decide these first' : 'Nothing waiting', 'tone' => ($counts['pending'] ?? 0) > 0 ? 'warning' : 'default', 'href' => url('/admin/merchants?status=pending')], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-store', 'label' => 'Approved', 'value' => (string) (int) ($counts['approved'] ?? 0), 'note' => 'Selling now', 'tone' => 'success', 'progress' => $total > 0 ? (int) round(($counts['approved'] ?? 0) / $total * 100) : 0], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-circle-xmark', 'label' => 'Rejected', 'value' => (string) (int) ($counts['rejected'] ?? 0), 'note' => 'Can apply again'], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-ban', 'label' => 'Blacklisted', 'value' => (string) (int) ($counts['blacklisted'] ?? 0), 'note' => 'Products hidden', 'tone' => ($counts['blacklisted'] ?? 0) > 0 ? 'danger' : 'default'], ''); ?>
</div>

<section class="card-flush">
    <div class="px-4 pt-1 sm:px-5">
        <?php load_template('components/segmented', ['items' => $tabs, 'variant' => 'tabs', 'aria' => 'Application status'], ''); ?>
    </div>
    <?php if (empty($merchants)): ?>
        <?php load_template('components/empty_state', ['icon' => 'fa-id-card', 'title' => 'No applications here', 'text' => 'Try another status.'], ''); ?>
    <?php else: ?>
        <div class="divide-y">
            <?php foreach ($merchants as $merchant): ?>
                <?php load_template('components/admin_merchant_row', ['merchant' => $merchant, 'statuses' => $statuses], ''); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php
admin_stop();
