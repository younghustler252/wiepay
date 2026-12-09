<?php

$method = get_request_method();

if ($method === 'POST') {
    WalletModule_redeem();
    return;
}

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = WalletModule_redeemForm();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php
$symbol = trim(preg_replace('/[0-9.,\s]/', '', format_money(0)));
$ceiling = (float) min($maximumRedeem, $balance);
$canWithdraw = $ceiling >= $minimumRedeem;
?>
<div class="mx-auto max-w-xl">
    <?php load_template('components/page_header', [
        'title' => 'Withdraw to bank',
        'subtitle' => 'Move money from your wallet to your account',
        'back_href' => url('/wallet'),
        'back_label' => 'Back to wallet',
    ], ''); ?>

    <div class="mb-5">
        <?php load_template('components/balance_card', ['label' => 'Available to withdraw', 'balance' => $balance], ''); ?>
    </div>

    <div class="card mb-5 flex items-center gap-3">
        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
            <i class="fas fa-building-columns" aria-hidden="true"></i>
        </span>
        <div class="min-w-0 flex-1">
            <p class="m-0 truncate text-sm font-bold text-foreground"><?php echo htmlspecialchars($payout['bank_name']); ?></p>
            <p class="m-0 truncate text-xs text-muted-foreground">
                <?php echo htmlspecialchars($payout['account_name']); ?>
                <span class="font-mono">&middot; &middot;&middot;&middot;&middot; <?php echo htmlspecialchars(substr((string) $payout['account_number'], -4)); ?></span>
            </p>
        </div>
        <a class="action-link shrink-0" href="<?php echo url('/wallet/bank'); ?>">Change</a>
    </div>

    <form id="redeem-form" class="card sm:p-8" method="POST" action="<?php echo url('/wallet/redeem'); ?>">
        <?php csrf_field(); ?>

        <div class="flex items-center justify-between">
            <label class="label" for="amount">Amount</label>
            <?php if ($canWithdraw): ?>
                <button type="button" class="action-link mb-1.5" data-max="<?php echo htmlspecialchars((string) $ceiling); ?>">Withdraw all</button>
            <?php endif; ?>
        </div>
        <div class="relative">
            <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xl font-bold text-muted-foreground"><?php echo htmlspecialchars($symbol); ?></span>
            <input class="input amount min-h-14 pl-10 text-2xl font-extrabold" id="amount" type="number" name="amount"
                   step="0.01" inputmode="decimal" required
                   min="<?php echo htmlspecialchars((string) $minimumRedeem); ?>"
                   max="<?php echo htmlspecialchars((string) $ceiling); ?>"
                   value="<?php echo htmlspecialchars((string) ($canWithdraw ? $minimumRedeem : '')); ?>"
                   <?php echo $canWithdraw ? '' : 'disabled'; ?>>
        </div>

        <p class="mt-3 mb-0 text-xs text-muted-foreground">
            <?php if ($canWithdraw): ?>
                Smallest withdrawal is <?php echo format_money($minimumRedeem); ?>.
            <?php else: ?>
                You need at least <?php echo format_money($minimumRedeem); ?> in your wallet to withdraw.
            <?php endif; ?>
        </p>

        <button class="btn btn-block mt-5 min-h-12 text-base" type="submit"<?php echo $canWithdraw ? '' : ' disabled'; ?>>Withdraw</button>
    </form>
</div>

<script>
(function () {
    var amount = document.getElementById('amount');
    var all = document.querySelector('[data-max]');
    if (all) {
        all.addEventListener('click', function () { amount.value = all.getAttribute('data-max'); amount.focus(); });
    }
    document.getElementById('redeem-form').addEventListener('submit', function (event) {
        var button = event.target.querySelector('[type="submit"]');
        button.disabled = true;
        button.textContent = 'Sending…';
    });
    window.addEventListener('pageshow', function () {
        var button = document.querySelector('#redeem-form [type="submit"]');
        if (button && button.textContent === 'Sending…') { button.disabled = false; button.textContent = 'Withdraw'; }
    });
})();
</script>
<?php
fe_stop();
