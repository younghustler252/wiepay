<?php
$action = (string) ($action ?? '');
$fields = $fields ?? [];
$quantity = max(1, (int) ($quantity ?? 1));
$max = isset($max) ? (int) $max : null;
$label = (string) ($label ?? 'item');
?>
<form class="inline-flex items-center rounded-xl border bg-surface" method="POST" action="<?php echo htmlspecialchars($action); ?>">
    <?php csrf_field(); ?>
    <?php foreach ($fields as $name => $value): ?>
        <input type="hidden" name="<?php echo htmlspecialchars($name); ?>" value="<?php echo htmlspecialchars((string) $value); ?>">
    <?php endforeach; ?>
    <button class="qty-btn" type="submit" name="quantity" value="<?php echo $quantity - 1; ?>"
            aria-label="Decrease quantity of <?php echo htmlspecialchars($label); ?>"
            <?php echo $quantity <= 1 ? 'disabled' : ''; ?>>
        <i class="fas fa-minus text-xs" aria-hidden="true"></i>
    </button>
    <span class="min-w-8 text-center text-sm font-bold amount" aria-live="polite"><?php echo $quantity; ?></span>
    <button class="qty-btn" type="submit" name="quantity" value="<?php echo $quantity + 1; ?>"
            aria-label="Increase quantity of <?php echo htmlspecialchars($label); ?>"
            <?php echo $max !== null && $quantity >= $max ? 'disabled' : ''; ?>>
        <i class="fas fa-plus text-xs" aria-hidden="true"></i>
    </button>
</form>