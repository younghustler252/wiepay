<?php

// Owns everything about email: the settings that configure it, and the messages
// the app sends when something happens. Delete this file and every flow still
// works, it just stops emailing anyone.

function MailModule_SettingFilter(SettingFilter $settingFilter)
{
        $settingFilter->addGroup('email', 'Email', 'How the platform sends mail, and who it comes from.', 20);
        $settingFilter->add('email', 'email.driver', 'Delivery driver', 'select', 'native', Mailer_drivers(),
            'Native hands off to this server. Mailtrap posts each message to the API below. Log only sends nothing and writes each message to the server log, for local work.');
        $settingFilter->add('email', 'email.from_name', 'Mail from name', 'text', 'WiePay');
        $settingFilter->add('email', 'email.from_address', 'Mail from address', 'email', 'no-reply@aurora.test');

        $settingFilter->addGroup('mailtrap', 'Mailtrap API', 'Only used when the driver above is set to Mailtrap.', 30);
        $settingFilter->add('mailtrap', 'mailtrap.api_token', 'API token', 'password', '',
            [], 'From Sending Domains or Inbox settings in Mailtrap. Leave blank to keep the stored token.');
        $settingFilter->add('mailtrap', 'mailtrap.inbox_id', 'Inbox id', 'text', '1716409',
            [], 'Used to build the sandbox URL when the one below is left empty.');
        $settingFilter->add('mailtrap', 'mailtrap.api_url', 'API URL', 'text', 'https://sandbox.api.mailtrap.io/api/send/1716409',
            [], 'The sandbox endpoint holds a test inbox. Swap it for the live send URL to mail real people.');

        $settingFilter->addAction('email', 'Send test email', '/admin/settings/test-email', 'to', 'Send to',
            'Sends with whichever driver is saved above, so a failure here is a real failure.');
    }

function MailModule_testEmail()
{
        if (!Access_gate('settings.manage', '/admin/settings')){
            return;
        }

        $account = User_current();
        $to = trim((string) (get_request_param('to') ?? ''));

        if ($to === '' && $account !== null){
            $to = $account['email'];
        }

        $app = load_config('app');
        $driver = Mailer_drivers()[Mailer_driver()] ?? Mailer_driver();

        try {
            Mailer_deliver(
                new Email($to),
                new EmailSubject('Test email from ' . ($app['name'] ?? 'the platform')),
                "This is a test message.\n\nIt was sent with the {$driver} driver, "
                . "which means the settings you saved are the ones being used."
            );
            set_flash('Test email sent to ' . $to . ' using ' . $driver, 'success');
        } catch (Exception $e) {
            set_flash('That did not send: ' . $e->getMessage(), 'error');
        }

        redirect('/admin/settings');
    }

function MailModule_platform()
{
        $app = load_config('app');
        return $app['name'] ?? 'the platform';
    }

function MailModule_emailFor(int $userId)
{
        $account = User_findById($userId);

        return $account === null ? '' : $account['email'];
    }

function MailModule_UserRegisteredHook(UserRegisteredHook $userRegisteredHook)
{
        Mailer_send(
            new Email($userRegisteredHook->email),
            new EmailSubject('Welcome to ' . MailModule_platform()),
            "Hello {$userRegisteredHook->name},\n\nYour account is ready. "
            . "You can shop, top up your wallet, or apply to sell with us.\n"
        );
    }

// The code only exists in the clear inside this event, which is why the// message is built here rather than anywhere it could be stored or logged.
function MailModule_VerificationCodeIssuedHook(VerificationCodeIssuedHook $verificationCodeIssuedHook)
{
        $minutes = (int) round((strtotime($verificationCodeIssuedHook->expiresAt) - time()) / 60);
        $minutes = $minutes > 0 ? $minutes : 1;

        if ($verificationCodeIssuedHook->purpose == 'password_reset'){
            $subject = 'Your ' . MailModule_platform() . ' password reset code';
            $opening = "Somebody, hopefully you, asked to set a new password on your account.";
            $closing = "If it was not you, ignore this email and nothing changes.";
        } else {
            $subject = 'Your ' . MailModule_platform() . ' verification code';
            $opening = "Use this code to verify your email address and finish setting up your account.";
            $closing = "If you did not create an account, ignore this email.";
        }

        Mailer_send(
            new Email($verificationCodeIssuedHook->email),
            new EmailSubject($subject),
            "Hello {$verificationCodeIssuedHook->name},\n\n"
            . $opening . "\n\n"
            . "    {$verificationCodeIssuedHook->code}\n\n"
            . "It works once and expires in {$minutes} minutes.\n\n"
            . $closing . "\n"
        );
    }

