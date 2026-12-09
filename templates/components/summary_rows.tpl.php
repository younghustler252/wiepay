<?php
$rows = $rows ?? [];
$totalLabel = (string) ($total_label ?? 'Total');
$totalValue = (string) ($total_value ?? '');
?>
<dl class="m-0">
    <?php foreach ($rows as $row): ?>
        <div class="mb-2 flex items-center justify-between gap-3 text-sm">
            <dt class="text-muted-foreground"><?php echo htmlspecialchars($row['label']); ?></dt>
            <dd class="m-0 font-semibold text-foreground amount"><?php echo htmlspecialchars($row['value']); ?></dd>
        </div>
    <?php endforeach; ?>
    <div class="mt-3 flex items-center justify-between gap-3 border-t pt-3">
        <dt class="font-bold text-primary"><?php echo htmlspecialchars($totalLabel); ?></dt>
        <dd class="price m-0 text-xl"><?php echo htmlspecialchars($totalValue); ?></dd>
    </div>
</dl>