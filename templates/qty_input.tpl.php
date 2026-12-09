<?php
$id = (string) ($id ?? 'quantity');
$name = (string) ($name ?? 'quantity');
$value = max(1, (int) ($value ?? 1));
$min = max(1, (int) ($min ?? 1));
$max = isset($max) ? (int) $max : null;
$label = (string) ($label ?? 'Quantity');
?>
<div class="inline-flex items-center rounded-xl border bg-surface" data-qty>
    <button class="qty-btn" type="button" data-qty-step="-1" aria-label="Decrease quantity">
        <i class="fas fa-minus text-xs" aria-hidden="true"></i>
    </button>
    <input class="qty-field" id="<?php echo htmlspecialchars($id); ?>" type="number" inputmode="numeric"
           name="<?php echo htmlspecialchars($name); ?>" value="<?php echo $value; ?>" min="<?php echo $min; ?>"
           <?php echo $max !== null ? 'max="' . $max . '"' : ''; ?>
           aria-label="<?php echo htmlspecialchars($label); ?>">
    <button class="qty-btn" type="button" data-qty-step="1" aria-label="Increase quantity">
        <i class="fas fa-plus text-xs" aria-hidden="true"></i>
    </button>
</div>
<?php if (!defined('QTY_INPUT_SCRIPT')): ?>
    <?php define('QTY_INPUT_SCRIPT', true); ?>
    <script>
        document.addEventListener('click', function (event) {
            var button = event.target.closest('[data-qty-step]');
            if (!button) { return; }
            var input = button.closest('[data-qty]').querySelector('input');
            var min = parseInt(input.min || '1', 10);
            var max = parseInt(input.max, 10);
            var next = (parseInt(input.value, 10) || min) + parseInt(button.dataset.qtyStep, 10);
            if (next < min) { next = min; }
            if (!isNaN(max) && next > max) { next = max; }
            input.value = next;
        });
    </script>
<?php endif; ?>