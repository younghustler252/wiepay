<?php 

// One time codes, texted to a number to prove somebody is holding it. Used to
// verify a new account and to let a forgotten password be replaced, and written
// so a third use only needs a new purpose.
//
// The rules that make a six digit number safe enough to send live here: a short
// life, one use, a limited number of guesses, and only one code open at a time.

function Verification_purposes()
{
        return [
            'account' => 'Account verification',
            'password_reset' => 'Password reset',
            'counter_sale' => 'Counter sale approval',
        ];
    }

function Verification_settings()
{
        $config = load_config('verification');

        $length = (int) ($config['code_length'] ?? 6);
        $minutes = (int) ($config['expires_minutes'] ?? 15);
        $resend = (int) ($config['resend_seconds'] ?? 60);
        $attempts = (int) ($config['max_attempts'] ?? 5);

        return [
            'length' => $length >= 4 && $length <= 10 ? $length : 6,
            'minutes' => $minutes > 0 ? $minutes : 15,
            'resend' => $resend >= 0 ? $resend : 60,
            'attempts' => $attempts > 0 ? $attempts : 5,
        ];
    }

function Verification_guardPurpose(string $purpose)
{
        if (!isset(Verification_purposes()[$purpose])){
            throw new Exception("{$purpose} is not something a code can be issued for");
        }
    }

// Issuing retires whatever was outstanding, so the code in the newest email// is the only one that opens the door.
function Verification_issue(int $userId, string $purpose, string $context = '')
{
        Verification_guardPurpose($purpose);

        $account = User_findById($userId);

        if ($account === null){
            throw new Exception("That account is not on record");
        }

        $settings = Verification_settings();
        $waitFor = Verification_secondsUntilResend($userId, $purpose);

        if ($waitFor > 0){
            throw new Exception("A code was just sent. Wait {$waitFor} seconds before asking for another one.");
        }

        $code = Verification_generateCode($settings['length']);
        $expiresAt = date('Y-m-d H:i:s', time() + $settings['minutes'] * 60);

        db_query(
            "UPDATE verification_codes SET used_at = ? WHERE user_id = ? AND purpose = ? AND used_at IS NULL",
            [date('Y-m-d H:i:s'), $userId, $purpose]
        );

        db_query(
            "INSERT INTO verification_codes (user_id, purpose, code_hash, attempts, expires_at, used_at, created_at)"
            . " VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$userId, $purpose, password_hash($code, PASSWORD_DEFAULT), 0, $expiresAt, null, date('Y-m-d H:i:s')]
        );

        do_action(new VerificationCodeIssuedHook(
            $userId,
            $account['name'],
            $account['phone'],
            $purpose,
            $code,
            $expiresAt,
            $context
        ));

        return [
            'expires_at' => $expiresAt,
            'resend_after' => Verification_settings()['resend'],
        ];
    }

// Digits only. A code that has to be read off a phone and typed at a counter// is not the place to be clever.
function Verification_generateCode(int $length)
{
        $code = '';

        for ($index = 0; $index < $length; $index++){
            $code .= (string) random_int(0, 9);
        }

        return $code;
    }

function Verification_open(int $userId, string $purpose)
{
        return db_fetch(
            "SELECT * FROM verification_codes WHERE user_id = ? AND purpose = ? AND used_at IS NULL"
            . " ORDER BY id DESC LIMIT 1",
            [$userId, $purpose]
        );
    }

function Verification_lastIssued(int $userId, string $purpose)
{
        return db_fetch(
            "SELECT * FROM verification_codes WHERE user_id = ? AND purpose = ? ORDER BY id DESC LIMIT 1",
            [$userId, $purpose]
        );
    }

function Verification_secondsUntilResend(int $userId, string $purpose)
{
        $last = Verification_lastIssued($userId, $purpose);

        if ($last === null){
            return 0;
        }

        $wait = Verification_settings()['resend'] - (time() - strtotime($last['created_at']));

        return $wait > 0 ? (int) $wait : 0;
    }

// Every refusal spends a guess, which is what stops a six digit code from// being worked through one request at a time.
function Verification_check(int $userId, string $purpose, VerificationCode $code)
{
        Verification_guardPurpose($purpose);

        $row = Verification_open($userId, $purpose);

        if ($row === null){
            throw new Exception("Ask for a new code, there is none waiting on this account");
        }

        if (strtotime($row['expires_at']) < time()){
            Verification_spend((int) $row['id']);
            throw new Exception("That code has expired. Ask for a new one.");
        }

        $settings = Verification_settings();

        if ((int) $row['attempts'] >= $settings['attempts']){
            Verification_spend((int) $row['id']);
            throw new Exception("That code has been guessed at too many times. Ask for a new one.");
        }

        if (!password_verify($code->value(), $row['code_hash'])){
            db_query("UPDATE verification_codes SET attempts = attempts + 1 WHERE id = ?", [(int) $row['id']]);

            $left = $settings['attempts'] - ((int) $row['attempts'] + 1);
            if ($left < 1){
                Verification_spend((int) $row['id']);
                throw new Exception("That code is not right, and it was the last try. Ask for a new one.");
            }

            throw new Exception("That code is not right. " . $left . " " . ($left == 1 ? 'try' : 'tries') . " left.");
        }

        Verification_spend((int) $row['id']);

        return true;
    }

function Verification_spend(int $id)
{
        db_query(
            "UPDATE verification_codes SET used_at = ? WHERE id = ? AND used_at IS NULL",
            [date('Y-m-d H:i:s'), $id]
        );
    }

