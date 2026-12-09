<?php

$method = get_request_method();

if ($method === 'POST') {
    WalletModule_saveBank();
    return;
}

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = WalletModule_bankForm();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<div class="mx-auto max-w-xl">
    <?php load_template('components/page_header', [
        'title' => 'Payout account',
        'subtitle' => 'Withdrawals from your wallet are sent here',
        'back_href' => url('/wallet'),
        'back_label' => 'Back to wallet',
    ], ''); ?>

    <form id="bank-form" class="card sm:p-8" method="POST" action="<?php echo url('/wallet/bank'); ?>">
        <?php csrf_field(); ?>

        <div class="field">
            <label class="label" for="bank_code">Bank</label>
            <select class="input" id="bank_code" name="bank_code" required>
                <option value="">Choose a bank</option>
                <?php foreach ($banks as $bank): ?>
                    <option value="<?php echo htmlspecialchars($bank['code']); ?>"
                        <?php echo ($payout !== null && $payout['bank_code'] == $bank['code']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($bank['name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <div class="flex items-center justify-between">
                <label class="label" for="account_number">Account number</label>
                <span id="digit-count" class="mb-1.5 font-mono text-xs text-muted-foreground" aria-live="polite">0/10</span>
            </div>
            <input class="input font-mono text-lg tracking-widest" id="account_number" type="text" name="account_number"
                   inputmode="numeric" autocomplete="off" maxlength="10" pattern="[0-9]{10}" required
                   value="<?php echo htmlspecialchars($payout['account_number'] ?? ''); ?>"
                   placeholder="10 digits">
        </div>

        <div class="field">
            <label class="label" for="account_name">Account name</label>
            <input class="input" id="account_name" type="text" name="account_name" required maxlength="120"
                   autocomplete="off"
                   value="<?php echo htmlspecialchars($payout['account_name'] ?? ''); ?>"
                   placeholder="As it appears on the account">
        </div>

        <p class="mb-0 mt-2 flex gap-2 rounded-xl bg-muted p-3 text-xs text-muted-foreground">
            <i class="fas fa-shield-halved mt-0.5 text-secondary" aria-hidden="true"></i>
            Customers and merchants use this same form. Double-check the number: a withdrawal goes to exactly this account.
        </p>

        <button class="btn btn-block mt-6 min-h-12 text-base" type="submit">Save bank account</button>
    </form>
</div>

<script>
(function () {
    var number = document.getElementById('account_number');
    var count = document.getElementById('digit-count');
    function update() {
        number.value = number.value.replace(/\D/g, '').slice(0, 10);
        count.textContent = number.value.length + '/10';
        count.classList.toggle('text-success', number.value.length === 10);
    }
    number.addEventListener('input', update);
    update();
    document.getElementById('bank-form').addEventListener('submit', function (event) {
        var button = event.target.querySelector('[type="submit"]');
        button.disabled = true;
        button.textContent = 'Saving…';
    });
    window.addEventListener('pageshow', function () {
        var button = document.querySelector('#bank-form [type="submit"]');
        button.disabled = false;
        button.textContent = 'Save bank account';
    });
})();
</script>
<?php
fe_stop();
