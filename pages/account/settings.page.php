<?php

$method = get_request_method();

if ($method !== 'GET') {
    throw new Exception("404");
}

$data = AccountModule_settings();
if (!is_array($data)) {
    return;
}
extract($data);
fe_start($data);
?>
<?php
// What was typed after a rejected save wins over what is stored, so nothing is lost.
$value = function ($field) use ($old, $account) {
    return array_key_exists($field, $old) ? (string) $old[$field] : (string) ($account[$field] ?? '');
};
$fieldError = function ($field) use ($errors) {
    return isset($errors[$field]) ? (string) $errors[$field] : '';
};
$inputClass = function ($field) use ($errors) {
    return 'input' . (isset($errors[$field]) ? ' border-destructive' : '');
};
?>

<?php load_template('page_header', [
    'title' => 'Settings',
    'subtitle' => 'Your details, security and help.',
    'back_href' => url('/account'),
    'back_label' => 'Back to account',
], ''); ?>

<div class="mx-auto grid max-w-3xl gap-5">

    <section class="card">
        <?php load_template('card_title', ['icon' => 'fa-user', 'title' => 'Personal details', 'subtitle' => 'Used to speed up checkout and delivery'], ''); ?>
        <form method="post" action="<?php echo url('/account/update'); ?>" novalidate>
            <?php csrf_field(); ?>
            <div class="field">
                <label class="label" for="set-name">Full name</label>
                <input class="<?php echo $inputClass('name'); ?>" id="set-name" name="name" type="text" autocomplete="name"
                       value="<?php echo htmlspecialchars($value('name')); ?>"
                       <?php echo $fieldError('name') !== '' ? 'aria-invalid="true" aria-describedby="set-name-error"' : ''; ?>>
                <?php if ($fieldError('name') !== ''): ?>
                    <p class="mt-1.5 mb-0 text-sm text-destructive" id="set-name-error" role="alert"><?php echo htmlspecialchars($fieldError('name')); ?></p>
                <?php endif; ?>
            </div>
            <div class="field">
                <label class="label" for="set-phone">Phone number</label>
                <input class="<?php echo $inputClass('phone'); ?>" id="set-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel"
                       value="<?php echo htmlspecialchars($value('phone')); ?>" placeholder="e.g. 0803 000 0000"
                       <?php echo $fieldError('phone') !== '' ? 'aria-invalid="true" aria-describedby="set-phone-error"' : ''; ?>>
                <?php if ($fieldError('phone') !== ''): ?>
                    <p class="mt-1.5 mb-0 text-sm text-destructive" id="set-phone-error" role="alert"><?php echo htmlspecialchars($fieldError('phone')); ?></p>
                <?php endif; ?>
            </div>
            <div class="field">
                <label class="label" for="set-address">Delivery address</label>
                <textarea class="<?php echo $inputClass('address'); ?>" id="set-address" name="address" rows="3" autocomplete="street-address"
                          placeholder="Street, area, city, state"
                          <?php echo $fieldError('address') !== '' ? 'aria-invalid="true" aria-describedby="set-address-error"' : ''; ?>><?php echo htmlspecialchars($value('address')); ?></textarea>
                <?php if ($fieldError('address') !== ''): ?>
                    <p class="mt-1.5 mb-0 text-sm text-destructive" id="set-address-error" role="alert"><?php echo htmlspecialchars($fieldError('address')); ?></p>
                <?php else: ?>
                    <p class="mt-1.5 mb-0 text-xs text-muted-foreground">One address is saved on your account. You can still change it at checkout.</p>
                <?php endif; ?>
            </div>
            <button class="btn btn-block sm:w-auto" type="submit">Save details</button>
        </form>
    </section>

    <section class="card">
        <?php load_template('card_title', ['icon' => 'fa-envelope', 'title' => 'Email', 'subtitle' => 'Where we send codes and receipts'], ''); ?>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="m-0 min-w-0 break-all text-sm font-semibold text-foreground"><?php echo htmlspecialchars($account['email']); ?></p>
            <?php if ($verified): ?>
                <span class="pill paid"><i class="fas fa-circle-check" aria-hidden="true"></i> Verified</span>
            <?php else: ?>
                <span class="pill pending">Not verified</span>
            <?php endif; ?>
        </div>
        <?php if (!$verified): ?>
            <p class="mt-3 mb-3 text-sm text-muted-foreground">Verify your email to pay, add money and use Pay later.</p>
            <a class="btn btn-ghost btn-sm" href="<?php echo url('/verify'); ?>">Verify email</a>
        <?php endif; ?>
    </section>

    <section class="card">
        <?php load_template('card_title', ['icon' => 'fa-lock', 'title' => 'Security', 'subtitle' => 'Keep your account safe'], ''); ?>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="m-0 min-w-0 flex-1 text-sm text-muted-foreground">To change your password, we email you a reset code.</p>
            <a class="btn btn-ghost btn-sm" href="<?php echo url('/forgot'); ?>">Reset password</a>
        </div>
    </section>

    <section class="card card-flush" aria-labelledby="settings-links">
        <h2 class="sr-only" id="settings-links">Payments, credit and help</h2>
        <ul class="m-0 list-none divide-y p-0">
            <?php
            $links = [
                ['icon' => 'fa-wallet', 'label' => 'Wallet', 'note' => format_money((float) $balance) . ' available', 'href' => '/wallet'],
                ['icon' => 'fa-calendar-check', 'label' => 'Pay later', 'note' => 'Your credit status and instalments', 'href' => '/bnpl'],
                ['icon' => 'fa-life-ring', 'label' => 'Help and support', 'note' => 'Questions about an order or payment', 'href' => '/support'],
            ];
            ?>
            <?php foreach ($links as $link): ?>
                <li>
                    <a class="flex min-h-14 items-center gap-3 p-4 hover:bg-accent hover:no-underline" href="<?php echo url($link['href']); ?>">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary-soft text-primary">
                            <i class="fas <?php echo $link['icon']; ?>" aria-hidden="true"></i>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-bold text-foreground"><?php echo htmlspecialchars($link['label']); ?></span>
                            <span class="block truncate text-xs text-muted-foreground"><?php echo htmlspecialchars($link['note']); ?></span>
                        </span>
                        <i class="fas fa-chevron-right text-xs text-muted-foreground" aria-hidden="true"></i>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <form method="post" action="<?php echo url('/logout'); ?>">
        <?php csrf_field(); ?>
        <button class="btn btn-ghost btn-block sm:w-auto" type="submit"><i class="fas fa-arrow-right-from-bracket" aria-hidden="true"></i> Sign out</button>
    </form>
</div>

<?php
fe_stop();