<?php

$saving = Product_saving($product);
$size = $size ?? '';
?>
<span class="price <?php echo htmlspecialchars($size); ?>"><?php echo format_money((float) $product['price']); ?></span>
<?php if ($saving['on_sale']): ?>
    <span class="was"><?php echo format_money($saving['old_price']); ?></span>
    <span class="pill sale"><?php echo (int) $saving['percent']; ?>% off</span>
<?php endif; ?>
