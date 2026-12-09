<?php
$icon = (string) ($icon ?? '');
$title = (string) ($title ?? '');
$subtitle = (string) ($subtitle ?? '');
?>
<div class="mb-4 flex items-center gap-3">
    <?php if ($icon !== ''): ?>
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
            <i class="fas <?php echo htmlspecialchars($icon); ?>" aria-hidden="true"></i>
        </span>
    <?php endif; ?>
    <div class="min-w-0">
        <h2 class="m-0 text-base font-bold text-primary sm:text-lg"><?php echo htmlspecialchars($title); ?></h2>
        <?php if ($subtitle !== ''): ?>
            <p class="m-0 text-xs text-muted-foreground sm:text-sm"><?php echo htmlspecialchars($subtitle); ?></p>
        <?php endif; ?>
    </div>
</div>