<?php

$method = get_request_method();

if ($method === 'POST') {
    AccountModule_verify();
    return;
}

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = AccountModule_verifyForm();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<div class="mx-auto grid max-w-xl gap-6 lg:max-w-5xl lg:grid-cols-2 lg:gap-10">
    <?php
    $authPanel = [
        'title'  => 'One quick step to go.',
        'text'   => 'Confirm your number and your wallet is ready to use.',
        'points' => [
            ['fa-wallet', 'Top up and pay from your wallet'],
            ['fa-calendar-check', 'Split eligible orders into instalments'],
            ['fa-shield-halved', 'Keeps your account safe'],
        ],
    ];
    include 'templates/auth-panel.tpl.php';
    ?>

    <div class="card flex flex-col justify-center sm:p-8 lg:p-10">
        <?php load_template('components/steps', ['steps' => ['Account', 'Verify phone'], 'current' => 1], ''); ?>
        <h1 class="font-display text-2xl font-extrabold text-foreground sm:text-3xl">Check your messages</h1>
        <p class="muted mt-2 text-sm">
            We sent a <?php echo (int) $settings['length']; ?> digit code to
            <span class="break-all font-semibold text-foreground"><?php echo htmlspecialchars($account['phone']); ?></span>.
        </p>

        <form id="verify-form" class="mt-7" method="POST" action="<?php echo url('/verify'); ?>">
            <?php csrf_field(); ?>
            <?php load_template('components/otp_input', ['length' => (int) $settings['length'], 'name' => 'code'], ''); ?>
            <p class="mt-3 mb-0 text-xs text-muted-foreground">
                <?php if ($expiresAt !== ''): ?>
                    Valid until <?php echo htmlspecialchars(date('g:ia', strtotime($expiresAt))); ?> &middot;
                    <?php echo (int) $settings['attempts']; ?> tries
                <?php else: ?>
                    No code is waiting on this account. Send yourself one below.
                <?php endif; ?>
            </p>
            <button class="btn btn-block mt-6 min-h-12 text-base" type="submit">Verify my number</button>
        </form>

        <form class="mt-5 text-center" method="POST" action="<?php echo url('/verify/resend'); ?>">
            <?php csrf_field(); ?>
            <button class="action-link" type="submit">
                <i class="fas fa-rotate-right text-xs" aria-hidden="true"></i> Send another code
            </button>
            <?php if ($resendIn > 0): ?>
                <p class="mt-1 mb-0 text-xs text-muted-foreground">Another can be sent in <?php echo (int) $resendIn; ?> seconds.</p>
            <?php endif; ?>
        </form>

        <p class="mt-6 mb-0 text-center text-xs text-muted-foreground">
            Wrong number? <a class="font-bold text-primary hover:underline" href="<?php echo url('/logout'); ?>" data-no-soft>Start again</a>
        </p>
    </div>
</div>

<script>
    (function () {
        var form = document.getElementById('verify-form');
        var submit = form.querySelector('[type="submit"]');
        var label = submit.textContent;
        form.addEventListener('submit', function (e) {
            if (e.defaultPrevented) { return; }
            submit.disabled = true;
            submit.textContent = 'Verifying…';
        });
        window.addEventListener('pageshow', function () { submit.disabled = false; submit.textContent = label; });
    })();
</script>

<?php
fe_stop();
