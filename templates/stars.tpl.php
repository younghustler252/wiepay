<?php
// A rating drawn as five stars, half a star included, with the count beside it.
// Included by the product page and the card grids:
// load_template('stars', ['average' => 4.5, 'reviews' => 3], '').
$average = (float) ($average ?? 0);
$reviews = (int) ($reviews ?? 0);
$muted = !empty($muted);
// One review's own rating is just stars: saying "(1 review)" beside it states
// the obvious. The count belongs to a summary of several.
$count = !isset($count) || $count;
?>
<?php if ($reviews < 1): ?>
    <span class="muted text-xs">No reviews yet</span>
<?php else: ?>
    <span class="stars" title="<?php echo htmlspecialchars(number_format($average, 1)); ?> out of 5">
        <?php for ($point = 1; $point <= 5; $point++): ?>
            <?php if ($average >= $point): ?>
                <i class="fas fa-star"></i>
            <?php elseif ($average >= $point - 0.5): ?>
                <i class="fas fa-star-half-stroke"></i>
            <?php else: ?>
                <i class="far fa-star"></i>
            <?php endif; ?>
        <?php endfor; ?>
    </span>
    <?php if ($count): ?>
        <span class="<?php echo $muted ? 'muted text-xs' : 'text-sm text-gray-600'; ?>">
            <?php echo number_format($average, 1); ?>
            (<?php echo $reviews; ?> review<?php echo $reviews == 1 ? '' : 's'; ?>)
        </span>
    <?php endif; ?>
<?php endif; ?>
