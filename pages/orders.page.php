<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = AccountModule_orders();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php
$orderMeta = $orderMeta ?? [];
$hasAny = ($counts['all'] ?? 0) > 0;
$groupHref = function ($key) {
    return url('/orders' . ($key === 'all' ? '' : '?status=' . urlencode($key)));
};
?>

<?php load_template('page_header', [
    'title' => 'Your orders',
    'subtitle' => $hasAny ? 'Track what you have bought and what is on its way.' : '',
], ''); ?>

<?php if ($hasAny): ?>
    <nav class="-mx-4 mb-5 flex gap-2 overflow-x-auto px-4 pb-2 no-scrollbar sm:mx-0 sm:px-0" aria-label="Filter orders by status">
        <?php foreach ($groups as $key => $label): ?>
            <?php
            $count = (int) ($counts[$key] ?? 0);
            // Hide empty groups except the one being viewed, so the row only offers real choices.
            if ($key !== 'all' && $count === 0 && $key !== $selected) { continue; }
            ?>
            <a class="chip min-h-11 shrink-0<?php echo $key === $selected ? ' active' : ''; ?>"
               href="<?php echo $groupHref($key); ?>"
               <?php echo $key === $selected ? 'aria-current="true"' : ''; ?>>
                <?php echo htmlspecialchars($label); ?>
                <span class="text-xs opacity-70"><?php echo $count; ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>

<?php if (!$hasAny): ?>
    <?php load_template('empty_state', [
        'icon' => 'fa-receipt',
        'title' => 'No orders yet',
        'text' => 'When you place an order it shows up here, with its payment and delivery status.',
        'action_label' => 'Explore products',
        'action_href' => url('/products'),
    ], ''); ?>
<?php elseif (empty($orders)): ?>
    <?php load_template('empty_state', [
        'icon' => 'fa-filter',
        'title' => 'Nothing here right now',
        'text' => 'None of your orders are ' . strtolower($groups[$selected]) . '.',
        'action_label' => 'Show all orders',
        'action_href' => $groupHref('all'),
    ], ''); ?>
<?php else: ?>
    <ul class="card card-flush m-0 list-none divide-y p-0" aria-label="Orders">
        <?php foreach ($orders as $order): ?>
            <?php load_template('order_row', ['order' => $order, 'meta' => $orderMeta[(int) $order['id']] ?? null], ''); ?>
        <?php endforeach; ?>
    </ul>
    <?php if ($counts['all'] >= 100): ?>
        <p class="mt-3 text-center text-xs text-muted-foreground">Showing your 100 most recent orders.</p>
    <?php endif; ?>
<?php endif; ?>

<?php
fe_stop();