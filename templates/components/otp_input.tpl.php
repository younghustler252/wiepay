<?php
// Segmented one-time-code input. Posts a single hidden field, so the server sees the
// same "code" it always did. Supports paste, backspace, arrow keys and SMS autofill,
// and submits the form once every box is filled.
$length = max(4, min(8, (int) ($length ?? 6)));
$name = $name ?? 'code';
$otpId = 'otp-' . $name;
?>
<div class="otp" id="<?php echo $otpId; ?>" role="group" aria-label="<?php echo htmlspecialchars($label ?? 'Verification code'); ?>">
    <input type="hidden" name="<?php echo htmlspecialchars($name); ?>" value="">
    <div class="flex justify-between gap-2 sm:gap-3">
        <?php for ($i = 0; $i < $length; $i++): ?>
            <input class="input otp-box h-14 min-w-0 flex-1 px-0 text-center font-mono text-2xl font-bold sm:h-16 sm:text-3xl"
                   type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1" data-otp-box
                   autocomplete="<?php echo $i === 0 ? 'one-time-code' : 'off'; ?>"
                   aria-label="Digit <?php echo $i + 1; ?> of <?php echo $length; ?>"
                   <?php echo $i === 0 && ($autofocus ?? true) ? 'autofocus' : ''; ?>>
        <?php endfor; ?>
    </div>
</div>
<script>
(function () {
    var root = document.getElementById(<?php echo json_encode($otpId); ?>);
    if (!root) { return; }
    var boxes = Array.prototype.slice.call(root.querySelectorAll('[data-otp-box]'));
    var hidden = root.querySelector('input[type="hidden"]');
    var form = root.closest('form');
    var autoSubmit = <?php echo ($autosubmit ?? true) ? 'true' : 'false'; ?>;

    function sync() {
        hidden.value = boxes.map(function (b) { return b.value; }).join('');
        if (autoSubmit && hidden.value.length === boxes.length && form && !form.dataset.sent) {
            form.dataset.sent = '1';
            form.requestSubmit();
        }
    }
    function fill(start, digits) {
        for (var i = 0; i < digits.length && start + i < boxes.length; i++) { boxes[start + i].value = digits[i]; }
        boxes[Math.min(start + digits.length, boxes.length - 1)].focus();
        sync();
    }
    boxes.forEach(function (box, index) {
        box.addEventListener('input', function () {
            var digits = box.value.replace(/\D/g, '');
            box.value = '';
            if (digits) { fill(index, digits); } else { sync(); }
        });
        box.addEventListener('keydown', function (e) {
            if (e.key === 'Backspace' && !box.value && index > 0) { boxes[index - 1].value = ''; boxes[index - 1].focus(); sync(); }
            if (e.key === 'ArrowLeft' && index > 0) { boxes[index - 1].focus(); }
            if (e.key === 'ArrowRight' && index < boxes.length - 1) { boxes[index + 1].focus(); }
        });
        box.addEventListener('paste', function (e) {
            e.preventDefault();
            fill(0, (e.clipboardData.getData('text') || '').replace(/\D/g, ''));
        });
        box.addEventListener('focus', function () { box.select(); });
    });
    if (form) {
        form.addEventListener('submit', function (e) {
            if (hidden.value.length !== boxes.length) { e.preventDefault(); boxes[Math.max(0, hidden.value.length)].focus(); delete form.dataset.sent; }
        });
    }
    window.addEventListener('pageshow', function () { if (form) { delete form.dataset.sent; } });
})();
</script>
