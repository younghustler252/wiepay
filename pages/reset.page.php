<?php

$method = get_request_method();

if ($method === 'POST') {
    AccountModule_reset();
    return;
}

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = AccountModule_resetForm();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<div class="mx-auto grid max-w-xl gap-6 lg:max-w-5xl lg:grid-cols-2 lg:gap-10">
    <?php
    $authPanel = [
        'title'  => 'Choose a new password.',
        'text'   => 'Enter the code from your email and pick something only you know.',
        'points' => [
            ['fa-envelope-open-text', 'Check your inbox and spam folder'],
            ['fa-lock', 'Use a password you do not use elsewhere'],
            ['fa-right-to-bracket', 'Then sign in straight away'],
        ],
    ];
    include 'templates/auth-panel.tpl.php';
    ?>

    <div class="card flex flex-col justify-center sm:p-8 lg:p-10">
        <h1 class="font-display text-2xl font-extrabold text-foreground sm:text-3xl">Set a new password</h1>
        <p class="muted mt-2 text-sm">
            Enter the code from the email along with the password you want from now on.
            The code lasts <?php echo (int) $settings['minutes']; ?> minutes.
        </p>

        <form id="reset-form" class="mt-8" method="POST" action="<?php echo url('/reset'); ?>">
            <?php csrf_field(); ?>

            <div class="field">
                <label class="label" for="email">Email address</label>
                <div class="relative">
                    <i class="fas fa-envelope pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-muted-foreground" aria-hidden="true"></i>
                    <input class="input pl-11" id="email" type="email" name="email" required
                           autocomplete="email" inputmode="email"
                           value="<?php echo htmlspecialchars($email); ?>">
                </div>
            </div>

            <div class="field">
                <span class="label">Reset code</span>
                <?php load_template('components/otp_input', ['length' => (int) $settings['length'], 'name' => 'code', 'autosubmit' => false, 'label' => 'Reset code'], ''); ?>
            </div>

            <div class="field">
                <label class="label" for="password">New password</label>
                <div class="relative">
                    <i class="fas fa-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-muted-foreground" aria-hidden="true"></i>
                    <input class="input pl-11 pr-12" id="password" type="password" name="password" required minlength="8"
                           autocomplete="new-password" placeholder="At least 8 characters">
                    <button type="button" data-password-toggle="password" aria-label="Show password" aria-pressed="false"
                            class="absolute right-1 top-1/2 inline-flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg bg-transparent text-muted-foreground hover:text-primary">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <button class="btn btn-block mt-6 min-h-12 text-base" type="submit">Save my new password</button>
        </form>

        <p class="mt-6 text-center text-sm text-muted-foreground">
            No code yet?
            <a class="font-bold text-primary hover:underline"
               href="<?php echo url('/forgot?email=' . urlencode($email)); ?>">Ask for one</a>
        </p>
    </div>
</div>

<script>
    (function () {
        var form = document.getElementById('reset-form');
        var submit = form.querySelector('[type="submit"]');
        var label = submit.textContent;
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            var input = document.getElementById(button.getAttribute('data-password-toggle'));
            button.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.setAttribute('aria-pressed', show ? 'true' : 'false');
                button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                button.firstElementChild.className = 'fas ' + (show ? 'fa-eye-slash' : 'fa-eye');
            });
        });

        form.addEventListener('submit', function () {
            submit.disabled = true;
            submit.textContent = 'Saving…';
        });
        window.addEventListener('pageshow', function () {
            submit.disabled = false;
            submit.textContent = label;
        });
    })();
</script>

<?php
fe_stop();
