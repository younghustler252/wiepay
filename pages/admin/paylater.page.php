<?php

if (get_request_method() !== 'GET') {
    throw new Exception("404");
}

$data = PayLaterModule_admin();
if (!is_array($data)) {
    return;
}
extract($data);
admin_start($data);

$tabs = [['label' => 'All', 'href' => url('/admin/paylater'), 'active' => $status === '']];
foreach ($statuses as $key => $label) {
    $tabs[] = ['label' => $label, 'href' => url('/admin/paylater?status=' . $key), 'active' => $status == $key];
}

load_template('components/page_header', [
    'title' => 'Pay later applications',
    'subtitle' => 'Confirm the salary on each before the customer can buy on credit.',
], '');
?>
<section class="card-flush">
    <div class="px-4 pt-1 sm:px-5">
        <?php load_template('components/segmented', ['items' => $tabs, 'variant' => 'tabs', 'aria' => 'Application status'], ''); ?>
    </div>
    <?php if (empty($applications)): ?>
        <?php load_template('components/empty_state', ['icon' => 'fa-id-card', 'title' => 'No applications here', 'text' => 'Try another status.'], ''); ?>
    <?php else: ?>
        <ul class="m-0 list-none divide-y p-0">
            <?php foreach ($applications as $row): ?>
                <li>
                    <a class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-foreground hover:bg-accent hover:no-underline sm:px-5" href="<?php echo url('/admin/paylater/view?id=' . (int) $row['id']); ?>">
                        <span>
                            <span class="block text-sm font-semibold"><?php echo htmlspecialchars($row['customer_name']); ?></span>
                            <span class="block text-xs text-muted-foreground"><?php echo htmlspecialchars($row['customer_phone'] . ' · ' . $row['employer']); ?></span>
                        </span>
                        <span class="text-sm"><?php echo format_money((float) ($row['verified_salary'] ?? $row['declared_salary'])); ?> a month</span>
                        <span class="pill <?php echo htmlspecialchars($row['status']); ?>"><?php echo htmlspecialchars($statuses[$row['status']]); ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php
admin_stop();
