<?php

function AccountModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup('verification', 'Email verification',
            'The one time codes that prove an address, both for a new account and for a forgotten password.', 25);
        $settingFilter->add('verification', 'verification.code_length', 'Code length', 'number', '6',
            [], 'How many digits are texted. Between four and ten.');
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
                $navigationFilter->addLink('Verify phone', '/verify', 55, 'GET', ['group' => 'account']);
            }

            $navigationFilter->addLink('Account', '/account', 60, 'GET', ['group' => 'account']);
            $navigationFilter->addLink('Sign out', '/logout', 90, 'POST', ['group' => 'account']);
            return;
        }

        $navigationFilter->addLink('Sign in', '/login', 60, 'GET', ['group' => 'account']);
        $navigationFilter->addLink('Create account', '/register', 70, 'GET', ['group' => 'account']);
    }

// The /seller/... auth pages share these handlers with the customer ones and
// differ only in which kind of account they create or look up.
function AccountModule_audience()
{
        return strpos(trim(get_request_uri(), '/'), 'seller/') === 0 ? 'seller' : 'customer';
    }

function AccountModule_base()
{
        return AccountModule_audience() == 'seller' ? '/seller' : '';
    }

function AccountModule_registerForm()
{
        if (AccountModule_redirectWhenSignedIn()){
            return;
        }

        return [
            'audience' => AccountModule_audience(),
            'base' => AccountModule_base(),
            'flash' => take_flash(),
            'email' => (string) (get_request_param('email') ?? ''),
            'phone' => (string) (get_request_param('phone') ?? ''),
        ];
    }

function AccountModule_register()
{
        $email = (string) (get_request_param('email') ?? '');
        $phone = (string) (get_request_param('phone') ?? '');

        try {
            $password = new Password((string) (get_request_param('password') ?? ''));
            $emailValue = trim($email) === '' ? null : new Email($email);
            $phoneValue = new LoginPhone($phone);

            User_register(
                new Name((string) (get_request_param('name') ?? '')),
                $emailValue,
                $password,
                $phoneValue,
                new Address((string) (get_request_param('address') ?? '')),
                AccountModule_audience()
            );

            $account = User_login($phoneValue, $password, AccountModule_audience());

            // The account exists either way. If the code could not be issued the
            // verify page says so and offers to send another, which is a better
            // place to land than a registration form with a filled in account
            // behind it.
            try {
                User_startVerification((int) $account['id']);
                set_flash('Your account is ready. Enter the code we texted to ' . $phoneValue->value() . ' to finish.', 'success');
            } catch (Exception $e) {
                set_flash('Your account is ready, but the code did not go out: ' . $e->getMessage(), 'error');
            }

            redirect('/verify');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect(AccountModule_base() . '/register?email=' . urlencode($email) . '&phone=' . urlencode($phone));
        }
    }