function MailModule_PasswordChangedHook(PasswordChangedHook $passwordChangedHook)
{
        Mailer_send(
            new Email($passwordChangedHook->email),
            new EmailSubject('Your ' . MailModule_platform() . ' password was changed'),
            "Hello {$passwordChangedHook->name},\n\nYour password has just been changed"
            . ($passwordChangedHook->changedBy === $passwordChangedHook->id ? "" : " by an administrator")
            . ".\n\nIf you were not expecting this, reply to this email straight away.\n"
        );
    }

function MailModule_WalletRedeemedHook(WalletRedeemedHook $walletRedeemedHook)
{
        $to = MailModule_emailFor($walletRedeemedHook->userId);
        if ($to === ''){
            return;
        }

        $account = User_findById($walletRedeemedHook->userId);
        $name = $account === null ? 'there' : $account['name'];

        Mailer_send(
            new Email($to),
            new EmailSubject('Your ' . MailModule_platform() . ' wallet withdrawal'),
            "Hello {$name},\n\n"
            . format_money($walletRedeemedHook->amount) . " is on its way to "
            . "{$walletRedeemedHook->bankName} {$walletRedeemedHook->accountNumber}.\n\n"
            . "Reference: {$walletRedeemedHook->reference}\n"
            . "Wallet balance: " . format_money($walletRedeemedHook->balance) . "\n"
        );
    }

function MailModule_OrderPaidHook(OrderPaidHook $orderPaidHook)
{
        Mailer_send(
            new Email($orderPaidHook->email),
            new EmailSubject('Your ' . MailModule_platform() . ' order is paid'),
            "Thank you, we have your payment.\n\n"
            . "Order: {$orderPaidHook->reference}\n"
            . "Total: " . format_money($orderPaidHook->total) . "\n"
            . "Paid with: {$orderPaidHook->paymentMethod}\n"
        );
    }

function MailModule_MerchantAppliedHook(MerchantAppliedHook $merchantAppliedHook)
{
        // Goes to the platform's own address, since this one is for the reviewers.
        Mailer_send(
            new Email(Mailer_fromAddress()),
            new EmailSubject('A KYC application is waiting for review'),
            "{$merchantAppliedHook->businessName} ({$merchantAppliedHook->email}) has applied to sell.\n\n"
            . "Review it in the back office under KYC applications.\n"
        );
    }

function MailModule_MerchantApprovedHook(MerchantApprovedHook $merchantApprovedHook)
{
        $to = MailModule_emailFor($merchantApprovedHook->userId);
        if ($to === ''){
            return;
        }

        Mailer_send(
            new Email($to),
            new EmailSubject('You are approved to sell on ' . MailModule_platform()),
            "Good news, {$merchantApprovedHook->businessName} has been approved.\n\n"
            . "You can list products and add up to six images to each one.\n"
        );
    }

function MailModule_MerchantRejectedHook(MerchantRejectedHook $merchantRejectedHook)
{
        $to = MailModule_emailFor($merchantRejectedHook->userId);
        if ($to === ''){
            return;
        }

        Mailer_send(
            new Email($to),
            new EmailSubject('About your application to sell on ' . MailModule_platform()),
            "We could not approve {$merchantRejectedHook->businessName} yet.\n\n"
            . "Reason: {$merchantRejectedHook->reason}\n"
        );
    }

function MailModule_MerchantBlacklistedHook(MerchantBlacklistedHook $merchantBlacklistedHook)
{
        $to = MailModule_emailFor($merchantBlacklistedHook->userId);
        if ($to === ''){
            return;
        }

        Mailer_send(
            new Email($to),
            new EmailSubject('Your selling account has been suspended'),
            "{$merchantBlacklistedHook->businessName} has been blacklisted, and your "
            . "products are no longer shown to customers.\n\n"
            . "Reason: {$merchantBlacklistedHook->reason}\n"
        );
    }

