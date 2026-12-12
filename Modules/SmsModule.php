<?php

// What gets texted. The phone number is the one contact every account has.

function SmsModule_platform()
{
        $app = load_config('app');
        return $app['name'] ?? 'the platform';
    }

function SmsModule_toUser(int $userId, string $message)
{
        $account = User_findById($userId);

        if ($account !== null){
            Sms_send(new LoginPhone($account['phone']), $message);
        }
    }

function SmsModule_VerificationCodeIssuedHook(VerificationCodeIssuedHook $hook)
{
        $minutes = max(1, (int) round((strtotime($hook->expiresAt) - time()) / 60));
        if ($hook->purpose == 'counter_sale'){
            Sms_send(
                new LoginPhone($hook->phone),
                SmsModule_platform() . ": {$hook->context} Approval code {$hook->code}. Give it to the seller only if you agree to pay. Expires in {$minutes} minutes."
            );
            return;
        }

        $what = $hook->purpose == 'password_reset' ? 'password reset' : 'verification';

        Sms_send(
            new LoginPhone($hook->phone),
            "Your " . SmsModule_platform() . " {$what} code is {$hook->code}. It expires in {$minutes} minutes. Do not share it."
        );
    }

function SmsModule_PasswordChangedHook(PasswordChangedHook $hook)
{
        SmsModule_toUser($hook->id, "Your " . SmsModule_platform() . " password was changed. If this was not you, contact support now.");
    }

function SmsModule_WalletRedeemedHook(WalletRedeemedHook $hook)
{
        SmsModule_toUser($hook->userId, SmsModule_platform() . ": " . format_money($hook->amount) . " withdrawn to {$hook->bankName} {$hook->accountNumber}.");
    }

function SmsModule_PayLaterDecidedHook(PayLaterDecidedHook $hook)
{
        SmsModule_toUser($hook->userId, SmsModule_platform() . ($hook->approved
            ? ': you are approved to pay later. Your limit is in your account.'
            : ": your pay later application was not approved. Reason: {$hook->reason}"));
    }

function SmsModule_MerchantApprovedHook(MerchantApprovedHook $hook)
{
        SmsModule_toUser($hook->userId, SmsModule_platform() . ": {$hook->businessName} is approved. You can now list products.");
    }

function SmsModule_MerchantRejectedHook(MerchantRejectedHook $hook)
{
        SmsModule_toUser($hook->userId, SmsModule_platform() . ": {$hook->businessName} was not approved. Reason: {$hook->reason}");
    }
