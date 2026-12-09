<?php
$chips = $chips ?? [];
$clearHref = (string) ($clear_href ?? '');
?>
<?php if (!empty($chips)): ?>
    <div class="mb-4 flex items-center gap-2 overflow-x-auto no-scrollbar sm:flex-wrap">
        <?php foreach ($chips as $chip): ?>
            <a class="chip active shrink-0" href="<?php echo htmlspecialchars($chip['href']); ?>"
               aria-label="Remove filter <?php echo htmlspecialchars($chip['label']); ?>">
                <?php echo htmlspecialchars($chip['label']); ?>
                <i class="fas fa-xmark text-xs" aria-hidden="true"></i>
            </a>
        <?php endforeach; ?>
        <?php if ($clearHref !== ''): ?>
            <a class="action-link shrink-0" href="<?php echo htmlspecialchars($clearHref); ?>">Clear all</a>
        <?php endif; ?>
    </div>
<?php endif; ?>