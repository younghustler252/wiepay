<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = WalletModule_index();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php
$isSellerWallet = User_isSeller($account);
$symbol = trim(preg_replace('/[0-9.,\s]/', '', format_money(0)));

$kinds = [
    'topup'      => ['label' => 'Top up',             'icon' => 'fa-arrow-down',         'in' => true],
    'settlement' => ['label' => 'Merchant settlement', 'icon' => 'fa-store',              'in' => true],
    'credit'     => ['label' => 'Credit',             'icon' => 'fa-plus',               'in' => true],
    'redeem'     => ['label' => 'Bank withdrawal',    'icon' => 'fa-building-columns',   'in' => false],
];
$fallbackKind = ['label' => 'Order payment', 'icon' => 'fa-bag-shopping', 'in' => false];

$quick = [];
foreach ([500, 1000, 5000, 10000, 20000] as $candidate) {
    if ($candidate >= $minimum && $candidate <= $maximum) {
        $quick[] = $candidate;
    }
}
$start = !empty($quick) ? $quick[0] : $minimum;
?>

<?php load_template('components/page_header', [
    'title' => 'Wallet',
    'subtitle' => $isSellerWallet ? 'Your earnings, ready to withdraw to your bank' : 'Top up, pay for orders and withdraw to your bank',
], ''); ?>

<?php if (!$verified): ?>
    <a class="mb-5 flex items-center gap-3 rounded-2xl border border-brand-orange/40 bg-brand-orange/10 p-4 text-sm hover:no-underline"
       href="<?php echo url('/verify'); ?>">
        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-orange text-brand-orange-foreground">
            <i class="fas fa-mobile-screen" aria-hidden="true"></i>
        </span>
        <span class="min-w-0 flex-1">
            <strong class="block text-foreground">Verify your phone number to use your wallet</strong>
            <span class="text-muted-foreground">Top ups and payments open as soon as the code is entered.</span>
        </span>
        <i class="fas fa-chevron-right text-xs text-muted-foreground" aria-hidden="true"></i>
    </a>
<?php endif; ?>

