<?php
// One KYC application in the back-office list. The whole row is the link.
$m = $merchant ?? [];
$statuses = $statuses ?? [];
$pending = $m['status'] === 'pending';
?>
<a class="group grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2.5 px-4 py-4 text-foreground transition-colors hover:bg-accent hover:no-underline sm:px-5
          lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1.2fr)_6rem_9rem_1rem] lg:gap-y-0"
   href="<?php echo url('/admin/merchants/view?id=' . (int) $m['id']); ?>">
    <span class="flex min-w-0 items-center gap-3">
        <?php load_template('components/avatar', ['name' => $m['business_name'], 'size' => 'md'], ''); ?>
        <span class="min-w-0">
            <span class="block truncate font-semibold"><?php echo htmlspecialchars($m['business_name']); ?></span>
            <span class="block truncate text-xs text-muted-foreground">Applied <?php echo htmlspecialchars(date('j M Y', strtotime($m['created_at']))); ?></span>
        </span>
    </span>

    <span class="justify-self-end lg:hidden"><span class="pill <?php echo htmlspecialchars($m['status']); ?>"><?php echo htmlspecialchars($statuses[$m['status']] ?? $m['status']); ?></span></span>

    <span class="col-span-2 min-w-0 pl-[3.25rem] text-sm lg:col-span-1 lg:col-start-2 lg:pl-0">
        <span class="block truncate"><?php echo htmlspecialchars($m['owner_name']); ?></span>
        <span class="block truncate text-xs text-muted-foreground"><?php echo htmlspecialchars($m['owner_email']); ?></span>
    </span>

    <span class="col-span-2 pl-[3.25rem] text-xs text-muted-foreground lg:col-span-1 lg:col-start-3 lg:pl-0">
        <i class="fas fa-box mr-1" aria-hidden="true"></i><?php echo (int) $m['product_count']; ?> product<?php echo (int) $m['product_count'] === 1 ? '' : 's'; ?>
    </span>

    <span class="col-span-2 hidden items-center gap-2 lg:col-span-1 lg:col-start-4 lg:flex">
        <span class="pill <?php echo htmlspecialchars($m['status']); ?>"><?php echo htmlspecialchars($statuses[$m['status']] ?? $m['status']); ?></span>
        <?php if ($pending): ?><span class="text-xs font-semibold text-brand-orange-foreground">Review</span><?php endif; ?>
    </span>

    <span class="hidden text-xs text-muted-foreground lg:col-start-5 lg:block">
        <i class="fas fa-chevron-right transition-transform group-hover:translate-x-0.5" aria-hidden="true"></i>
    </span>
</a>
