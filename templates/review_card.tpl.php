<?php
$author = trim((string) ($review['author_name'] ?? ''));
$author = $author !== '' ? $author : 'A customer';
$initial = function_exists('mb_substr') ? mb_strtoupper(mb_substr($author, 0, 1)) : strtoupper(substr($author, 0, 1));
?>
<article class="card flex gap-3">
    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-soft font-bold text-primary" aria-hidden="true">
        <?php echo htmlspecialchars($initial); ?>
    </span>

    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <p class="m-0 text-sm font-semibold text-foreground"><?php echo htmlspecialchars($author); ?></p>
            <?php if ((int) $review['purchases'] > 0): ?>
                <span class="pill approved"><i class="fas fa-circle-check mr-1 text-[10px]" aria-hidden="true"></i>Verified purchase</span>
            <?php endif; ?>
            <?php if ($review['status'] != 'published'): ?>
                <span class="pill hidden">Hidden by moderation</span>
            <?php endif; ?>
        </div>

        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
            <?php load_template('stars', [
                'average' => (float) $review['rating'],
                'reviews' => 1,
                'count' => false,
            ], ''); ?>
            <span class="text-xs text-muted-foreground">
                <?php echo htmlspecialchars(date('j M Y', strtotime($review['created_at']))); ?>
                <?php if (!empty($review['updated_at'])): ?>
                    &middot; edited
                <?php endif; ?>
            </span>
        </div>

        <p class="mt-2 mb-0 text-sm leading-relaxed text-foreground"><?php echo nl2br(htmlspecialchars($review['body'])); ?></p>
    </div>
</article>