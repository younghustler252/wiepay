<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = SettlementModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php
$holdDays = (float) ($settings['hold_days'] ?? 1);
?>
<div class="flex flex-wrap justify-between items-start gap-4 mb-6">
    <div>
        <h1 class="text-2xl font-semibold mb-2">Settlements</h1>
        <p class="muted text-sm m-0">
            After you confirm delivery, your share waits
            <?php echo htmlspecialchars(rtrim(rtrim(number_format($holdDays, 2, '.', ''), '0'), '.')); ?>
            day<?php echo abs($holdDays - 1.0) < 0.001 ? '' : 's'; ?>
            (<?php echo (int) round($holdDays * 24); ?> hours) before it lands in your wallet.
            Counter sales are treated as delivered when the customer pays.
        </p>
    </div>
    <a class="btn btn-ghost" href="<?php echo url('/merchant'); ?>">Back to products</a>
</div>

<h2 class="text-xl font-semibold mb-4">Awaiting delivery</h2>
<?php if (empty($awaiting)): ?>
    <div class="card mb-8"><p class="m-0">No online orders waiting for a delivery confirmation.</p></div>
<?php else: ?>
    <div class="card-flush overflow-x-auto mb-8">
        <table class="table min-w-full">
            <thead>
                <tr>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Paid</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($awaiting as $order): ?>
                    <tr>
                        <td>
                            <a class="text-primary hover:underline"
                               href="<?php echo url('/order?reference=' . urlencode($order['reference'])); ?>">
                                <?php echo htmlspecialchars($order['reference']); ?>
                            </a>
                        </td>
                        <td><?php echo htmlspecialchars($order['name']); ?></td>
                        <td><?php echo format_money((float) $order['total']); ?></td>
                        <td class="muted"><?php echo htmlspecialchars($order['created_at']); ?></td>
                        <td>
                            <form method="POST" action="<?php echo url('/merchant/settlements/deliver'); ?>">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="order_id" value="<?php echo (int) $order['id']; ?>">
                                <button class="btn btn-sm" type="submit">Mark delivered</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<h2 class="text-xl font-semibold mb-4">Your settlements</h2>
<?php if (empty($settlements)): ?>
    <div class="card"><p class="m-0">Nothing scheduled yet.</p></div>
<?php else: ?>
    <div class="card-flush overflow-x-auto">
        <table class="table min-w-full">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Order</th>
                    <th>Amount</th>
                    <th>Delivered</th>
                    <th>Due</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($settlements as $row): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['reference']); ?></td>
                        <td>
                            <a class="text-primary hover:underline"
                               href="<?php echo url('/order?reference=' . urlencode($row['order_reference'])); ?>">
                                <?php echo htmlspecialchars($row['order_reference']); ?>
                            </a>
                            <span class="muted text-xs">
                                · <?php echo htmlspecialchars($row['order_channel']); ?>
                            </span>
                        </td>
                        <td><?php echo format_money((float) $row['amount']); ?></td>
                        <td class="muted"><?php echo htmlspecialchars($row['delivered_at']); ?></td>
                        <td class="muted"><?php echo htmlspecialchars($row['due_at']); ?></td>
                        <td>
                            <span class="pill <?php echo htmlspecialchars($row['status']); ?>">
                                <?php echo htmlspecialchars($statuses[$row['status']] ?? $row['status']); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php
fe_stop();
