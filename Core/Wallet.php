<?php

function Wallet_balance(int $userId)
{
        $row = db_fetch("SELECT wallet_balance FROM users WHERE id = ?", [$userId]);
        return $row === null ? 0.0 : (float) $row['wallet_balance'];
    }

// Every wallet answers to a code as well as to the account behind it. It is// safe to show: it names the wallet without carrying a balance, an email or// anything that could be signed in with. Issued on first ask rather than at// registration, so an account that predates the column - or one written// straight into the database - still ends up with one.
function Wallet_code(int $userId)
{
        $row = db_fetch("SELECT wallet_code FROM users WHERE id = ?", [$userId]);

        if ($row === null){
            throw new Exception("That account is not on record");
        }

        $code = trim((string) ($row['wallet_code'] ?? ''));

        return $code === '' ? Wallet_issueCode($userId) : $code;
    }

function Wallet_issueCode(int $userId)
{
        $code = '';

        // A clash is a lottery win, but the code has to be unique, so it is
        // looked for rather than assumed.
        for ($attempt = 0; $attempt < 5; $attempt++){
            $candidate = Wallet_generateCode();

            if (Wallet_findByCode(new WalletCode($candidate)) === null){
                $code = $candidate;
                break;
            }
        }

        if ($code === ''){
            throw new Exception("A wallet code could not be issued");
        }

        db_query("UPDATE users SET wallet_code = ? WHERE id = ?", [$code, $userId]);

        do_action(new WalletCodeIssuedHook($userId, $code));

        return $code;
    }

