<?php

// Text messages. The only driver for now is a stand in that sends nothing and
// writes each message to storage/logs/sms.log. To go live, add the provider to
// Sms_drivers() and a branch for it in Sms_deliver(); nothing else changes.

function Sms_drivers()
{
        return ['log' => 'Temporary (writes to storage/logs/sms.log, sends nothing)'];
    }

function Sms_driver()
{
        $config = load_config('sms');
        return (string) ($config['driver'] ?? 'log');
    }

function Sms_send(LoginPhone $to, string $message)
{
        try {
            Sms_deliver($to, $message);
            return true;
        } catch (Exception $e) {
            error_log("SMS via " . Sms_driver() . " to {$to->value()} failed: " . $e->getMessage());
            return false;
        }
    }

function Sms_deliver(LoginPhone $to, string $message)
{
        if (Sms_driver() != 'log'){
            throw new Exception("There is no SMS driver called " . Sms_driver());
        }

        // Kept out of app.log, which the back office can read: these messages
        // carry the codes that open accounts.
        $line = date('Y-m-d H:i:s') . " to {$to->value()}: {$message}\n";
        if (file_put_contents(dirname(__DIR__) . '/storage/logs/sms.log', $line, FILE_APPEND | LOCK_EX) === false){
            throw new Exception("The SMS log could not be written");
        }
    }
