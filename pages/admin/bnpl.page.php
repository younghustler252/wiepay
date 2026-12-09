<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = BnplModule_admin();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);
?>
<?php
$totalPlans = array_sum(array_map('intval', $counts));
$tabs = [['label' => 'All', 'href' => url('/admin/bnpl'), 'active' => $status === '', 'count' => $totalPlans]];
foreach ($statuses as $key => $label) {
    $tabs[] = ['label' => $label, 'href' => url('/admin/bnpl?status=' . urlencode($key)), 'active' => $status === $key, 'count' => (int) ($counts[$key] ?? 0)];
}
$statusTones = ['active' => 'info', 'completed' => 'success', 'paid' => 'success', 'defaulted' => 'danger', 'cancelled' => 'default'];
$statusIcons = ['active' => 'fa-arrows-rotate', 'completed' => 'fa-circle-check', 'paid' => 'fa-circle-check', 'defaulted' => 'fa-triangle-exclamation', 'cancelled' => 'fa-ban'];
?>
<?php load_template('components/page_header', [
    'title' => 'Instalment plans',
    'subtitle' => 'Customers choose ' . implode(', ', $settings['choices']) . ' payments, ' . (int) $settings['interval_days'] . ' days apart, up to ' . (int) $settings['maximum_intervals'] . '.',
], ''); ?>

<?php if (!$settings['enabled']): ?>
    <div class="flash error">Buy now, pay later is switched off, so customers cannot start new plans.</div>
<?php endif; ?>

<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
    <?php load_template('components/kpi_card', ['icon' => 'fa-clock', 'label' => 'Due now', 'value' => (string) (int) $dueNow, 'note' => $dueNow > 0 ? 'Ready to collect' : 'Nothing due', 'tone' => $dueNow > 0 ? 'warning' : 'default'], ''); ?>
    <?php foreach ($statuses as $key => $label): ?>
        <?php if (!in_array($key, ['active', 'defaulted', 'completed', 'paid'], true)) { continue; } ?>
        <?php load_template('components/kpi_card', ['icon' => $statusIcons[$key] ?? 'fa-calendar-check', 'label' => $label, 'value' => (string) (int) ($counts[$key] ?? 0), 'tone' => (($counts[$key] ?? 0) > 0 || $key === 'active') ? ($statusTones[$key] ?? 'default') : 'default'], ''); ?>
    <?php endforeach; ?>
</div>

<div class="card mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex min-w-0 items-start gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-xl <?php echo $lastRun === null ? 'bg-warning-soft text-warning-foreground' : 'bg-success-soft text-success'; ?>">
            <i class="fas <?php echo $lastRun === null ? 'fa-circle-pause' : 'fa-rotate'; ?>" aria-hidden="true"></i>
        </span>
        <p class="m-0 min-w-0 text-sm">
            <?php if ($lastRun === null): ?>
                <strong class="block">Collection has never run</strong>
                <span class="text-muted-foreground">Point the system cron at <code>php cron.php</code> to collect automatically.</span>
            <?php else: ?>
                <strong class="block">Last collection <span class="pill <?php echo htmlspecialchars($lastRun['status']); ?> ml-1"><?php echo htmlspecialchars($lastRun['status']); ?></span></strong>
                <span class="text-muted-foreground"><?php echo htmlspecialchars(date('j M, g:ia', strtotime($lastRun['started_at']))); ?> &middot; <?php echo (int) $lastRun['processed']; ?> handled &middot; <?php echo htmlspecialchars($lastRun['message']); ?></span>
            <?php endif; ?>
        </p>
    </div>
    <?php if ($canCollect): ?>
        <form method="POST" action="<?php echo url('/admin/bnpl/collect'); ?>" class="shrink-0">
            <?php csrf_field(); ?>
            <button class="btn btn-accent w-full sm:w-auto" type="submit"><i class="fas fa-bolt" aria-hidden="true"></i> Collect what is due</button>
        </form>
    <?php endif; ?>
</div>

<section class="card-flush">
    <div class="px-4 pt-1 sm:px-5">
        <?php load_template('components/segmented', ['items' => $tabs, 'variant' => 'tabs', 'aria' => 'Plan status'], ''); ?>
    </div>

    <?php if (empty($plans)): ?>
        <?php load_template('components/empty_state', ['icon' => 'fa-calendar-check', 'title' => 'No plans here', 'text' => 'Plans appear when customers split an order into instalments.'], ''); ?>
    <?php else: ?>
        <ul class="m-0 list-none divide-y p-0">
            <?php foreach ($plans as $plan): ?>
                <?php
                $total = (float) $plan['total'];
                $outstanding = (float) $plan['outstanding'];
                $paidShare = $total > 0 ? (int) round(($total - $outstanding) / $total * 100) : 0;
                $link = $plan['order_reference'] !== null ? url('/order?reference=' . urlencode($plan['order_reference'])) : '';
                ?>
                <li class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2.5 px-4 py-4 sm:px-5 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,1.2fr)_9rem_8rem] lg:gap-y-0">
                    <span class="flex min-w-0 items-center gap-3">
                        <?php load_template('components/avatar', ['name' => $plan['customer_name'], 'size' => 'md'], ''); ?>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-semibold"><?php echo htmlspecialchars($plan['customer_name']); ?></span>
                            <span class="block truncate text-xs text-muted-foreground">
                                <span class="font-mono"><?php echo htmlspecialchars(strtoupper(substr((string) $plan['reference'], -8))); ?></span>
                                &middot; <?php echo htmlspecialchars($plan['customer_email']); ?>
                            </span>
                        </span>
                    </span>

                    <span class="justify-self-end lg:order-last lg:col-start-4 lg:justify-self-start">
                        <span class="pill <?php echo htmlspecialchars($plan['status']); ?>"><?php echo htmlspecialchars($plan['status']); ?></span>
                    </span>

                    <span class="col-span-2 pl-[3.25rem] lg:col-span-1 lg:col-start-2 lg:pl-0">
                        <span class="flex items-baseline justify-between gap-3 text-xs text-muted-foreground">
                            <span><strong class="text-sm text-foreground amount"><?php echo format_money($outstanding); ?></strong> left of <?php echo format_money($total); ?></span>
                            <span><?php echo $paidShare; ?>%</span>
                        </span>
                        <span class="mt-1.5 block h-1.5 overflow-hidden rounded-full bg-muted" aria-hidden="true">
                            <span class="block h-full rounded-full bg-secondary" style="width: <?php echo $paidShare; ?>%"></span>
                        </span>
                    </span>

                    <span class="col-span-2 flex items-center justify-between gap-3 pl-[3.25rem] text-xs text-muted-foreground lg:col-span-1 lg:col-start-3 lg:block lg:pl-0">
                        <span>
                            <?php if ($plan['next'] === null): ?>
                                No payment pending
                            <?php else: ?>
                                Next <strong class="text-foreground"><?php echo htmlspecialchars(date('j M', strtotime($plan['next']['due_at']))); ?></strong>
                                &middot; <?php echo format_money((float) $plan['next']['amount']); ?>
                            <?php endif; ?>
                        </span>
                        <?php if ($link !== ''): ?>
                            <a class="action-link lg:mt-1 lg:block" href="<?php echo $link; ?>">Order</a>
                        <?php endif; ?>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>

<?php
admin_stop();
