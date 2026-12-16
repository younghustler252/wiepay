<?php

function AccountModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup('verification', 'Email verification',
            'The one time codes that prove an address, both for a new account and for a forgotten password.', 25);
        $settingFilter->add('verification', 'verification.code_length', 'Code length', 'number', '6',
            [], 'How many digits are emailed. Between four and ten.');
        $settingFilter->add('verification', 'verification.expires_minutes', 'Code lasts for (minutes)', 'number', '15');
        $settingFilter->add('verification', 'verification.resend_seconds', 'Wait between codes (seconds)', 'number', '60',
            [], 'How long somebody must wait before another code can be sent to the same address.');
        $settingFilter->add('verification', 'verification.max_attempts', 'Guesses allowed', 'number', '5',
            [], 'A code is thrown away once it has been guessed at this many times.');
    }

function AccountModule_NavigationFilter(NavigationFilter $navigationFilter)
{
        if (User_isLoggedIn()){
            if (!User_isVerified(User_id())){
                $navigationFilter->addLink('Verify email', '/verify', 55, 'GET', ['group' => 'account']);
            }

            $navigationFilter->addLink('Account', '/account', 60, 'GET', ['group' => 'account']);
            $navigationFilter->addLink('Orders', '/orders', 62, 'GET', ['group' => 'account']);
            $navigationFilter->addLink('Settings', '/account/settings', 64, 'GET', ['group' => 'account']);
            $navigationFilter->addLink('Sign out', '/logout', 90, 'POST', ['group' => 'account']);
            return;
        }

        $navigationFilter->addLink('Sign in', '/login', 60, 'GET', ['group' => 'account']);
        $navigationFilter->addLink('Create account', '/register', 70, 'GET', ['group' => 'account']);
    }

function AccountModule_registerForm()
{
        if (AccountModule_redirectWhenSignedIn()){
            return;
        }

        return [
            'flash' => take_flash(),
            'email' => (string) (get_request_param('email') ?? ''),
        ];
    }

function AccountModule_register()
{
        $email = (string) (get_request_param('email') ?? '');

        try {
            $password = new Password((string) (get_request_param('password') ?? ''));
            $emailValue = new Email($email);

            User_register(
                new Name((string) (get_request_param('name') ?? '')),
                $emailValue,
                $password,
                new Phone((string) (get_request_param('phone') ?? '')),
                new Address((string) (get_request_param('address') ?? ''))
            );

            $account = User_login($emailValue, $password);

            // The account exists either way. If the code could not be issued the
            // verify page says so and offers to send another, which is a better
            // place to land than a registration form with a filled in account
            // behind it.
            try {
                User_startVerification((int) $account['id']);
                set_flash('Your account is ready. Enter the code we emailed to ' . $email . ' to finish.', 'success');
            } catch (Exception $e) {
                set_flash('Your account is ready, but the code did not go out: ' . $e->getMessage(), 'error');
            }

            redirect('/verify');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/register?email=' . urlencode($email));
        }
    }

// The page a new customer lands on, and where anyone who signed in without// finishing is sent back to.
function AccountModule_verifyForm()
{
        $account = User_current();

        if ($account === null){
            set_flash('Sign in to verify your email address', 'error');
            redirect('/login?next=/verify');
            return;
        }

        if (User_isVerified($account)){
            set_flash('Your email address is already verified', 'success');
            redirect('/account');
            return;
        }

        $open = Verification_open((int) $account['id'], 'account');

        return [
            'account' => $account,
            'settings' => Verification_settings(),
            'expiresAt' => $open === null ? '' : $open['expires_at'],
            'resendIn' => Verification_secondsUntilResend((int) $account['id'], 'account'),
            'flash' => take_flash(),
        ];
    }

function AccountModule_verify()
{
        $account = User_current();

        if ($account === null){
            redirect('/login?next=/verify');
            return;
        }

        try {
            User_verifyWithCode(
                (int) $account['id'],
                new VerificationCode((string) (get_request_param('code') ?? ''))
            );
            set_flash('Your email address is verified. Your wallet is open for business.', 'success');
            redirect('/account');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/verify');
        }
    }

