<?php

$method = get_request_method();
// die($method);

if ($method === 'POST') {
    AccountModule_login();
    return;
}

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = AccountModule_loginForm();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<div class="mx-auto grid max-w-xl gap-6 lg:max-w-5xl lg:grid-cols-2 lg:gap-10">
    <?php
    $authPanel = [
        'title'  => 'Pick up where you left off.',
        'text'   => 'Your wallet, orders and saved details are waiting for you.',
        'points' => [
            ['fa-wallet', 'Pay straight from your wallet'],
            ['fa-box', 'Follow every order in one place'],
            ['fa-location-dot', 'Delivery details saved for next time'],
        ],
    ];
    if ($audience == 'seller') {
        $authPanel = [
            'title'  => 'Your shop, your orders, your earnings.',
            'text'   => 'Sign in to the seller side of the platform.',
            'points' => [
                ['fa-box', 'Manage your products'],
                ['fa-store', 'Take payment at your counter'],
                ['fa-wallet', 'Withdraw your earnings'],
            ],
        ];
    }
    include 'templates/auth-panel.tpl.php';
    ?>

    <div class="card flex flex-col justify-center sm:p-8 lg:p-10">
        <h1 class="font-display text-2xl font-extrabold text-foreground sm:text-3xl"><?php echo $audience == 'seller' ? 'Seller sign in' : 'Welcome back'; ?></h1>
        <p class="muted mt-2 text-sm"><?php echo $audience == 'seller' ? 'This is for seller accounts only.' : 'Your wallet and order history live here.'; ?></p>

        <form id="login-form" class="mt-8" method="POST" action="<?php echo url($base . '/login'); ?>">
            <?php csrf_field(); ?>
            <input type="hidden" name="next" value="<?php echo htmlspecialchars($next); ?>">

            <div class="field">
                <label class="label" for="phone">Phone number</label>
                <div class="relative">
                    <i class="fas fa-phone pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-muted-foreground" aria-hidden="true"></i>
                    <input class="input pl-11" id="phone" type="tel" data-phone name="phone" required
                           autocomplete="username" inputmode="tel"
                           placeholder="0803 123 4567"
                           value="<?php echo htmlspecialchars($phone); ?>">
                </div>
            </div>

            <div class="field">
                <div class="flex items-center justify-between">
                    <label class="label" for="password">Password</label>
                    <a class="mb-1.5 text-sm font-bold text-primary hover:underline" href="<?php echo url($base . '/forgot'); ?>">Forgot?</a>
                </div>
                <div class="relative">
                    <i class="fas fa-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-muted-foreground" aria-hidden="true"></i>
                    <input class="input pl-11 pr-12" id="password" type="password" name="password" required
                           autocomplete="current-password"
                           placeholder="Enter your password">
                    <button type="button" data-password-toggle="password" aria-label="Show password" aria-pressed="false"
                            class="absolute right-1 top-1/2 inline-flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg bg-transparent text-muted-foreground hover:text-primary">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <button class="btn btn-block mt-6 min-h-12 text-base" type="submit">Sign in</button>
        </form>

        <p class="mt-6 text-center text-sm text-muted-foreground">
            No account yet?
            <a class="font-bold text-primary hover:underline" href="<?php echo url($base . '/register'); ?>">Create one</a>
        </p>
        <p class="mt-2 text-center text-sm text-muted-foreground">
            <?php if ($audience == 'seller'): ?>
                Shopping instead? <a class="font-bold text-primary hover:underline" href="<?php echo url('/login'); ?>">Customer sign in</a>
            <?php else: ?>
                Selling? <a class="font-bold text-primary hover:underline" href="<?php echo url('/seller/login'); ?>">Seller sign in</a>
            <?php endif; ?>
        </p>
    </div>
</div>

<script>
    (function () {
        var form = document.getElementById('login-form');
        var submit = form.querySelector('[type="submit"]');
        var submitLabel = submit.textContent;

        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            var inputs = button.getAttribute('data-password-toggle').split(' ').map(function (id) {
                return document.getElementById(id);
            });
            button.addEventListener('click', function () {
                var show = inputs[0].type === 'password';
                inputs.forEach(function (input) { input.type = show ? 'text' : 'password'; });
                button.setAttribute('aria-pressed', show ? 'true' : 'false');
                button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                button.firstElementChild.className = 'fas ' + (show ? 'fa-eye-slash' : 'fa-eye');
            });
        });

        form.addEventListener('submit', function () {
            submit.disabled = true;
            submit.textContent = 'Signing in…';
        });

        window.addEventListener('pageshow', function () {
            submit.disabled = false;
            submit.textContent = submitLabel;
        });
    })();
</script>

<?php
fe_stop();