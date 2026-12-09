<?php
$steps = $steps ?? [];
$current = (int) ($current ?? 0);
$last = count($steps) - 1;
?>
<ol class="m-0 mb-6 flex list-none items-center p-0" aria-label="Progress">
    <?php foreach ($steps as $index => $label): ?>
        <?php $state = $index < $current ? 'done' : ($index === $current ? 'current' : 'todo'); ?>
        <li class="flex items-center <?php echo $index < $last ? 'flex-1' : ''; ?>"
            <?php echo $state === 'current' ? 'aria-current="step"' : ''; ?>>
            <span class="flex items-center gap-2">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-bold
                    <?php echo $state === 'done' ? 'bg-success text-success-foreground' : ($state === 'current' ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'); ?>">
                    <?php if ($state === 'done'): ?>
                        <i class="fas fa-check text-[10px]" aria-hidden="true"></i>
                    <?php else: ?>
                        <?php echo $index + 1; ?>
                    <?php endif; ?>
                </span>
                <span class="text-xs font-bold sm:text-sm <?php echo $state === 'todo' ? 'text-muted-foreground' : 'text-primary'; ?>">
                    <?php echo htmlspecialchars($label); ?>
                </span>
            </span>
            <?php if ($index < $last): ?>
                <span class="mx-2 h-0.5 flex-1 rounded-full <?php echo $state === 'done' ? 'bg-success' : 'bg-input'; ?>"></span>
            <?php endif; ?>
        </li>
    <?php endforeach; ?>
</ol>