<?php
$title = (string) ($title ?? '');
$subtitle = (string) ($subtitle ?? '');
$linkLabel = (string) ($link_label ?? '');
$linkHref = (string) ($link_href ?? '');
?>
<div class="mb-4 flex items-end justify-between gap-3">
    <div class="min-w-0">
        <h2 class="section-title m-0"><?php echo htmlspecialchars($title); ?></h2>
        <?php if ($subtitle !== ''): ?>
            <p class="mt-1 mb-0 text-sm text-muted-foreground"><?php echo htmlspecialchars($subtitle); ?></p>
        <?php endif; ?>
    </div>
    <?php if ($linkLabel !== '' && $linkHref !== ''): ?>
        <a class="action-link shrink-0" href="<?php echo htmlspecialchars($linkHref); ?>">
            <?php echo htmlspecialchars($linkLabel); ?> <i class="fas fa-chevron-right text-xs" aria-hidden="true"></i>
        </a>
    <?php endif; ?>
</div>