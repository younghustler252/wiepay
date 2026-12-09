<?php
$rows = [];
if (isset($summary['subtotal'])) {
    $rows[] = ['label' => 'Subtotal', 'value' => format_money((float) $summary['subtotal'])];
}
foreach ($summary['adjustments'] ?? [] as $adjustment) {
    $rows[] = ['label' => $adjustment['label'], 'value' => format_money((float) $adjustment['amount'])];
}
?>
<ul class="m-0 mb-4 list-none space-y-3 border-b p-0 pb-4">
    <?php foreach ($summary['items'] as $item): ?>
        <li class="flex items-start justify-between gap-3 text-sm">
            <span class="min-w-0 text-foreground">
                <span class="line-clamp-2"><?php echo htmlspecialchars($item['name']); ?></span>
                <span class="text-muted-foreground">&times; <?php echo (int) $item['quantity']; ?></span>
            </span>
            <span class="shrink-0 font-semibold text-foreground amount"><?php echo format_money((float) $item['subtotal']); ?></span>
        </li>
    <?php endforeach; ?>
</ul>

<?php load_template('summary_rows', [
    'rows' => $rows,
    'total_label' => 'Total',
    'total_value' => format_money((float) $summary['total']),
], ''); ?>