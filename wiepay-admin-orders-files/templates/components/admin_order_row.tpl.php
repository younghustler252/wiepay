<?php
// One order in the back-office list. The whole row is the link.
$row = $row ?? [];
$shortRef = strtoupper(substr((string) $row['reference'], -8));
$needsAssign = $row['status'] === 'paid' && empty($row['assigned_agent_id']) && $row['fulfillment_status'] === 'unassigned';
?>
<a class="group grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2.5 px-4 py-4 text-foreground transition-colors hover:bg-accent hover:no-underline sm:px-5
          lg:grid-cols-[minmax(0,1.6fr)_8rem_13rem_11rem_1rem] lg:gap-y-0"
   href="<?php echo url('/admin/orders/view?id=' . (int) $row['id']); ?>">

    <span class="flex min-w-0 items-center gap-3">
        <?php load_template('components/avatar', ['name' => $row['name'], 'size' => 'md'], ''); ?>
        <span class="min-w-0">
            <span class="block truncate font-semibold"><?php echo htmlspecialchars($row['name']); ?></span>
            <span class="block truncate text-xs text-muted-foreground">
                <span class="font-mono"><?php echo htmlspecialchars($shortRef); ?></span>
                &middot; <?php echo htmlspecialchars(date('j M, g:ia', strtotime($row['created_at']))); ?>
            </span>
        </span>
    </span>

    <span class="text-right font-extrabold tracking-tight amount lg:col-start-2"><?php echo format_money((float) $row['total']); ?></span>

    <span class="col-span-2 flex flex-wrap items-center gap-1.5 pl-[3.25rem] lg:col-span-1 lg:col-start-3 lg:pl-0">
        <span class="pill <?php echo htmlspecialchars($row['status']); ?>"><?php echo htmlspecialchars($row['payment_label']); ?></span>
        <span class="pill <?php echo htmlspecialchars($row['fulfillment_status']); ?>"><?php echo htmlspecialchars($row['fulfillment_label']); ?></span>
    </span>

    <span class="col-span-2 flex min-w-0 items-center gap-2 pl-[3.25rem] text-xs text-muted-foreground lg:col-span-1 lg:col-start-4 lg:pl-0">
        <?php if ($needsAssign): ?>
            <span class="inline-flex items-center gap-1.5 font-semibold text-brand-orange-foreground">
                <i class="fas fa-user-plus" aria-hidden="true"></i> Needs assigning
            </span>
        <?php elseif (!empty($row['agent_name']) || !empty($row['dispatcher_name'])): ?>
            <span class="flex shrink-0 -space-x-2">
                <?php if (!empty($row['agent_name'])): ?>
                    <span class="rounded-full ring-2 ring-card"><?php load_template('components/avatar', ['name' => $row['agent_name'], 'size' => 'sm'], ''); ?></span>
                <?php endif; ?>
                <?php if (!empty($row['dispatcher_name'])): ?>
                    <span class="rounded-full ring-2 ring-card"><?php load_template('components/avatar', ['name' => $row['dispatcher_name'], 'size' => 'sm'], ''); ?></span>
                <?php endif; ?>
            </span>
            <span class="truncate"><?php echo htmlspecialchars($row['agent_name'] ?? $row['dispatcher_name']); ?></span>
        <?php else: ?>
            <span>No team yet</span>
        <?php endif; ?>
    </span>

    <span class="hidden text-xs text-muted-foreground lg:col-start-5 lg:block">
        <i class="fas fa-chevron-right transition-transform group-hover:translate-x-0.5" aria-hidden="true"></i>
    </span>
</a>
