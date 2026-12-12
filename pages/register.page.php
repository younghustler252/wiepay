<?php

$method = get_request_method();

if ($method === 'POST') {
    AccountModule_register();
    return;
}

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = AccountModule_registerForm();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<div class="mx-auto grid max-w-xl gap-6 lg:max-w-5xl lg:grid-cols-2 lg:gap-10">
    <?php
    $authPanel = [
        'title'  => 'One account for everything you buy.',
        'text'   => 'Sign up once and check out faster every time.',
        'points' => [
            ['fa-wallet', 'A wallet you can pay from'],
            ['fa-calendar-check', 'Split eligible orders into instalments'],
            ['fa-box', 'Your full order history'],
        ],
    ];
    if ($audience == 'seller') {
        $authPanel = [
            'title'  => 'Sell to people who are ready to buy.',
            'text'   => 'A seller account is separate from a shopping account.',
            'points' => [
                ['fa-mobile-screen', 'Confirm your phone number'],
                ['fa-id-card', 'Send your ID and bank account'],
                ['fa-circle-check', 'List products once approved'],
            ],
        ];
    }
    include 'templates/auth-panel.tpl.php';
    ?>

    <div class="card sm:p-8 lg:p-10">
        <?php load_template('components/steps', ['steps' => $audience == 'seller' ? ['Account', 'Verify phone', 'Your business'] : ['Account', 'Verify phone'], 'current' => 0], ''); ?>
        <h1 class="font-display text-2xl font-extrabold text-foreground sm:text-3xl"><?php echo $audience == 'seller' ? 'Create your seller account' : 'Create your account'; ?></h1>
        <p class="muted mt-2 text-sm"><?php echo $audience == 'seller' ? 'Start with your phone and a password. Your business details come after the code.' : 'Phone and password are all we need. Delivery information can wait until you check out.'; ?></p>

        <form id="register-form" class="mt-7" method="POST" action="<?php echo url($base . '/register'); ?>" novalidate>
            <?php csrf_field(); ?>

            <div class="field">
                <label class="label" for="name">Full name</label>
                <input class="input aria-invalid:border-destructive aria-invalid:ring-destructive/15" id="name" type="text" name="name" required minlength="2"
                       autocomplete="name" aria-describedby="name-error" autofocus>
                <p id="name-error" class="mt-1.5 hidden text-xs font-semibold text-destructive" role="alert"></p>
            </div>

            <div class="field">
                <label class="label" for="phone">Phone number</label>
                <input class="input aria-invalid:border-destructive aria-invalid:ring-destructive/15" id="phone" type="tel" data-phone name="phone" required
                       autocomplete="tel" inputmode="tel" placeholder="0803 123 4567" aria-describedby="phone-error"
                       value="<?php echo htmlspecialchars($phone); ?>">
                <p id="phone-error" class="mt-1.5 hidden text-xs font-semibold text-destructive" role="alert"></p>
            </div>

            <div class="field">
                <label class="label" for="email">Email address <span class="font-normal text-muted-foreground">(optional)</span></label>
                <input class="input aria-invalid:border-destructive aria-invalid:ring-destructive/15" id="email" type="email" name="email"
                       autocomplete="email" inputmode="email" aria-describedby="email-error"
                       value="<?php echo htmlspecialchars($email); ?>">
                <p id="email-error" class="mt-1.5 hidden text-xs font-semibold text-destructive" role="alert"></p>
            </div>

            <div class="field">
                <label class="label" for="password">Password</label>
                <div class="relative">
                    <input class="input pr-12 aria-invalid:border-destructive aria-invalid:ring-destructive/15" id="password" type="password" name="password" required minlength="8"
                           autocomplete="new-password" aria-describedby="password-error strength-label">
                    <button type="button" data-password-toggle="password" aria-label="Show password" aria-pressed="false"
                            class="absolute right-1 top-1/2 inline-flex h-10 w-10 -translate-y-1/2 cursor-pointer items-center justify-center rounded-lg bg-transparent text-muted-foreground hover:text-primary">
                        <i class="fas fa-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <p id="password-error" class="mt-1.5 hidden text-xs font-semibold text-destructive" role="alert"></p>
                <div class="mt-3 flex items-center gap-3">
                    <div class="flex flex-1 gap-1.5" aria-hidden="true">
                        <span data-bar class="h-1.5 flex-1 rounded-full bg-muted transition-colors"></span>
                        <span data-bar class="h-1.5 flex-1 rounded-full bg-muted transition-colors"></span>
                        <span data-bar class="h-1.5 flex-1 rounded-full bg-muted transition-colors"></span>
                        <span data-bar class="h-1.5 flex-1 rounded-full bg-muted transition-colors"></span>
                    </div>
                    <p id="strength-label" class="m-0 w-28 text-right text-xs font-bold text-muted-foreground" aria-live="polite">8+ characters</p>
                </div>
            </div>

            <button class="btn btn-block mt-7 min-h-12 text-base" type="submit">Continue</button>
            <p class="mt-3 mb-0 text-center text-xs text-muted-foreground">We will text you a code to confirm your number.</p>
        </form>

        <p class="mt-6 text-center text-sm text-muted-foreground">
            Already registered?
            <a class="font-bold text-primary hover:underline" href="<?php echo url($base . '/login'); ?>">Sign in</a>
        </p>
    </div>
