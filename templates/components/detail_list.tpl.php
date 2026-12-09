<?php
// Label/value pairs. rows: [label, value, optional href]. Values are escaped here.
$rows = $rows ?? [];
?>
<dl class="m-0 grid grid-cols-[6.5rem_minmax(0,1fr)] gap-x-4 gap-y-3.5 text-sm">
    <?php foreach ($rows as $row): ?>
        <dt class="text-muted-foreground"><?php echo htmlspecialchars($row[0]); ?></dt>
        <dd class="m-0 min-w-0 break-words font-medium text-foreground">
            <?php if (!empty($row[2])): ?>
                <a href="<?php echo htmlspecialchars($row[2]); ?>"><?php echo htmlspecialchars($row[1]); ?></a>
            <?php else: ?>
                <?php echo nl2br(htmlspecialchars($row[1] === '' ? '—' : $row[1])); ?>
            <?php endif; ?>
        </dd>
    <?php endforeach; ?>
</dl>
