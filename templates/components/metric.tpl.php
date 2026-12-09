<?php
$icon = (string) ($icon ?? 'fa-circle');
$label = (string) ($label ?? '');
$value = (string) ($value ?? '');
$hint = (string) ($hint ?? '');
$tone = (string) ($tone ?? 'default');
?>
<div class="flex items-start gap-3">
    <span class="grid size-9 shrink-0 place-items-center rounded-xl <?php echo $tone === 'warning' ? 'bg-warning-soft text-warning-foreground' : 'bg-muted text-secondary'; ?>">
        <i class="fas <?php echo htmlspecialchars($icon); ?> text-sm" aria-hidden="true"></i>
    </span>
    <div class="min-w-0">
        <p class="m-0 text-xs text-muted-foreground"><?php echo htmlspecialchars($label); ?></p>
        <p class="mt-1 mb-0 text-xl font-bold text-primary amount"><?php echo htmlspecialchars($value); ?></p>
        <?php if ($hint !== ''): ?>
            <p class="mt-1 mb-0 text-xs text-muted-foreground"><?php echo htmlspecialchars($hint); ?></p>
        <?php endif; ?>
    </div>
</div>