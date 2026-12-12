<?php

$method = get_request_method();

if ($method === 'POST') {
    AccountModule_forgot();
    return;
}

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = AccountModule_forgotForm();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<div class="mx-auto grid max-w-xl gap-6 lg:max-w-5xl lg:grid-cols-2 lg:gap-10">
    <?php
    $authPanel = [
        'title'  => 'Locked out? It happens.',
        'text'   => 'We will text you a short code so you can choose a new password.',
        'points' => [
            ['fa-comment-sms', 'A code goes to the phone number on your account'],
            ['fa-clock', 'It works for a few minutes only'],
            ['fa-shield-halved', 'Your wallet and orders stay untouched'],
        ],
    ];
    include 'templates/auth-panel.tpl.php';
    ?>

    <div class="card flex flex-col justify-center sm:p-8 lg:p-10">
        <span class="mb-4 flex size-12 items-center justify-center rounded-2xl bg-primary-soft text-primary">
            <i class="fas fa-key" aria-hidden="true"></i>
        </span>
        <h1 class="font-display text-2xl font-extrabold text-foreground sm:text-3xl">Forgotten password</h1>
        <p class="muted mt-2 text-sm">
            Give us the number on the account and we will text a code that lets you set a new password.
        </p>

        <form id="forgot-form" class="mt-8" method="POST" action="<?php echo url($base . '/forgot'); ?>">
            <?php csrf_field(); ?>

            <div class="field">
                <label class="label" for="phone">Phone number</label>
                <div class="relative">
                    <i class="fas fa-phone pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-muted-foreground" aria-hidden="true"></i>
                    <input class="input pl-11" id="phone" type="tel" data-phone name="phone" required autofocus
                           autocomplete="tel" inputmode="tel"
                           placeholder="The number you signed up with"
                           value="<?php echo htmlspecialchars($phone); ?>">
                </div>
            </div>

            <button class="btn btn-block mt-6 min-h-12 text-base" type="submit">Text me a code</button>
        </form>

        <p class="mt-6 text-center text-sm text-muted-foreground">
            Remembered it?
            <a class="font-bold text-primary hover:underline" href="<?php echo url($base . '/login'); ?>">Sign in</a>
        </p>
    </div>
</div>

<script>
    (function () {
        var form = document.getElementById('forgot-form');
        var submit = form.querySelector('[type="submit"]');
        var label = submit.textContent;
        form.addEventListener('submit', function () {
            submit.disabled = true;
            submit.textContent = 'Sending…';
        });
        window.addEventListener('pageshow', function () {
            submit.disabled = false;
            submit.textContent = label;
        });
    })();
</script>

<?php
fe_stop();
