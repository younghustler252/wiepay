<?php
$title = (string) ($title ?? '');
$subtitle = (string) ($subtitle ?? '');
$backHref = (string) ($back_href ?? '');
$backLabel = (string) ($back_label ?? 'Back');
?>
<header class="mb-5 flex gap-3 sm:mb-6 <?php echo $subtitle === '' ? 'items-center' : 'items-start'; ?>">
    <?php if ($backHref !== ''): ?>
        <a class="flex size-11 shrink-0 items-center justify-center rounded-full border bg-surface text-primary transition-colors hover:bg-accent hover:no-underline"
           href="<?php echo htmlspecialchars($backHref); ?>" aria-label="<?php echo htmlspecialchars($backLabel); ?>">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
        </a>
    <?php endif; ?>
    <div class="min-w-0">
        <h1 class="m-0 text-2xl font-extrabold tracking-tight text-primary sm:text-3xl"><?php echo htmlspecialchars($title); ?></h1>
        <?php if ($subtitle !== ''): ?>
            <p class="mt-1 mb-0 text-sm text-muted-foreground"><?php echo htmlspecialchars($subtitle); ?></p>
        <?php endif; ?>
    </div>
</header>   