// Read aloud as often as it is scanned, so the letters that get confused// with digits on a screen or a printout are left out of the alphabet.
function Wallet_generateCode()
{
        $alphabet = '0123456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $code = '';

        for ($index = 0; $index < 12; $index++){
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return substr($code, 0, 4) . '-' . substr($code, 4, 4) . '-' . substr($code, 8, 4);
    }

function Wallet_findByCode(WalletCode $code)
{
        return db_fetch("SELECT * FROM users WHERE wallet_code = ?", [$code->value()]);
    }

// The code, dressed for a scanner. What the scan should say is a filter// rather than a decision taken here, because the wallet knows its own name// and nothing about what will eventually read it.
function Wallet_qr(int $userId)
{
        $code = Wallet_code($userId);

        return apply_filter(new WalletQrFilter($userId, $code, 'wallet:' . $code));
    }

function Wallet_qrSvg(int $userId)
{
        $wanted = Wallet_qr($userId);
        return QrCode_svg($wanted->payload, $wanted->level, $wanted->scale, $wanted->margin);
    }

function Wallet_qrPng(int $userId)
{
        $wanted = Wallet_qr($userId);
        return QrCode_png($wanted->payload, $wanted->level, $wanted->scale, $wanted->margin);
    }

function Wallet_transactions(int $userId, int $limit = 20)
{
        $limit = (int) $limit;
        return db_fetch_all(
            "SELECT * FROM wallet_transactions WHERE user_id = ? ORDER BY id DESC LIMIT {$limit}",
            [$userId]
        );
    }

function Wallet_findTransaction(PaymentReference $reference)
{
        return db_fetch("SELECT * FROM wallet_transactions WHERE reference = ?", [$reference->value()]);
    }

function Wallet_startTopup(int $userId, TopupAmount $amount)
{
        if (User_isSeller($userId)){
            throw new Exception("A seller wallet only receives earnings and cannot be topped up");
        }

        // Money arriving in a wallet has to be answerable to a real address,
        // both for the receipt and for anyone who later asks whose money it is.
        User_guardVerified($userId, 'top up your wallet');

        $reference = new PaymentReference(generate_reference('TOPUP'));

        db_query(
            "INSERT INTO wallet_transactions (user_id, reference, type, amount, status, created_at) VALUES (?, ?, ?, ?, ?, ?)",
            [$userId, $reference->value(), 'topup', $amount->value(), 'pending', date('Y-m-d H:i:s')]
        );

        return $reference;
    }

function Wallet_startPaystackTopup(int $userId, Email $email, TopupAmount $amount)
{
        $reference = Wallet_startTopup($userId, $amount);

        try {
            $authorizationUrl = Paystack_initialize(
                $email,
                new PositiveMoney($amount->value()),
                $reference,
                url('/wallet/callback')
            );
        } catch (Exception $e) {
            Wallet_failTopup($reference);
            throw $e;
        }

        return [
            'reference' => $reference->value(),
            'url' => $authorizationUrl,
        ];
    }

function Wallet_confirmPaystackTopup(PaymentReference $reference)
{
        $transaction = Wallet_findTransaction($reference);

        if ($transaction === null){
            throw new Exception("That top up reference is not on record");
        }

        // The credit always lands on the account that started the top up, and a
        // signed in visitor is only shown the outcome of their own reference.
        if (User_id() > 0 && (int) $transaction['user_id'] != User_id()){
            throw new Exception("That top up belongs to another account");
        }

        if ($transaction['status'] == 'success'){
            return Wallet_completeTopup($reference);
        }

        $payment = Paystack_verify($reference);

        if (!$payment['success']){
            Wallet_failTopup($reference);
            throw new Exception("That top up was not completed, so nothing was added to your wallet");
        }

        // A simulated verification reports no amount, so only a real figure is checked.
        if ($payment['amount'] > 0 && $payment['amount'] + 0.01 < (float) $transaction['amount']){
            Wallet_failTopup($reference);
            throw new Exception("The amount paid is less than the top up requested");
        }

        // Topping up approves a card, and that approval is reusable elsewhere in
        // the app for payments taken while the customer is away.
        if (!empty($payment['authorization'])){
            $account = User_findById((int) $transaction['user_id']);

            if ($account !== null){
                PaymentAuthorization_remember(
                    (int) $transaction['user_id'],
                    Paystack_email((string) $account['email'], $account['phone']),
                    $payment['authorization']
                );
            }
        }

        return Wallet_completeTopup($reference);
    }

function Wallet_completeTopup(PaymentReference $reference)
{
        $transaction = Wallet_findTransaction($reference);

        if ($transaction === null){
            throw new Exception("That top up reference is not on record");
        }

        if ($transaction['type'] != 'topup'){
            throw new Exception("That reference is not a top up");
        }

        $userId = (int) $transaction['user_id'];
        $amount = (float) $transaction['amount'];

        // A gateway may send the browser and a webhook to the same reference.
        if ($transaction['status'] == 'success'){
            return [
                'amount' => $amount,
                'balance' => Wallet_balance($userId),
                'already_applied' => true,
            ];
        }

        $opened = db_begin_transaction();
        try {
            // Claim the top up first and credit only if this call is the one
            // that moved it to success, so a repeated or simultaneous callback
            // adds nothing. A top up marked failed can still be claimed once:
            // the gateway may confirm a payment finished after an early check.
            $claimed = db_query(
                "UPDATE wallet_transactions SET status = ? WHERE reference = ? AND status IN (?, ?)",
                ['success', $reference->value(), 'pending', 'failed']
            )->rowCount() === 1;

            if ($claimed){
                db_query("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?", [$amount, $userId]);
            }
            if ($opened){
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened){
                db_rollback();
            }
            throw $e;
        }

        $balance = Wallet_balance($userId);

        if (!$claimed){
            return [
                'amount' => $amount,
                'balance' => $balance,
                'already_applied' => true,
            ];
        }

        do_action(new WalletToppedUpHook($userId, $amount, $reference->value(), $balance));

        return [
            'amount' => $amount,
            'balance' => $balance,
            'already_applied' => false,
        ];
    }

function Wallet_failTopup(PaymentReference $reference)
{
        db_query(
            "UPDATE wallet_transactions SET status = ? WHERE reference = ? AND status = ?",
            ['failed', $reference->value(), 'pending']
        );
    }

// Every spend goes through here. The balance test is part of the update itself,
// so two payments arriving together cannot both pass on the same money. Returns
// false, changing nothing, when the wallet does not hold enough.
function Wallet_take(int $userId, float $amount)
{
        // The tolerance and rounding are for SQLite, which keeps money as floats.
        return db_query(
            "UPDATE users SET wallet_balance = ROUND(wallet_balance - ?, 2) WHERE id = ? AND wallet_balance + 0.001 >= ? + 0",
            [$amount, $userId, $amount]
        )->rowCount() === 1;
    }

function Wallet_guardTake(int $userId, float $amount)
{
        if (!Wallet_take($userId, $amount)){
            throw new Exception(
                "Your wallet balance is " . format_money(Wallet_balance($userId))
                . ", which is short of " . format_money($amount)
            );
        }
    }

function Wallet_debit(int $userId, PositiveMoney $amount, PaymentReference $reference)
{
        $opened = db_begin_transaction();
        try {
            Wallet_guardTake($userId, $amount->value());
            db_query(
                "INSERT INTO wallet_transactions (user_id, reference, type, amount, status, created_at) VALUES (?, ?, ?, ?, ?, ?)",
                [$userId, $reference->value(), 'debit', $amount->value(), 'success', date('Y-m-d H:i:s')]
            );

            if ($opened){
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened){
                db_rollback();
            }
            throw $e;
        }

        return Wallet_balance($userId);
    }

// Money in: settlements and anything else that adds to the wallet without a// gateway top-up. The type is what the wallet history labels the row with.
function Wallet_credit(int $userId, PositiveMoney $amount, PaymentReference $reference, string $type = 'credit')
{
        $type = trim($type);
        if ($type === ''){
            $type = 'credit';
        }

        $existing = Wallet_findTransaction($reference);
        if ($existing !== null){
            if ($existing['status'] == 'success' && (int) $existing['user_id'] == $userId){
                return Wallet_balance($userId);
            }

            throw new Exception("That wallet reference is already on record");
        }

        $opened = db_begin_transaction();
        try {
            db_query("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?", [$amount->value(), $userId]);
            db_query(
                "INSERT INTO wallet_transactions (user_id, reference, type, amount, status, created_at) VALUES (?, ?, ?, ?, ?, ?)",
                [$userId, $reference->value(), $type, $amount->value(), 'success', date('Y-m-d H:i:s')]
            );

            if ($opened){
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened){
                db_rollback();
            }
            throw $e;
        }

        return Wallet_balance($userId);
    }

// The bank account a wallet pays out to, or null until the owner has saved one.
function Wallet_payoutAccount(int $userId)
{
        return db_fetch("SELECT * FROM wallet_payout_accounts WHERE user_id = ?", [$userId]);
    }

function Wallet_payoutAccountReady($account)
{
        return is_array($account)
            && trim((string) ($account['bank_code'] ?? '')) !== ''
            && trim((string) ($account['account_number'] ?? '')) !== ''
            && trim((string) ($account['account_name'] ?? '')) !== '';
    }

function Wallet_savePayoutAccount(
    int $userId,
    BankCode $bankCode,
    BankAccountNumber $accountNumber,
    BankAccountName $accountName
){
        User_guardVerified($userId, 'save a payout account');

        if (User_findById($userId) === null){
            throw new Exception("That account is not on record");
        }

        $bankName = Paystack_bankName($bankCode->value());
        $recipientCode = Paystack_createTransferRecipient($bankCode, $accountNumber, $accountName);
        $existing = Wallet_payoutAccount($userId);
        $now = date('Y-m-d H:i:s');

        if ($existing === null){
            db_query(
                "INSERT INTO wallet_payout_accounts"
                . " (user_id, bank_code, bank_name, account_number, account_name, recipient_code, updated_at)"
                . " VALUES (?, ?, ?, ?, ?, ?, ?)",
                [
                    $userId,
                    $bankCode->value(),
                    $bankName,
                    $accountNumber->value(),
                    $accountName->value(),
                    $recipientCode,
                    $now,
                ]
            );
        } else {
            db_query(
                "UPDATE wallet_payout_accounts SET bank_code = ?, bank_name = ?, account_number = ?,"
                . " account_name = ?, recipient_code = ?, updated_at = ? WHERE user_id = ?",
                [
                    $bankCode->value(),
                    $bankName,
                    $accountNumber->value(),
                    $accountName->value(),
                    $recipientCode,
                    $now,
                    $userId,
                ]
            );
        }

        return Wallet_payoutAccount($userId);
    }

// Debits the wallet and pays the saved bank account through Paystack (or the
// local simulator). The balance moves first so a double-submit cannot spend the
// same money twice; a refused transfer puts it back.
function Wallet_redeem(int $userId, RedeemAmount $amount)
{
        User_guardVerified($userId, 'withdraw from your wallet');

        $payout = Wallet_payoutAccount($userId);
        if (!Wallet_payoutAccountReady($payout)){
            throw new Exception("Save a bank account before withdrawing");
        }

        $reference = new PaymentReference(generate_reference('REDEEM'));

        $opened = db_begin_transaction();
        try {
            Wallet_guardTake($userId, $amount->value());
            db_query(
                "INSERT INTO wallet_transactions (user_id, reference, type, amount, status, created_at)"
                . " VALUES (?, ?, ?, ?, ?, ?)",
                [$userId, $reference->value(), 'redeem', $amount->value(), 'pending', date('Y-m-d H:i:s')]
            );
            if ($opened){
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened){
                db_rollback();
            }
            throw $e;
        }

        try {
            $transfer = Paystack_transfer(
                (string) $payout['recipient_code'],
                new PositiveMoney($amount->value()),
                $reference,
                'Wallet withdrawal'
            );

            if (empty($transfer['success'])){
                throw new Exception($transfer['message'] ?? 'The bank transfer was refused');
            }
        } catch (Exception $e) {
            Wallet_failRedeem($reference, $userId, $amount->value());
            throw $e;
        }

        db_query(
            "UPDATE wallet_transactions SET status = ? WHERE reference = ? AND status = ?",
            ['success', $reference->value(), 'pending']
        );

        $newBalance = Wallet_balance($userId);
        $accountNumber = (string) $payout['account_number'];
        $masked = strlen($accountNumber) >= 4
            ? str_repeat('*', max(0, strlen($accountNumber) - 4)) . substr($accountNumber, -4)
            : $accountNumber;

        do_action(new WalletRedeemedHook(
            $userId,
            $amount->value(),
            $reference->value(),
            $newBalance,
            (string) $payout['bank_name'],
            $masked
        ));

        return [
            'amount' => $amount->value(),
            'balance' => $newBalance,
            'reference' => $reference->value(),
            'bank_name' => (string) $payout['bank_name'],
            'account_number' => $masked,
        ];
    }

function Wallet_failRedeem(PaymentReference $reference, int $userId, float $amount)
{
        $opened = db_begin_transaction();
        try {
            $claimed = db_query(
                "UPDATE wallet_transactions SET status = ? WHERE reference = ? AND status = ?",
                ['failed', $reference->value(), 'pending']
            )->rowCount() === 1;

            // Refund only the withdrawal this call marked as failed.
            if ($claimed){
                db_query("UPDATE users SET wallet_balance = wallet_balance + ? WHERE id = ?", [$amount, $userId]);
            }
            if ($opened){
                db_commit();
            }
        } catch (Exception $e) {
            if ($opened){
                db_rollback();
            }
            throw $e;
        }
    }

