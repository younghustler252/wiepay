<?php
$icon = (string) ($icon ?? 'fa-box-open');
$title = (string) ($title ?? '');
$text = (string) ($text ?? '');
$actionLabel = (string) ($action_label ?? '');
$actionHref = (string) ($action_href ?? '');
?>
<div class="card flex flex-col items-center py-10 text-center sm:py-14">
    <span class="mb-4 flex size-16 items-center justify-center rounded-full bg-primary-soft text-secondary">
        <i class="fas <?php echo htmlspecialchars($icon); ?> text-2xl" aria-hidden="true"></i>
    </span>
    <p class="mb-1 text-lg font-bold text-primary"><?php echo htmlspecialchars($title); ?></p>
    <?php if ($text !== ''): ?>
        <p class="mb-5 max-w-sm text-sm text-muted-foreground"><?php echo htmlspecialchars($text); ?></p>
    <?php endif; ?>
    <?php if ($actionLabel !== '' && $actionHref !== ''): ?>
        <a class="btn" href="<?php echo htmlspecialchars($actionHref); ?>"><?php echo htmlspecialchars($actionLabel); ?></a>
    <?php endif; ?>
</div>