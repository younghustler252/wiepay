<?php
$icon = (string) ($icon ?? '');
$label = (string) ($label ?? '');
$value = (string) ($value ?? '');
$note = (string) ($note ?? '');
$tone = (string) ($tone ?? 'default');
$linkLabel = (string) ($link_label ?? '');
$linkHref = (string) ($link_href ?? '');
?>
<div class="card flex flex-col p-4 sm:p-5">
    <p class="m-0 flex items-center gap-2 text-sm font-medium text-muted-foreground">
        <?php if ($icon !== ''): ?>
            <i class="fas <?php echo htmlspecialchars($icon); ?>" aria-hidden="true"></i>
        <?php endif; ?>
        <?php echo htmlspecialchars($label); ?>
    </p>
    <p class="mt-2 mb-1 text-2xl font-extrabold tracking-tight text-primary amount"><?php echo htmlspecialchars($value); ?></p>
    <?php if ($note !== ''): ?>
        <p class="m-0 text-xs font-semibold <?php echo $tone === 'danger' ? 'text-destructive' : 'text-muted-foreground'; ?>">
            <?php echo htmlspecialchars($note); ?>
        </p>
    <?php endif; ?>
    <?php if ($linkLabel !== '' && $linkHref !== ''): ?>
        <a class="action-link mt-auto -ml-3.5 self-start pt-2" href="<?php echo htmlspecialchars($linkHref); ?>">
            <?php echo htmlspecialchars($linkLabel); ?> <i class="fas fa-arrow-right text-xs" aria-hidden="true"></i>
        </a>
    <?php endif; ?>
</div>