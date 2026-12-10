<?php

// A code is issued the moment an account exists, so a wallet is never// sitting there without one. Core issues on first ask as well, which is// what covers accounts made before this listener existed.
function WalletModule_UserRegisteredHook(UserRegisteredHook $userRegisteredHook)
{
        Wallet_code($userRegisteredHook->id);
    }

// The gateway that funds top ups is the same one checkout redirects to, so// its credentials are declared once, here, where top ups are owned.
function WalletModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup('paystack', 'Paystack', 'Used for wallet top ups, withdrawals, and for card payments at checkout.', 50);
        $settingFilter->add('paystack', 'paystack.public_key', 'Public key', 'text', '');
        $settingFilter->add('paystack', 'paystack.secret_key', 'Secret key', 'password', '',
            [], 'Leave blank to keep the stored key.');
        $settingFilter->add('paystack', 'paystack.simulate', 'Simulate payments', 'checkbox', '0',
            [], 'On, payments are approved locally without ever calling Paystack. Only for local work.');

        $settingFilter->addGroup('wallet', 'Wallet', 'Top ups and bank withdrawals for customers and merchants.', 45);
        $settingFilter->add('wallet', 'wallet.minimum_topup', 'Smallest top up', 'number', '100');
        $settingFilter->add('wallet', 'wallet.maximum_topup', 'Largest top up', 'number', '1000000');
        $settingFilter->add('wallet', 'wallet.minimum_redeem', 'Smallest withdrawal', 'number', '100');
        $settingFilter->add('wallet', 'wallet.maximum_redeem', 'Largest withdrawal', 'number', '1000000');
    }

function WalletModule_NavigationFilter(NavigationFilter $navigationFilter)
{
        if (!User_isLoggedIn()){
            return;
        }

        $navigationFilter->addLink(
            'Wallet',
            '/wallet',
            70,
            'GET',
            ['group' => 'account']
        );
    }

// Paying from the wallet is only on offer once someone is signed in, which is// why Core never has to ask who the visitor is.
function WalletModule_PaymentMethodFilter(PaymentMethodFilter $paymentMethodFilter)
{
        if (!User_isLoggedIn()){
            return;
        }

        $paymentMethodFilter->addMethod(
            'wallet',
            'Wallet balance',
            'You have ' . format_money(Wallet_balance(User_id())) . ' available'
        );
    }

function WalletModule_index()
{
        $account = User_current();

        if ($account === null){
            set_flash('Sign in to use your wallet', 'error');
            redirect('/login?next=/wallet');
            return;
        }

        $walletConfig = load_config('wallet');
        $payout = Wallet_payoutAccount((int) $account['id']);

        return [
            'account' => $account,
            'balance' => Wallet_balance((int) $account['id']),
            'transactions' => Wallet_transactions((int) $account['id']),
            'minimum' => (float) ($walletConfig['minimum_topup'] ?? 100),
            'maximum' => (float) ($walletConfig['maximum_topup'] ?? 1000000),
            'verified' => User_isVerified($account),
            'simulated' => Paystack_simulating(),
            'minimumRedeem' => (float) ($walletConfig['minimum_redeem'] ?? 100),
            'walletCode' => Wallet_code((int) $account['id']),
            // Drawn into the page rather than fetched, so the card still shows a
            // code on a server with no image support.
            'walletQr' => Wallet_qrSvg((int) $account['id']),
            'payout' => $payout,
            'payoutReady' => Wallet_payoutAccountReady($payout),
            'flash' => take_flash(),
        ];
    }

// The same code as an image file, for the scanners and printers that would// rather be handed one.
function WalletModule_qr()
{
        if (!User_isLoggedIn()){
            redirect('/login?next=/wallet');
            return;
        }

        $png = Wallet_qrPng(User_id());

        header('Content-Type: image/png');
        header('Content-Length: ' . strlen($png));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=300');

        echo $png;
    }

function WalletModule_topup()
{
        $account = User_current();

        if ($account === null){
            redirect('/login?next=/wallet');
            return;
        }

        $amount = (float) (get_request_param('amount') ?? 0);
        try {
            $topup = Wallet_startPaystackTopup(
                (int) $account['id'],
                Paystack_email((string) $account['email'], $account['phone']),
                new TopupAmount($amount)
            );
            redirect($topup['url']);
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/wallet');
        }
    }

function WalletModule_callback()
{
        if (!User_isLoggedIn()){
            redirect('/login?next=/wallet');
            return;
        }

        $reference = (string) (get_request_param('reference') ?? get_request_param('trxref') ?? '');
        try {
            $result = Wallet_confirmPaystackTopup(new PaymentReference($reference));
            set_flash(
                format_money($result['amount']) . ' is in your wallet. Balance: ' . format_money($result['balance']),
                'success'
            );
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
        }

        redirect('/wallet');
    }

function WalletModule_bankForm()
{
        $account = User_current();

        if ($account === null){
            set_flash('Sign in to save a payout account', 'error');
            redirect('/login?next=/wallet/bank');
            return;
        }

        $payout = Wallet_payoutAccount((int) $account['id']);

        try {
            $banks = Paystack_banks();
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            $banks = [];
        }

        return [
            'account' => $account,
            'payout' => $payout,
            'banks' => $banks,
            'flash' => take_flash(),
        ];
    }

function WalletModule_saveBank()
{
        $account = User_current();

        if ($account === null){
            redirect('/login?next=/wallet/bank');
            return;
        }

        try {
            Wallet_savePayoutAccount(
                (int) $account['id'],
                new BankCode((string) (get_request_param('bank_code') ?? '')),
                new BankAccountNumber((string) (get_request_param('account_number') ?? '')),
                new BankAccountName((string) (get_request_param('account_name') ?? ''))
            );
            set_flash('Your payout bank account is saved', 'success');
            redirect('/wallet/redeem');
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/wallet/bank');
        }
    }

function WalletModule_redeemForm()
{
        $account = User_current();

        if ($account === null){
            set_flash('Sign in to withdraw from your wallet', 'error');
            redirect('/login?next=/wallet/redeem');
            return;
        }

        $payout = Wallet_payoutAccount((int) $account['id']);
        if (!Wallet_payoutAccountReady($payout)){
            set_flash('Save a bank account before withdrawing', 'error');
            redirect('/wallet/bank');
            return;
        }

        $walletConfig = load_config('wallet');

        return [
            'account' => $account,
            'balance' => Wallet_balance((int) $account['id']),
            'payout' => $payout,
            'minimumRedeem' => (float) ($walletConfig['minimum_redeem'] ?? 100),
            'maximumRedeem' => (float) ($walletConfig['maximum_redeem'] ?? 1000000),
            'flash' => take_flash(),
        ];
    }

function WalletModule_redeem()
{
        $account = User_current();

        if ($account === null){
            redirect('/login?next=/wallet/redeem');
            return;
        }

        try {
            $result = Wallet_redeem(
                (int) $account['id'],
                new RedeemAmount((float) (get_request_param('amount') ?? 0))
            );
            set_flash(
                format_money($result['amount']) . ' is on its way to '
                . $result['bank_name'] . ' ' . $result['account_number']
                . '. Balance: ' . format_money($result['balance']),
                'success'
            );
        } catch (Exception $e) {
            set_flash($e->getMessage(), 'error');
            redirect('/wallet/redeem');
            return;
        }

        redirect('/wallet');
    }

