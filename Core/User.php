<?php

function User_register(Name $name, Email $email, Password $password, LoginPhone $phone, ?Address $address = null)
{
        if (User_findByEmail($email)){
            throw new Exception("That email address already has an account");
        }

        User_guardPhoneFree($phone);

        if ($address === null){
            $address = new Address();
        }

        db_query(
            "INSERT INTO users (name, email, password, phone, login_phone, address, wallet_balance, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $name->value(),
                $email->value(),
                password_hash($password->value(), PASSWORD_DEFAULT),
                $phone->value(),
                $phone->value(),
                $address->value(),
                0,
                date('Y-m-d H:i:s'),
            ]
        );

        $id = (int) db_insert_id();

        // A new account starts as a customer, which carries no back office rights.
        if (Access_findRoleBySlug('customer') !== null){
            Access_assignRoleBySlug($id, 'customer');
        }

        do_action(new UserRegisteredHook($id, $name->value(), $email->value()));

        return $id;
    }

// Registration with a role decided by whoever is creating the account, which// is how the back office adds staff. The single administrator rule is// checked before the account exists, so a refusal leaves nothing behind.
function User_createAccount(Name $name,
        Email $email,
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

        $id = User_register($name, $email, $password, $phone);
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

        do_action(new PasswordChangedHook($id, $account['name'], $account['email'], $changedBy));

        return true;
    }

// An address is only proved once somebody has read a code sent to it. Until// then the account exists and can browse, but nothing that moves money will// touch it.
function User_isVerified($account)
{
        if (is_int($account)){
            $account = User_findById($account);
        }

        return is_array($account) && trim((string) ($account['email_verified_at'] ?? '')) !== '';
    }

function User_guardVerified(int $id, string $action = 'do that')
{
        if (!User_isVerified($id)){
            throw new Exception("Verify your email address before you {$action}");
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
            throw new Exception("That address is already verified");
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
        db_query("UPDATE users SET email_verified_at = ? WHERE id = ? AND email_verified_at IS NULL", [date('Y-m-d H:i:s'), $id]);

        $account = User_findById($id);

        do_action(new AccountVerifiedHook($id, $account['name'], $account['email']));

        return $account;
    }

// Says nothing about whether the address is on record. The caller tells the// visitor the same thing either way, which is what stops this from being a// way to find out who has an account here.
function User_startPasswordReset(Email $email)
{
        $account = User_findByEmail($email);

        if ($account === null){
            return false;
        }

        try {
            Verification_issue((int) $account['id'], 'password_reset');
        } catch (Exception $e) {
            // A code sent moments ago is still in their inbox and still works,
            // so the throttle is not worth telling a stranger about.
            return false;
        }

        return true;
    }

// Reading the code off the address proves the address, so an account that// arrives here unverified leaves verified.
function User_resetPasswordWithCode(Email $email, VerificationCode $code, Password $password)
{
        $account = User_findByEmail($email);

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

// The phone number is the usual way in. Email still works, so an account that
// has no usable number yet is not locked out.
function User_login(LoginPhone|Email $identifier, Password $password)
{
        $user = $identifier instanceof LoginPhone
            ? User_findByPhone($identifier)
            : User_findByEmail($identifier);

        if (!$user || !password_verify($password->value(), $user['password'])){
            return null;
        }

        set_session('user_id', (int) $user['id']);

        // A token issued before sign in must not stay valid afterwards.
        Csrf_rotate();

        do_action(new UserLoggedInHook($user['email'], $password->value(), (int) $user['id']));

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

function User_findByEmail(Email $email)
{
        return db_fetch("SELECT * FROM users WHERE email = ?", [$email->value()]);
    }

function User_findByPhone(LoginPhone $phone)
{
        return db_fetch("SELECT * FROM users WHERE login_phone = ?", [$phone->value()]);
    }

// One number, one account. $exceptId lets an account keep its own.
function User_guardPhoneFree(LoginPhone $phone, int $exceptId = 0)
{
        $holder = User_findByPhone($phone);

        if ($holder !== null && (int) $holder['id'] !== $exceptId){
            throw new Exception("That phone number already has an account");
        }

        return true;
    }

function User_findById(int $id)
{
        return db_fetch("SELECT * FROM users WHERE id = ?", [$id]);
    }

function User_updateProfile(int $id, Name $name, LoginPhone $phone, Address $address)
{
        User_guardPhoneFree($phone, $id);

        db_query(
            "UPDATE users SET name = ?, phone = ?, login_phone = ?, address = ? WHERE id = ?",
            [$name->value(), $phone->value(), $phone->value(), $address->value(), $id]
        );

        return User_findById($id);
    }

