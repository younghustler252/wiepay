<?php
// A row of links that act as one control. items: label, href, active, count (optional).
// variant "pill" is a segmented control; "tabs" is an underlined tab bar with counts.
$items = $items ?? [];
$variant = (string) ($variant ?? 'pill');
$aria = (string) ($aria ?? 'Filter');
?>
<?php if ($variant === 'tabs'): ?>
    <nav class="-mx-4 flex gap-1 overflow-x-auto border-b no-scrollbar px-4 sm:mx-0 sm:px-0" aria-label="<?php echo htmlspecialchars($aria); ?>">
        <?php foreach ($items as $item): ?>
            <a class="-mb-px inline-flex shrink-0 items-center gap-2 border-b-2 px-3 py-2.5 text-sm font-semibold hover:no-underline
                      <?php echo !empty($item['active']) ? 'border-brand-orange text-foreground' : 'border-transparent text-muted-foreground hover:text-foreground'; ?>"
               href="<?php echo htmlspecialchars($item['href']); ?>" <?php echo !empty($item['active']) ? 'aria-current="page"' : ''; ?>>
                <?php echo htmlspecialchars($item['label']); ?>
                <?php if (isset($item['count'])): ?>
                    <span class="rounded-full px-1.5 py-0.5 text-[11px] leading-none <?php echo !empty($item['active']) ? 'bg-brand-orange-soft text-brand-orange-foreground' : 'bg-muted text-muted-foreground'; ?>"><?php echo (int) $item['count']; ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
<?php else: ?>
    <nav class="-mx-4 overflow-x-auto no-scrollbar px-4 sm:mx-0 sm:px-0" aria-label="<?php echo htmlspecialchars($aria); ?>">
        <div class="inline-flex min-w-max gap-1 rounded-full bg-muted p-1">
            <?php foreach ($items as $item): ?>
                <a class="rounded-full px-3.5 py-1.5 text-sm font-semibold transition-colors hover:no-underline
                          <?php echo !empty($item['active']) ? 'bg-card text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground'; ?>"
                   href="<?php echo htmlspecialchars($item['href']); ?>" <?php echo !empty($item['active']) ? 'aria-current="page"' : ''; ?>>
                    <?php echo htmlspecialchars($item['label']); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </nav>
<?php endif; ?>
