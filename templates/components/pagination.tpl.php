<?php
$current = (int) ($current ?? 1);
$total = (int) ($total ?? 1);
$link = $href ?? function ($page) { return '#'; };

$window = array_unique(array_filter([1, $current - 1, $current, $current + 1, $total], function ($number) use ($total) {
    return $number >= 1 && $number <= $total;
}));
sort($window);
$previous = 0;
?>
<?php if ($total > 1): ?>
    <nav class="mt-8 flex items-center justify-center gap-2" aria-label="Pagination">
        <?php if ($current > 1): ?>
            <a class="page-link" href="<?php echo htmlspecialchars($link($current - 1)); ?>" aria-label="Previous page">
                <i class="fas fa-chevron-left" aria-hidden="true"></i>
            </a>
        <?php else: ?>
            <span class="page-link opacity-40" aria-disabled="true"><i class="fas fa-chevron-left" aria-hidden="true"></i></span>
        <?php endif; ?>

        <span class="px-3 text-sm font-semibold text-muted-foreground sm:hidden">Page <?php echo $current; ?> of <?php echo $total; ?></span>

        <span class="hidden items-center gap-2 sm:flex">
            <?php foreach ($window as $number): ?>
                <?php if ($number - $previous > 1): ?>
                    <span class="px-1 text-muted-foreground">…</span>
                <?php endif; ?>
                <?php if ($number === $current): ?>
                    <span class="page-link current" aria-current="page"><?php echo $number; ?></span>
                <?php else: ?>
                    <a class="page-link" href="<?php echo htmlspecialchars($link($number)); ?>"><?php echo $number; ?></a>
                <?php endif; ?>
                <?php $previous = $number; ?>
            <?php endforeach; ?>
        </span>

        <?php if ($current < $total): ?>
            <a class="page-link" href="<?php echo htmlspecialchars($link($current + 1)); ?>" aria-label="Next page">
                <i class="fas fa-chevron-right" aria-hidden="true"></i>
            </a>
        <?php else: ?>
            <span class="page-link opacity-40" aria-disabled="true"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
        <?php endif; ?>
    </nav>
<?php endif; ?>