// The page a new customer lands on, and where anyone who signed in without// finishing is sent back to.
function AccountModule_verifyForm()
{
        $account = User_current();

        if ($account === null){
            set_flash('Sign in to verify your phone number', 'error');
            redirect('/login?next=/verify');
            return;
        }

        if (User_isVerified($account)){
            set_flash('Your phone number is already verified', 'success');
            redirect(AccountModule_homeFor($account));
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
            set_flash(
                User_isSeller($account)
                    ? 'Your phone number is verified.'
                    : 'Your phone number is verified. Your wallet is open for business.',
                'success'
            );
            redirect(AccountModule_homeFor($account));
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
            set_flash('A new code is on its way to ' . $account['phone'], 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/verify');
    }

function AccountModule_forgotForm()
{
        return [
            'audience' => AccountModule_audience(),
            'base' => AccountModule_base(),
            'phone' => (string) (get_request_param('phone') ?? ''),
            'flash' => take_flash(),
        ];
    }

// The answer is the same whether or not the number is on record, so this
// cannot be used to find out who banks here.
function AccountModule_forgot()
{
        $phone = (string) (get_request_param('phone') ?? '');

        try {
            $phoneValue = new LoginPhone($phone);
            User_startPasswordReset($phoneValue, AccountModule_audience());
            $phone = $phoneValue->value();
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect(AccountModule_base() . '/forgot?phone=' . urlencode($phone));
            return;
        }

        set_flash('If that number has an account, a reset code is on its way to it.', 'success');
        redirect(AccountModule_base() . '/reset?phone=' . urlencode($phone));
    }

function AccountModule_resetForm()
{
        return [
            'audience' => AccountModule_audience(),
            'base' => AccountModule_base(),
            'phone' => (string) (get_request_param('phone') ?? ''),
            'settings' => Verification_settings(),
            'flash' => take_flash(),
        ];
    }

function AccountModule_reset()
{
        $phone = (string) (get_request_param('phone') ?? '');

        try {
            $phoneValue = new LoginPhone($phone);
            User_resetPasswordWithCode(
                $phoneValue,
                new VerificationCode((string) (get_request_param('code') ?? '')),
                new Password((string) (get_request_param('password') ?? '')),
                AccountModule_audience()
            );

            set_flash('Your password is changed. Sign in with it.', 'success');
            redirect(AccountModule_base() . '/login?phone=' . urlencode($phoneValue->value()));
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect(AccountModule_base() . '/reset?phone=' . urlencode($phone));
        }
    }

function AccountModule_loginForm()
{
        if (AccountModule_redirectWhenSignedIn()){
            return;
        }

        return [
            'audience' => AccountModule_audience(),
            'base' => AccountModule_base(),
            'flash' => take_flash(),
            'phone' => (string) (get_request_param('phone') ?? ''),
            'next' => local_path((string) (get_request_param('next') ?? ''), '/account'),
        ];
    }

function AccountModule_login()
{
        $phone = trim((string) (get_request_param('phone') ?? ''));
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
                new LoginPhone($phone),
                new Password((string) (get_request_param('password') ?? '')),
                AccountModule_audience()
            );
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect(AccountModule_base() . '/login?phone=' . urlencode($phone));
            return;
        }

        if ($account === null){
            set_flash('Those sign in details do not match an account', 'error');
            redirect(AccountModule_base() . '/login?phone=' . urlencode($phone));
            return;
        }

        if (!User_isVerified($account)){
            set_flash('Welcome back, ' . $account['name'] . '. Finish verifying your phone number first.', 'success');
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

        if (User_isSeller($account)){
            return Merchant_findByUser($id) === null ? '/sell/apply' : '/merchant';
        }

        return '/account';
    }

function AccountModule_logout()
{
        $wasSeller = User_isSeller(User_current());

        User_logout();

        set_flash('You are signed out', 'success');
        redirect($wasSeller ? '/seller/login' : '/products');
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

        return [
            'account' => $account,
            'verified' => User_isVerified($account),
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

            $meta[$orderId] = ['count' => $count, 'images' => $pictures];
        }

        return $meta;
    }

function AccountModule_update()
{
        $account = User_current();

        if ($account === null){
            redirect('/login?next=/account');
            return;
        }

        try {
            User_updateProfile(
                (int) $account['id'],
                new Name((string) (get_request_param('name') ?? '')),
                new LoginPhone((string) (get_request_param('phone') ?? '')),
                new Address((string) (get_request_param('address') ?? '')),
                trim((string) (get_request_param('email') ?? '')) === '' ? null : new Email((string) get_request_param('email')),
                (string) (get_request_param('current_password') ?? '')
            );

            if (!User_isVerified((int) $account['id']) && User_isVerified($account)){
                try {
                    User_startVerification((int) $account['id']);
                    set_flash('Enter the code we texted to your new number', 'success');
                } catch (Exception $e) {
                    set_flash('Your number is changed. ' . $e->getMessage(), 'error');
                }

                redirect('/verify');
                return;
            }

            set_flash('Your details are saved', 'success');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/account');
    }

// A signed in customer may still open the seller pages, to start or use their
// separate seller account.
function AccountModule_redirectWhenSignedIn()
{
        if (User_isLoggedIn() && (User_isSeller(User_current()) || AccountModule_audience() == 'customer')){
            redirect(AccountModule_homeFor(User_current()));
            return true;
        }

        return false;
    }