function AccountModule_resend()
{
        $account = User_current();

        if ($account === null){
            redirect('/login?next=/verify');
            return;
        }

        try {
            User_startVerification((int) $account['id']);
            set_flash('A new code is on its way to ' . $account['email'], 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/verify');
    }

function AccountModule_forgotForm()
{
        return [
            'email' => (string) (get_request_param('email') ?? ''),
            'flash' => take_flash(),
        ];
    }

// The answer is the same whether or not the address is on record, so this// cannot be used to find out who banks here.
function AccountModule_forgot()
{
        $email = (string) (get_request_param('email') ?? '');

        try {
            $emailValue = new Email($email);
            User_startPasswordReset($emailValue);
            $email = $emailValue->value();
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/forgot?email=' . urlencode($email));
            return;
        }

        set_flash('If that address has an account, a reset code is on its way to it.', 'success');
        redirect('/reset?email=' . urlencode($email));
    }

function AccountModule_resetForm()
{
        return [
            'email' => (string) (get_request_param('email') ?? ''),
            'settings' => Verification_settings(),
            'flash' => take_flash(),
        ];
    }

function AccountModule_reset()
{
        $email = (string) (get_request_param('email') ?? '');

        try {
            $emailValue = new Email($email);
            User_resetPasswordWithCode(
                $emailValue,
                new VerificationCode((string) (get_request_param('code') ?? '')),
                new Password((string) (get_request_param('password') ?? ''))
            );

            set_flash('Your password is changed. Sign in with it.', 'success');
            redirect('/login?email=' . urlencode($emailValue->value()));
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/reset?email=' . urlencode($email));
        }
    }

function AccountModule_loginForm()
{
        if (AccountModule_redirectWhenSignedIn()){
            return;
        }

        return [
            'flash' => take_flash(),
            'email' => (string) (get_request_param('email') ?? ''),
            'next' => local_path((string) (get_request_param('next') ?? ''), '/account'),
        ];
    }

function AccountModule_login()
{
        $email = (string) (get_request_param('email') ?? '');
        // Where to land when nothing asked for a particular page: staff go to the
        // back office, approved sellers to their store, everyone else to their account.
        // The form always carries /account as its default, which means "no preference".
        $asked = trim((string) (get_request_param('next') ?? ''));
        if ($asked === '/account'){
            $asked = '';
        }
        $next = local_path($asked, '/account');

        try {
            $account = User_login(
                new Email($email),
                new Password((string) (get_request_param('password') ?? ''))
            );
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/login?email=' . urlencode($email));
            return;
        }

        if ($account === null){
            set_flash('That email and password do not match an account', 'error');
            redirect('/login?email=' . urlencode($email));
            return;
        }

        if (!User_isVerified($account)){
            set_flash('Welcome back, ' . $account['name'] . '. Finish verifying your email address first.', 'success');
            redirect('/verify');
            return;
        }

        set_flash('Welcome back, ' . $account['name'], 'success');
        redirect($asked === '' ? AccountModule_homeFor($account) : $next);
    }

function AccountModule_homeFor(array $account)
{
        $id = (int) $account['id'];

        if (Access_userCan($id, 'backoffice.access')){
            return '/admin';
        }

        $merchant = Merchant_findByUser($id);
        if ($merchant !== null && $merchant !== false && $merchant['status'] == 'approved'){
            return '/merchant';
        }

        return '/account';
    }

function AccountModule_logout()
{
        User_logout();

        set_flash('You are signed out', 'success');
        redirect('/products');
    }

function AccountModule_index()
{
        $account = User_current();

        if ($account === null){
            set_flash('Sign in to see your account', 'error');
            redirect('/login?next=/account');
            return;
        }

        $userId = (int) $account['id'];
        $orders = Order_annotateOrders(Order_forUser($userId));
        $plans = Bnpl_forUser($userId);
        $centre = BnplModule_centre($account);

        return [
            'account' => $account,
            'verified' => User_isVerified($account),
            'onboarded' => AccountModule_onboardingComplete($account),
            'centre' => $centre,
            'inviteVisible' => BnplModule_inviteVisible($account, $centre),
            'balance' => Wallet_balance($userId),
            'orders' => $orders,
            'orderMeta' => AccountModule_orderMeta($orders),
            'plans' => $plans,
            'nextDue' => AccountModule_nextDue($plans),
            'spent' => Order_totalPaid($userId),
            'flash' => take_flash(),
        ];
    }

// The earliest instalment still owed across plans that are still running.
function AccountModule_nextDue(array $plans)
{
        $next = null;

        foreach ($plans as $plan){
            if (!in_array($plan['status'], ['pending', 'active'], true)){
                continue;
            }

            foreach ($plan['installments'] as $installment){
                if ($installment['status'] == 'paid'){
                    continue;
                }

                if ($next === null || $installment['due_at'] < $next['due_at']){
                    $next = [
                        'amount' => (float) $installment['amount'],
                        'due_at' => $installment['due_at'],
                    ];
                }
            }
        }

        return $next;
    }

// How many things each order holds and the first few product pictures, so the
// list can show what was bought instead of only a reference.
function AccountModule_orderMeta(array $orders)
{
        $itemsByOrder = [];
        $productIds = [];

        foreach ($orders as $order){
            $items = Order_items((int) $order['id']);
            $itemsByOrder[(int) $order['id']] = $items;

            foreach (array_slice($items, 0, 3) as $item){
                $productIds[] = (int) $item['product_id'];
            }
        }

        $images = ProductImage_primaryForProducts($productIds);
        $meta = [];

        foreach ($itemsByOrder as $orderId => $items){
            $pictures = [];
            $count = 0;

            foreach ($items as $position => $item){
                $count += (int) $item['quantity'];

                if ($position < 3 && isset($images[(int) $item['product_id']])){
                    $pictures[] = (int) $images[(int) $item['product_id']]['id'];
                }
            }

            // "Solar lantern +2 more": enough to recognise the order without opening it.
            $names = [];
            foreach ($items as $item){
                $names[] = (string) $item['name'];
            }
            $summary = empty($names) ? '' : $names[0] . (count($names) > 1 ? ' +' . (count($names) - 1) . ' more' : '');

            $meta[$orderId] = ['count' => $count, 'images' => $pictures, 'summary' => $summary];
        }

        return $meta;
    }

// The lifecycle groups a customer filters their orders by. They are derived from the
// two statuses an order already carries (payment and fulfilment); nothing is stored.
function AccountModule_orderGroups()
{
        return [
            'all' => 'All',
            'awaiting' => 'Awaiting payment',
            'active' => 'In progress',
            'delivered' => 'Delivered',
            'closed' => 'Cancelled or failed',
        ];
    }

function AccountModule_orderGroup(array $order)
{
        $payment = (string) $order['status'];
        $fulfillment = (string) ($order['fulfillment_status'] ?? 'unassigned');

        if ($payment == 'pending'){
            return 'awaiting';
        }

        if ($payment == 'failed' || $fulfillment == 'cancelled'){
            return 'closed';
        }

        return $fulfillment == 'delivered' ? 'delivered' : 'active';
    }

// The customer's own orders, newest first, optionally narrowed to one lifecycle group.
// Only orders whose user_id is this customer are ever read, so nobody sees another
// person's purchases by editing the query string.
function AccountModule_orders()
{
        $account = User_current();

        if ($account === null){
            set_flash('Sign in to see your orders', 'error');
            redirect('/login?next=/orders');
            return;
        }

        $groups = AccountModule_orderGroups();
        $selected = (string) (get_request_param('status') ?? 'all');
        if (!isset($groups[$selected])){
            $selected = 'all';
        }

        $orders = Order_annotateOrders(Order_forUser((int) $account['id'], 100));

        $counts = array_fill_keys(array_keys($groups), 0);
        $shown = [];
        foreach ($orders as $order){
            $group = AccountModule_orderGroup($order);
            $counts['all']++;
            $counts[$group]++;
            if ($selected == 'all' || $selected == $group){
                $shown[] = $order;
            }
        }

        return [
            'account' => $account,
            'orders' => $shown,
            'orderMeta' => AccountModule_orderMeta($shown),
            'groups' => $groups,
            'counts' => $counts,
            'selected' => $selected,
            'flash' => take_flash(),
        ];
    }

// Delivery details are complete when the customer has given a phone number and an
// address. This is what "finished the normal onboarding" means for the Pay later
// invitation, and it is read from the profile rather than remembered anywhere.
function AccountModule_onboardingComplete(array $account)
{
        return User_isVerified($account)
            && trim((string) $account['phone']) !== ''
            && trim((string) $account['address']) !== '';
    }

function AccountModule_settings()
{
        $account = User_current();

        if ($account === null){
            set_flash('Sign in to manage your account', 'error');
            redirect('/login?next=/account/settings');
            return;
        }

        // A rejected save leaves the field errors and what was typed in the session for
        // exactly one request, so the form can explain itself without a second query.
        $errors = get_session('settings_errors') ?: [];
        $old = get_session('settings_old') ?: [];
        forget_session('settings_errors');
        forget_session('settings_old');

        return [
            'account' => $account,
            'verified' => User_isVerified($account),
            'errors' => $errors,
            'old' => $old,
            'balance' => Wallet_balance((int) $account['id']),
            'flash' => take_flash(),
        ];
    }

function AccountModule_update()
{
        $account = User_current();

        if ($account === null){
            redirect('/login?next=/account/settings');
            return;
        }

        $input = [
            'name' => (string) (get_request_param('name') ?? ''),
            'phone' => (string) (get_request_param('phone') ?? ''),
            'address' => (string) (get_request_param('address') ?? ''),
        ];

        // Each value is validated on its own so the form can say which field is wrong.
        $errors = [];
        $values = [];
        $builders = [
            'name' => function ($value) { return new Name($value); },
            'phone' => function ($value) { return new Phone($value); },
            'address' => function ($value) { return new Address($value); },
        ];
        foreach ($builders as $field => $build){
            try {
                $values[$field] = $build($input[$field]);
            } catch (Exception $e) {
                $errors[$field] = $e->getMessage();
            }
        }

        if (!empty($errors)){
            set_session('settings_errors', $errors);
            set_session('settings_old', $input);
            set_flash('Some details need another look', 'error');
            redirect('/account/settings');
            return;
        }

        try {
            User_updateProfile((int) $account['id'], $values['name'], $values['phone'], $values['address']);
            set_flash('Your details are saved', 'success');
        } catch (Exception $e) {
            set_session('settings_old', $input);
            set_flash($e->getMessage(), 'error');
        }

        redirect('/account/settings');
    }

function AccountModule_redirectWhenSignedIn()
{
        if (User_isLoggedIn()){
            redirect('/account');
            return true;
        }

        return false;
    }