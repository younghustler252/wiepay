<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = OrderModule_admin();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$paidShare = $stats['orders'] > 0 ? (int) round($stats['paid'] / $stats['orders'] * 100) : 0;
$fulfilTabs = $fulfillmentTabs;
foreach ($fulfilTabs as $i => $tab) {
    $fulfilTabs[$i]['count'] = $tab['key'] === '' ? $stats['orders'] : (int) ($stats['fulfillment'][$tab['key']] ?? 0);
    $fulfilTabs[$i]['href'] = url($tab['href']);
}
$payTabs = $paymentTabs;
foreach ($payTabs as $i => $tab) {
    $payTabs[$i]['href'] = url($tab['href']);
}
$activeStatus = ''; $activeFulfillment = '';
foreach ($paymentTabs as $tab) { if ($tab['active']) { $activeStatus = $tab['key']; } }
foreach ($fulfillmentTabs as $tab) { if ($tab['active']) { $activeFulfillment = $tab['key']; } }
?>
<?php load_template('components/page_header', [
    'title' => 'Orders',
    'subtitle' => 'Assign paid orders to an agent and a dispatcher, then move fulfilment along.',
], ''); ?>

<?php if (!$isTeam): ?>
<div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
    <?php load_template('components/kpi_card', ['icon' => 'fa-naira-sign', 'label' => 'Paid revenue', 'value' => preg_replace('/\.00$/', '', format_money((float) $stats['revenue'])), 'note' => $stats['paid'] . ' paid order' . ($stats['paid'] === 1 ? '' : 's'), 'tone' => 'success'], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-bag-shopping', 'label' => 'All orders', 'value' => (string) $stats['orders'], 'note' => $paidShare . '% paid', 'progress' => $paidShare], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-user-plus', 'label' => 'Needs assigning', 'value' => (string) $stats['toAssign'], 'note' => $stats['toAssign'] > 0 ? 'Paid, waiting for a team' : 'All caught up', 'tone' => $stats['toAssign'] > 0 ? 'warning' : 'default', 'href' => url('/admin/orders?status=paid&fulfillment=unassigned')], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-truck-fast', 'label' => 'Out for delivery', 'value' => (string) $stats['inTransit'], 'note' => $stats['delivered'] . ' delivered so far', 'tone' => 'info', 'href' => url('/admin/orders?fulfillment=out_for_delivery')], ''); ?>
</div>
<?php endif; ?>

<?php if ($isTeam || can('orders.assign')): ?>
    <div class="mb-3 flex items-center gap-2">
        <a class="chip <?php echo $mine ? '' : 'active'; ?>" href="<?php echo url('/admin/orders'); ?>">All orders</a>
        <a class="chip <?php echo $mine ? 'active' : ''; ?>" href="<?php echo url('/admin/orders?mine=1'); ?>"><i class="fas fa-user text-xs" aria-hidden="true"></i> Assigned to me</a>
    </div>
<?php endif; ?>

<section class="card-flush mb-5">
    <div class="flex flex-col gap-3 p-4 sm:p-5 lg:flex-row lg:items-center lg:justify-between">
        <form class="relative w-full lg:max-w-sm" method="GET" action="<?php echo url('/admin/orders'); ?>" role="search">
            <?php if ($mine): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
            <?php if ($activeStatus !== ''): ?><input type="hidden" name="status" value="<?php echo htmlspecialchars($activeStatus); ?>"><?php endif; ?>
            <?php if ($activeFulfillment !== ''): ?><input type="hidden" name="fulfillment" value="<?php echo htmlspecialchars($activeFulfillment); ?>"><?php endif; ?>
            <i class="fas fa-magnifying-glass pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-muted-foreground" aria-hidden="true"></i>
            <input class="input pl-11" type="search" name="q" value="<?php echo htmlspecialchars($search); ?>"
                   placeholder="Search reference, name or email" aria-label="Search orders">
        </form>
        <?php load_template('components/segmented', ['items' => $payTabs, 'aria' => 'Payment status'], ''); ?>
    </div>
    <div class="px-4 sm:px-5">
        <?php load_template('components/segmented', ['items' => $fulfilTabs, 'variant' => 'tabs', 'aria' => 'Fulfilment status'], ''); ?>
    </div>

    <?php if (empty($orders)): ?>
        <?php load_template('components/empty_state', [
            'icon' => 'fa-bag-shopping',
            'title' => $search !== '' ? 'No orders match "' . $search . '"' : 'No orders here',
            'text' => 'Try another filter, or clear the search.',
        ], ''); ?>
    <?php else: ?>
        <div class="divide-y">
            <?php foreach ($orders as $row): ?>
                <?php load_template('components/admin_order_row', ['row' => $row], ''); ?>
            <?php endforeach; ?>
        </div>
        <p class="m-0 border-t px-5 py-3 text-xs text-muted-foreground">Showing the latest <?php echo count($orders); ?> matching order<?php echo count($orders) === 1 ? '' : 's'; ?>.</p>
    <?php endif; ?>
</section>

<?php
admin_stop();
