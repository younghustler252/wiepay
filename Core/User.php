<?php

// Customers buy and sellers sell. The two are separate accounts, so the same
// number or email may appear once as each.
function User_accountTypes()
{
        return ['customer' => 'Customer', 'seller' => 'Seller'];
    }

function User_isSeller($account)
{
        if (is_int($account)){
            $account = User_findById($account);
        }

        return is_array($account) && ($account['account_type'] ?? '') === 'seller';
    }

function User_register(Name $name, ?Email $email, Password $password, LoginPhone $phone, ?Address $address = null, string $accountType = 'customer')
{
        if (!isset(User_accountTypes()[$accountType])){
            throw new Exception("Choose a customer or a seller account");
        }

        User_guardEmailFree($email, 0, $accountType);

        User_guardPhoneFree($phone, 0, $accountType);

        if ($address === null){
            $address = new Address();
        }

        db_query(
            "INSERT INTO users (name, email, password, phone, account_type, address, wallet_balance, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $name->value(),
                $email === null ? null : $email->value(),
                password_hash($password->value(), PASSWORD_DEFAULT),
                $phone->value(),
                $accountType,
                $address->value(),
                0,
                date('Y-m-d H:i:s'),
            ]
        );

        $id = (int) db_insert_id();

        // Every new account starts with the role that carries no rights. A seller
        // is given the merchant role when an application is approved.
        if (Access_findRoleBySlug('customer') !== null){
            Access_assignRoleBySlug($id, 'customer');
        }

        do_action(new UserRegisteredHook($id, $name->value(), $email === null ? '' : $email->value()));

        return $id;
    }

// Registration with a role decided by whoever is creating the account, which// is how the back office adds staff. The single administrator rule is// checked before the account exists, so a refusal leaves nothing behind.
function User_createAccount(Name $name,
        ?Email $email,
        Password $password,
        LoginPhone $phone,
        string $roleSlug,
        bool $emergency = false,
        ?EmergencyReason $reason = null)
{
        if (Access_findRoleBySlug($roleSlug) === null){
            throw new Exception("Choose a role for the account");
        }

        if ($roleSlug == Access_administratorSlug()){
            Access_guardSingleAdmin(0, $emergency, $reason);
        }

        $accountType = $roleSlug == 'merchant' ? 'seller' : 'customer';
        $id = User_register($name, $email, $password, $phone, null, $accountType);
        Access_assignRoleBySlug($id, $roleSlug, $emergency, $reason);

        return $id;
    }

function User_setPassword(int $id, Password $password, int $changedBy = 0)
{
        $account = User_findById($id);
        if ($account === null){
            throw new Exception("That account is not on record");
        }

        db_query(
            "UPDATE users SET password = ? WHERE id = ?",
            [password_hash($password->value(), PASSWORD_DEFAULT), $id]
        );

        do_action(new PasswordChangedHook($id, $account['name'], (string) $account['email'], $changedBy));

        return true;
    }

// A number is only proved once somebody has read a code sent to it. Until// then the account exists and can browse, but nothing that moves money will// touch it.
function User_isVerified($account)
{
        if (is_int($account)){
            $account = User_findById($account);
        }

        return is_array($account) && trim((string) ($account['phone_verified_at'] ?? '')) !== '';
    }

function User_guardVerified(int $id, string $action = 'do that')
{
        if (!User_isVerified($id)){
            throw new Exception("Verify your phone number before you {$action}");
        }

        return true;
    }

function User_startVerification(int $id)
{
        $account = User_findById($id);

        if ($account === null){
            throw new Exception("That account is not on record");
        }

        if (User_isVerified($account)){
            throw new Exception("That number is already verified");
        }

        return Verification_issue($id, 'account');
    }

function User_verifyWithCode(int $id, VerificationCode $code)
{
        $account = User_findById($id);

        if ($account === null){
            throw new Exception("That account is not on record");
        }

        if (User_isVerified($account)){
            return $account;
        }

        Verification_check($id, 'account', $code);

        return User_markVerified($id);
    }

function User_markVerified(int $id)
{
        db_query("UPDATE users SET phone_verified_at = ? WHERE id = ? AND phone_verified_at IS NULL", [date('Y-m-d H:i:s'), $id]);

        $account = User_findById($id);

        do_action(new AccountVerifiedHook($id, $account['name'], (string) $account['email']));

        return $account;
    }

