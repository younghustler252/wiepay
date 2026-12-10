<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = SettlementModule_admin();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$holdDays = (float) ($settings['hold_days'] ?? 1);
$holdText = rtrim(rtrim(number_format($holdDays, 2, '.', ''), '0'), '.');
$sum = ['pending' => 0.0, 'settled' => 0.0];
$n = ['pending' => 0, 'settled' => 0];
foreach ($settlements as $row) {
    $sum[$row['status']] = ($sum[$row['status']] ?? 0) + (float) $row['amount'];
    $n[$row['status']] = ($n[$row['status']] ?? 0) + 1;
}
$tabs = [['label' => 'All', 'href' => url('/admin/settlements'), 'active' => $status === '']];
foreach ($statuses as $key => $label) {
    $tabs[] = ['label' => $key === 'pending' ? 'On hold' : 'Paid out', 'href' => url('/admin/settlements?status=' . urlencode($key)), 'active' => $status === $key];
}
$short = function ($v) { return preg_replace('/\.00$/', '', format_money((float) $v)); };
?>
<?php load_template('components/page_header', [
    'title' => 'Merchant settlements',
    'subtitle' => 'Merchants are paid ' . $holdText . ' day' . (abs($holdDays - 1.0) < 0.001 ? '' : 's') . ' (' . (int) round($holdDays * 24) . ' hours) after delivery.',
], ''); ?>

<div class="mb-5 grid grid-cols-2 gap-3 lg:gap-4">
    <?php load_template('components/kpi_card', ['icon' => 'fa-hourglass-half', 'label' => 'On hold', 'value' => $short($sum['pending']), 'note' => $n['pending'] . ' settlement' . ($n['pending'] === 1 ? '' : 's') . ' waiting', 'tone' => $n['pending'] > 0 ? 'warning' : 'default'], ''); ?>
    <?php load_template('components/kpi_card', ['icon' => 'fa-circle-check', 'label' => 'Paid out', 'value' => $short($sum['settled']), 'note' => $n['settled'] . ' paid into wallets', 'tone' => 'success'], ''); ?>
</div>

<div class="card mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <p class="m-0 text-sm text-muted-foreground">
        The <strong class="text-foreground">settlement.release</strong> job pays due rows into merchant wallets.
        Change the hold under Settings &rarr; Merchant settlements.
    </p>
    <?php if ($canRelease): ?>
        <form method="POST" action="<?php echo url('/admin/settlements/release'); ?>" class="shrink-0">
            <?php csrf_field(); ?>
            <button class="btn btn-accent w-full sm:w-auto" type="submit"><i class="fas fa-bolt" aria-hidden="true"></i> Release what is due</button>
        </form>
    <?php endif; ?>
</div>

<section class="card-flush">
    <div class="px-4 pt-1 sm:px-5">
        <?php load_template('components/segmented', ['items' => $tabs, 'variant' => 'tabs', 'aria' => 'Settlement status'], ''); ?>
    </div>
    <?php if (empty($settlements)): ?>
        <?php load_template('components/empty_state', ['icon' => 'fa-money-bill-transfer', 'title' => 'No settlements here', 'text' => 'They are created once an order is delivered.'], ''); ?>
    <?php else: ?>
        <ul class="m-0 list-none divide-y p-0">
            <?php foreach ($settlements as $row): ?>
                <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 px-4 py-4 sm:px-5 lg:grid-cols-[minmax(0,1.5fr)_8rem_minmax(0,1fr)_9rem] lg:gap-y-0">
                    <span class="flex min-w-0 items-center gap-3">
                        <?php load_template('components/avatar', ['name' => $row['business_name'], 'size' => 'md'], ''); ?>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold"><?php echo htmlspecialchars($row['business_name']); ?></span>
                            <span class="block truncate text-xs text-muted-foreground">
                                <span class="font-mono"><?php echo htmlspecialchars(strtoupper(substr((string) $row['order_reference'], -8))); ?></span>
                                &middot; <?php echo htmlspecialchars($row['order_channel']); ?>
                            </span>
                        </span>
                    </span>
                    <span class="text-right font-extrabold tracking-tight amount lg:col-start-2"><?php echo format_money((float) $row['amount']); ?>
                        <?php if ((float) $row['commission_amount'] > 0): ?>
                            <span class="block text-xs font-normal text-muted-foreground">after <?php echo format_money((float) $row['commission_amount']); ?> commission</span>
                        <?php endif; ?>
                    </span>
                    <span class="col-span-2 pl-[3.25rem] text-xs text-muted-foreground lg:col-span-1 lg:col-start-3 lg:pl-0">
                        Delivered <?php echo htmlspecialchars(date('j M', strtotime($row['delivered_at']))); ?>
                        &middot; due <strong class="text-foreground"><?php echo htmlspecialchars(date('j M, g:ia', strtotime($row['due_at']))); ?></strong>
                    </span>
                    <span class="col-span-2 pl-[3.25rem] lg:col-span-1 lg:col-start-4 lg:pl-0">
                        <span class="pill <?php echo htmlspecialchars($row['status']); ?>"><?php echo $row['status'] === 'settled' ? 'Paid out' : 'On hold'; ?></span>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php
admin_stop();
