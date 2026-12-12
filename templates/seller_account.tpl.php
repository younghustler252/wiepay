<?php // A seller's account page: their details only. Orders, instalments and
// top ups belong to customer accounts. ?>
<div class="mx-auto max-w-xl">
    <?php load_template('components/page_header', [
        'title' => 'Your account',
        'subtitle' => $account['phone'] . ' · Seller account',
    ], ''); ?>
        <form class="card" method="POST" action="<?php echo url('/account/update'); ?>">
            <?php csrf_field(); ?>

            <?php load_template('components/card_title', [
                'icon' => 'fa-user',
                'title' => 'Your details',
                'subtitle' => 'Your sign in and contact details',
            ], ''); ?>

            <div class="field">
                <label class="label" for="name">Full name</label>
                <input class="input" id="name" type="text" name="name" required autocomplete="name"
                       value="<?php echo htmlspecialchars($account['name']); ?>">
            </div>

            <div class="field">
                <label class="label" for="phone">Phone (used to sign in)</label>
                <input class="input" id="phone" type="tel" data-phone name="phone" inputmode="tel" autocomplete="tel" required
                       value="<?php echo htmlspecialchars($account['phone']); ?>">
            </div>

            <div class="field">
                <label class="label" for="current_password">Current password <span class="font-normal text-muted-foreground">(only to change your number)</span></label>
                <input class="input" id="current_password" type="password" name="current_password" autocomplete="current-password">
            </div>

            <div class="field">
                <label class="label" for="email">Email <span class="font-normal text-muted-foreground">(optional)</span></label>
                <input class="input" id="email" type="email" name="email" autocomplete="email"
                       value="<?php echo htmlspecialchars((string) $account['email']); ?>">
            </div>

            <div class="field">
                <label class="label" for="address">Address</label>
                <textarea data-address="<?php echo url('/address/search'); ?>" class="input" id="address" name="address" rows="3" autocomplete="street-address"><?php echo htmlspecialchars($account['address']); ?></textarea>
            </div>

            <button class="btn btn-block" type="submit">Save details</button>
        </form>
</div>