// Says nothing about whether the address is on record. The caller tells the// visitor the same thing either way, which is what stops this from being a// way to find out who has an account here.
function User_startPasswordReset(LoginPhone $phone, string $accountType = 'customer')
{
        $account = User_findByPhone($phone, $accountType);

        if ($account === null){
            return false;
        }

        try {
            Verification_issue((int) $account['id'], 'password_reset');
        } catch (Exception $e) {
            // A code sent moments ago is still on their phone and still works,
            // so the throttle is not worth telling a stranger about.
            return false;
        }

        return true;
    }

// Reading the code off the phone proves the number, so an account that
// arrives here unverified leaves verified.
function User_resetPasswordWithCode(LoginPhone $phone, VerificationCode $code, Password $password, string $accountType = 'customer')
{
        $account = User_findByPhone($phone, $accountType);

        if ($account === null){
            throw new Exception("That code is not right, or it has expired");
        }

        Verification_check((int) $account['id'], 'password_reset', $code);

        User_setPassword((int) $account['id'], $password, (int) $account['id']);

        if (!User_isVerified($account)){
            User_markVerified((int) $account['id']);
        }

        return User_findById((int) $account['id']);
    }

function User_login(LoginPhone $phone, Password $password, string $accountType = 'customer')
{
        $user = User_findByPhone($phone, $accountType);

        if (!$user || !password_verify($password->value(), $user['password'])){
            return null;
        }

        set_session('user_id', (int) $user['id']);

        // A token issued before sign in must not stay valid afterwards.
        Csrf_rotate();

        do_action(new UserLoggedInHook((string) $user['email'], $password->value(), (int) $user['id']));

        return $user;
    }

function User_logout()
{
        forget_session('user_id');

        Csrf_rotate();
    }

function User_id()
{
        return (int) get_session('user_id');
    }

function User_isLoggedIn()
{
        return User_id() > 0 && User_current() !== null;
    }

function User_current()
{
        $id = User_id();
        if ($id < 1){
            return null;
        }

        return User_findById($id);
    }

function User_findByEmail(Email $email, string $accountType = 'customer')
{
        return db_fetch("SELECT * FROM users WHERE email = ? AND account_type = ?", [$email->value(), $accountType]);
    }

function User_findByPhone(LoginPhone $phone, string $accountType = 'customer')
{
        return db_fetch("SELECT * FROM users WHERE phone = ? AND account_type = ?", [$phone->value(), $accountType]);
    }

// One number, one account of each type. $exceptId lets an account keep its own.
function User_guardPhoneFree(LoginPhone $phone, int $exceptId = 0, string $accountType = 'customer')
{
        $holder = User_findByPhone($phone, $accountType);

        if ($holder !== null && (int) $holder['id'] !== $exceptId){
            throw new Exception("That phone number already has an account");
        }

        return true;
    }

// Email is optional, but nobody else may hold the one given.
function User_guardEmailFree(?Email $email, int $exceptId = 0, string $accountType = 'customer')
{
        if ($email === null){
            return true;
        }

        $holder = User_findByEmail($email, $accountType);

        if ($holder !== null && (int) $holder['id'] !== $exceptId){
            throw new Exception("That email address already has an account");
        }

        return true;
    }

function User_findById(int $id)
{
        return db_fetch("SELECT * FROM users WHERE id = ?", [$id]);
    }

function User_updateProfile(int $id, Name $name, LoginPhone $phone, Address $address, ?Email $email = null, string $currentPassword = '')
{
        $account = User_findById($id);

        if ($account === null){
            throw new Exception("That account is not on record");
        }

        User_guardPhoneFree($phone, $id, $account['account_type']);
        User_guardEmailFree($email, $id, $account['account_type']);

        $phoneChanged = $phone->value() !== $account['phone'];

        // The number is how the account is signed in to and recovered, so moving
        // it takes the password, and the new one has to be proved again.
        if ($phoneChanged && !password_verify($currentPassword, $account['password'])){
            throw new Exception("Enter your current password to change your phone number");
        }

        db_query(
            "UPDATE users SET name = ?, phone = ?, address = ?, email = ? WHERE id = ?",
            [$name->value(), $phone->value(), $address->value(), $email === null ? null : $email->value(), $id]
        );

        if ($phoneChanged){
            db_query("UPDATE users SET phone_verified_at = NULL WHERE id = ?", [$id]);

            // Codes still open were texted to the old number and must not
            // prove the new one.
            db_query("UPDATE verification_codes SET used_at = ? WHERE user_id = ? AND used_at IS NULL", [date('Y-m-d H:i:s'), $id]);
        }

        return User_findById($id);
    }