<div class="grid items-start gap-5 lg:grid-cols-[minmax(0,22rem)_minmax(0,1fr)] lg:gap-x-8">

    <!-- On a phone both wrappers dissolve, so the five blocks can be reordered:
         balance, add money, activity, payout, code. On desktop they are two columns. -->
    <div class="contents lg:sticky lg:top-24 lg:col-start-1 lg:grid lg:content-start lg:gap-5">

    <div class="order-1 lg:order-none">
        <?php load_template('components/balance_card', [
            'label' => 'Available balance',
            'balance' => $balance,
            'actions' => [
                ...($isSellerWallet ? [] : [['label' => 'Add money', 'href' => '#add-money', 'icon' => 'fa-plus', 'kind' => 'accent', 'focus' => 'amount', 'class' => 'lg:hidden']]),
                ['label' => 'Withdraw', 'href' => url($payoutReady ? '/wallet/redeem' : '/wallet/bank'), 'icon' => 'fa-arrow-up-from-bracket', 'kind' => 'ghost'],
            ],
        ], ''); ?>
    </div>


    <section class="card order-4 lg:order-none" aria-label="Payout account">
        <div class="flex items-center gap-3">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                <i class="fas fa-building-columns" aria-hidden="true"></i>
            </span>
            <div class="min-w-0 flex-1">
                <?php if ($payoutReady): ?>
                    <p class="m-0 truncate text-sm font-bold text-foreground"><?php echo htmlspecialchars($payout['bank_name']); ?></p>
                    <p class="m-0 font-mono text-xs text-muted-foreground">&middot;&middot;&middot;&middot; <?php echo htmlspecialchars(substr((string) $payout['account_number'], -4)); ?></p>
                <?php else: ?>
                    <p class="m-0 text-sm font-bold text-foreground">No payout account yet</p>
                    <p class="m-0 text-xs text-muted-foreground">Add one to withdraw your balance.</p>
                <?php endif; ?>
            </div>
            <a class="action-link shrink-0" href="<?php echo url('/wallet/bank'); ?>">
                <?php echo $payoutReady ? 'Change' : 'Add'; ?>
            </a>
        </div>
    </section>


    <?php if (!$isSellerWallet): ?>
    <details class="card group order-5 p-0 lg:order-none">
        <summary class="flex min-h-14 cursor-pointer list-none items-center gap-3 px-5 [&::-webkit-details-marker]:hidden">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                <i class="fas fa-qrcode" aria-hidden="true"></i>
            </span>
            <span class="min-w-0 flex-1">
                <span class="block text-sm font-bold text-foreground">Wallet code</span>
                <span class="block text-xs text-muted-foreground">Show it to be paid or scanned</span>
            </span>
            <i class="fas fa-chevron-down text-xs text-muted-foreground transition-transform group-open:rotate-180" aria-hidden="true"></i>
        </summary>
        <div class="border-t px-5 py-6 text-center">
            <div class="mx-auto inline-block rounded-2xl border bg-white p-3">
                <?php echo $walletQr; ?>
            </div>
            <p class="mt-4 mb-1 font-mono text-sm font-semibold tracking-widest text-foreground"><?php echo htmlspecialchars($walletCode); ?></p>
            <a class="action-link" href="<?php echo url('/wallet/qr'); ?>">Open as an image</a>
        </div>
    </details>
    <?php endif; ?>

    </div>

    <div class="contents lg:col-start-2 lg:grid lg:min-w-0 lg:content-start lg:gap-8">

    <?php if (!$isSellerWallet): ?>
    <form id="add-money" class="card order-2 scroll-mt-28 lg:order-none" method="POST" action="<?php echo url('/wallet/topup'); ?>">
        <?php csrf_field(); ?>
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="m-0 text-lg font-bold text-primary">Add money</h2>
            <?php if ($simulated): ?>
                <span class="pill pending" title="Payments are approved locally, no card is charged">Test mode</span>
            <?php endif; ?>
        </div>

        <label class="label" for="amount">How much?</label>
        <div class="relative">
            <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-xl font-bold text-muted-foreground"><?php echo htmlspecialchars($symbol); ?></span>
            <input class="input amount min-h-14 pl-10 text-2xl font-extrabold" id="amount" type="number" name="amount"
                   step="0.01" inputmode="decimal" required
                   min="<?php echo htmlspecialchars((string) $minimum); ?>"
                   max="<?php echo htmlspecialchars((string) $maximum); ?>"
                   value="<?php echo htmlspecialchars((string) $start); ?>">
        </div>

        <?php if (!empty($quick)): ?>
            <div class="mt-3 flex flex-wrap gap-2" role="group" aria-label="Quick amounts">
                <?php foreach ($quick as $amountOption): ?>
                    <button type="button" class="chip<?php echo $amountOption == $start ? ' active' : ''; ?>" data-amount="<?php echo (int) $amountOption; ?>">
                        <?php echo format_money($amountOption); ?>
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <button class="btn btn-block mt-5 min-h-12 text-base" type="submit"<?php echo $verified ? '' : ' disabled'; ?>>
            <i class="fas fa-lock text-xs" aria-hidden="true"></i>
            <?php echo $simulated ? 'Add money (test)' : 'Pay securely with Paystack'; ?>
        </button>
        <p class="mt-3 mb-0 text-center text-xs text-muted-foreground">
            From <?php echo format_money($minimum); ?> to <?php echo format_money($maximum); ?> per top up.
        </p>
    </form>
    <?php endif; ?>


    <section class="order-3 min-w-0 lg:order-none" aria-label="Wallet activity">
        <?php load_template('components/section_header', ['title' => 'Activity'], ''); ?>

        <?php if (empty($transactions)): ?>
            <?php load_template('components/empty_state', [
                'icon' => 'fa-receipt',
                'title' => 'No activity yet',
                'text' => $isSellerWallet ? 'Earnings and withdrawals will show up here.' : 'Top ups, payments and withdrawals will show up here.',
            ], ''); ?>
        <?php else: ?>
            <ul class="card-flush m-0 list-none divide-y p-0">
                <?php foreach ($transactions as $transaction): ?>
                    <?php
                    $kind = $kinds[$transaction['type']] ?? $fallbackKind;
                    $failed = $transaction['status'] == 'failed';
                    $when = strtotime((string) $transaction['created_at']);
                    ?>
                    <li class="flex items-center gap-3 p-4">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-full <?php echo $kind['in'] ? 'bg-success-soft text-success' : 'bg-muted text-muted-foreground'; ?>">
                            <i class="fas <?php echo $kind['icon']; ?>" aria-hidden="true"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="m-0 truncate text-sm font-semibold text-foreground"><?php echo htmlspecialchars($kind['label']); ?></p>
                            <p class="m-0 truncate text-xs text-muted-foreground">
                                <?php echo $when ? htmlspecialchars(date('j M, g:ia', $when)) : ''; ?>
                                <span class="font-mono">&middot; <?php echo htmlspecialchars(substr((string) $transaction['reference'], -8)); ?></span>
                            </p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="amount m-0 text-sm font-bold <?php echo $failed ? 'text-muted-foreground line-through' : ($kind['in'] ? 'text-success' : 'text-foreground'); ?>">
                                <?php echo $kind['in'] ? '+' : '&minus;'; ?><?php echo format_money((float) $transaction['amount']); ?>
                            </p>
                            <?php if ($transaction['status'] != 'success'): ?>
                                <span class="pill <?php echo htmlspecialchars($transaction['status']); ?> mt-1"><?php echo htmlspecialchars($transaction['status']); ?></span>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
    </div>
</div>

<script>
(function () {
    var amount = document.getElementById('amount');
    if (!amount) { return; }
    var chips = document.querySelectorAll('[data-amount]');
    function sync() {
        chips.forEach(function (chip) {
            chip.classList.toggle('active', parseFloat(amount.value) === parseFloat(chip.getAttribute('data-amount')));
        });
    }
    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            amount.value = chip.getAttribute('data-amount');
            sync();
        });
    });
    amount.addEventListener('input', sync);
    document.querySelectorAll('[data-focus]').forEach(function (link) {
        link.addEventListener('click', function () {
            setTimeout(function () { amount.focus({ preventScroll: true }); amount.select(); }, 250);
        });
    });
    document.getElementById('add-money').addEventListener('submit', function (event) {
        var button = event.target.querySelector('[type="submit"]');
        button.disabled = true;
        button.textContent = 'Redirecting…';
    });
    window.addEventListener('pageshow', function () {
        var button = document.querySelector('#add-money [type="submit"]');
        if (button && button.textContent === 'Redirecting…') { location.reload(); }
    });
})();
</script>

<?php
fe_stop();
