<?php
// One order in a customer's list: reference, date, item summary, total, and two
// separate statuses. Payment and fulfilment are different questions, so an unpaid
// order never reads as "Processing" and fulfilment only appears once it is paid.
// Expects an order passed through Order_annotateOrders() and its AccountModule_orderMeta() entry.
$meta = $meta ?? ['count' => 0, 'images' => [], 'summary' => ''];
$paid = $order['status'] == 'paid';
$shortRef = strtoupper(substr((string) $order['reference'], -8));
$placed = date('j M Y', strtotime(substr($order['created_at'], 0, 10)));
?>
<li>
    <a class="flex items-center gap-3 p-3 transition-colors hover:bg-accent hover:no-underline sm:p-4"
       href="<?php echo url('/order?reference=' . urlencode($order['reference'])); ?>">
        <?php if (!empty($meta['images'])): ?>
            <span class="flex shrink-0 -space-x-3 max-[359px]:hidden">
                <?php foreach ($meta['images'] as $imageId): ?>
                    <img class="size-12 rounded-xl bg-muted object-cover ring-2 ring-card"
                         src="<?php echo url('/media/product-image?id=' . (int) $imageId); ?>" alt="" loading="lazy">
                <?php endforeach; ?>
            </span>
        <?php else: ?>
            <span class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary max-[359px]:hidden">
                <i class="fas fa-receipt" aria-hidden="true"></i>
            </span>
        <?php endif; ?>
        <span class="min-w-0 flex-1">
            <span class="block text-sm font-bold text-foreground">Order <span class="font-mono"><?php echo htmlspecialchars($shortRef); ?></span></span>
            <?php if (!empty($meta['summary'])): ?>
                <span class="block truncate text-xs text-foreground"><?php echo htmlspecialchars($meta['summary']); ?></span>
            <?php endif; ?>
            <span class="block text-xs text-muted-foreground">
                <?php echo htmlspecialchars($placed); ?><?php echo $meta['count'] > 0 ? ' &middot; ' . (int) $meta['count'] . ' item' . ((int) $meta['count'] === 1 ? '' : 's') : ''; ?>
            </span>
            <span class="mt-1.5 flex flex-wrap items-center gap-1.5">
                <span class="pill <?php echo htmlspecialchars($order['status']); ?>"><?php echo htmlspecialchars($order['payment_label']); ?></span>
                <?php if ($paid && $order['fulfillment_status'] !== 'cancelled'): ?>
                    <span class="pill <?php echo htmlspecialchars($order['fulfillment_status']); ?>"><?php echo htmlspecialchars($order['customer_label']); ?></span>
                <?php elseif ($paid): ?>
                    <span class="pill cancelled"><?php echo htmlspecialchars($order['fulfillment_label']); ?></span>
                <?php endif; ?>
            </span>
        </span>
        <span class="flex shrink-0 flex-col items-end gap-1">
            <span class="price text-sm"><?php echo format_money((float) $order['total']); ?></span>
            <i class="fas fa-chevron-right text-xs text-muted-foreground" aria-hidden="true"></i>
        </span>
    </a>
</li>