</div>

<script>
    (function () {
        var form = document.getElementById('register-form');
        var submit = form.querySelector('[type="submit"]');
        var submitLabel = submit.textContent;
        var password = document.getElementById('password');
        var bars = document.querySelectorAll('[data-bar]');
        var strengthLabel = document.getElementById('strength-label');
        var levels = [
            { text: '8+ characters', color: '' },
            { text: 'Weak', color: 'var(--destructive)' },
            { text: 'Fair', color: 'var(--warning)' },
            { text: 'Good', color: 'var(--info)' },
            { text: 'Strong', color: 'var(--success)' }
        ];
        var messages = {
            name: { valueMissing: 'Enter your full name.', tooShort: 'Use at least 2 characters.' },
            phone: { valueMissing: 'Enter your phone number.' },
            email: { typeMismatch: 'Enter a valid email address, like name@example.com.' },
            password: { valueMissing: 'Create a password.', tooShort: 'Use at least 8 characters.' }
        };

        function messageFor(input) {
            var state = input.validity;
            if (state.valid) { return ''; }
            var set = messages[input.id] || {};
            if (state.valueMissing) { return set.valueMissing || 'This field is required.'; }
            if (state.typeMismatch) { return set.typeMismatch || 'Enter a valid value.'; }
            if (state.tooShort) { return set.tooShort || 'This value is too short.'; }
            return input.validationMessage;
        }
        function show(input) {
            var slot = document.getElementById(input.id + '-error');
            var message = messageFor(input);
            if (message) {
                input.setAttribute('aria-invalid', 'true');
                slot.textContent = message;
                slot.classList.remove('hidden');
            } else {
                input.removeAttribute('aria-invalid');
                slot.textContent = '';
                slot.classList.add('hidden');
            }
        }
        function strength(v) {
            if (v === '') { return 0; }
            var met = 0;
            if (v.length >= 8) { met++; }
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) { met++; }
            if (/\d/.test(v)) { met++; }
            if (/[^A-Za-z0-9\s]/.test(v) || v.length >= 12) { met++; }
            return v.length >= 8 ? Math.max(met, 1) : 1;
        }
        function meter() {
            var level = strength(password.value);
            bars.forEach(function (bar, i) { bar.style.background = i < level ? levels[level].color : ''; });
            strengthLabel.textContent = levels[level].text;
        }

        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            var input = document.getElementById(button.getAttribute('data-password-toggle'));
            button.addEventListener('click', function () {
                var reveal = input.type === 'password';
                input.type = reveal ? 'text' : 'password';
                button.setAttribute('aria-pressed', reveal ? 'true' : 'false');
                button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
                button.firstElementChild.className = 'fas ' + (reveal ? 'fa-eye-slash' : 'fa-eye');
            });
        });

        form.querySelectorAll('input:not([type=hidden])').forEach(function (input) {
            input.addEventListener('blur', function () { if (input.value !== '') { show(input); } });
            input.addEventListener('input', function () {
                if (input === password) { meter(); }
                if (input.hasAttribute('aria-invalid')) { show(input); }
            });
        });

        form.addEventListener('submit', function (event) {
            var first = null;
            form.querySelectorAll('input:not([type=hidden])').forEach(function (input) {
                show(input);
                if (!first && !input.validity.valid) { first = input; }
            });
            if (first) { event.preventDefault(); first.focus(); return; }
            submit.disabled = true;
            submit.textContent = 'Sending your code…';
        });
        window.addEventListener('pageshow', function () { submit.disabled = false; submit.textContent = submitLabel; });
    })();
</script>

<?php
fe_stop();