<?php

function Paystack_config()
{
        $config = load_config('paystack');
        if (empty($config['secret_key'])){
            throw new Exception("Paystack is not configured");
        }

        return $config;
    }

// Paystack will not take a payment without an email, and ours is optional. A
// customer without one is given a stable stand in made from their number.
function Paystack_email(string $email, string $phone)
{
        if (trim($email) !== ''){
            return new Email($email);
        }

        $config = load_config('paystack');
        $domain = $config['fallback_email_domain'] ?? 'customers.example.com';

        return new Email(preg_replace('/\D/', '', $phone) . '@' . $domain);
    }

function Paystack_publicKey()
{
        $config = Paystack_config();
        return $config['public_key'] ?? '';
    }

function Paystack_simulating()
{
        $config = load_config('paystack');
        return !empty($config['simulate']);
    }

function Paystack_initialize(Email $email, PositiveMoney $amount, PaymentReference $reference, string $callbackUrl)
{
        $config = Paystack_config();

        // Without live keys the gateway is unreachable, so the browser is sent
        // straight to the callback the way Paystack would return it.
        if (Paystack_simulating()){
            $separator = strpos($callbackUrl, '?') === false ? '?' : '&';
            return $callbackUrl . $separator . 'reference=' . urlencode($reference->value()) . '&trxref=' . urlencode($reference->value());
        }

        $appConfig = load_config('app');

        $response = Paystack_request('POST', '/transaction/initialize', [
            'email' => $email->value(),
            // Paystack takes the smallest currency unit.
            'amount' => (int) round($amount->value() * 100),
            'reference' => $reference->value(),
            'callback_url' => $callbackUrl,
            'currency' => $appConfig['currency'] ?? 'NGN',
        ]);

        if (empty($response['status']) || empty($response['data']['authorization_url'])){
            throw new Exception("Paystack could not start this payment: " . ($response['message'] ?? 'unknown error'));
        }

        return $response['data']['authorization_url'];
    }

function Paystack_verify(PaymentReference $reference)
{
        if (Paystack_simulating()){
            return [
                'success' => true,
                'amount' => 0.0,
                'status' => 'success',
                'authorization' => Paystack_simulatedAuthorization($reference->value()),
                'simulated' => true,
            ];
        }

        $response = Paystack_request('GET', '/transaction/verify/' . rawurlencode($reference->value()));

        $status = $response['data']['status'] ?? 'failed';
        $amount = isset($response['data']['amount']) ? ((float) $response['data']['amount']) / 100 : 0.0;

        return [
            'success' => !empty($response['status']) && $status == 'success',
            'amount' => $amount,
            'status' => $status,
            // Present when the customer paid with a card they let us keep. It is
            // the only way a later payment can be taken while they are away.
            'authorization' => $response['data']['authorization'] ?? [],
            'simulated' => false,
        ];
    }

// Takes money from a card the customer approved earlier, with nobody at the// browser. Paystack refuses a reference it has already seen, so a retry has// to arrive under a new one.
function Paystack_chargeAuthorization(string $authorizationCode, Email $email, PositiveMoney $amount, PaymentReference $reference)
{
        $config = Paystack_config();

        if ($authorizationCode === ''){
            throw new Exception("There is no saved card to charge");
        }

        if (Paystack_simulating()){
            return [
                'success' => true,
                'amount' => $amount->value(),
                'status' => 'success',
                'message' => 'Approved locally, Paystack was not called',
                'simulated' => true,
            ];
        }

        $appConfig = load_config('app');

        $response = Paystack_request('POST', '/transaction/charge_authorization', [
            'authorization_code' => $authorizationCode,
            'email' => $email->value(),
            'amount' => (int) round($amount->value() * 100),
            'reference' => $reference->value(),
            'currency' => $appConfig['currency'] ?? 'NGN',
        ]);

        $status = $response['data']['status'] ?? 'failed';

        return [
            'success' => !empty($response['status']) && $status == 'success',
            'amount' => isset($response['data']['amount']) ? ((float) $response['data']['amount']) / 100 : 0.0,
            'status' => $status,
            'message' => $response['data']['gateway_response'] ?? ($response['message'] ?? 'The card was declined'),
            'simulated' => false,
        ];
    }

// Simulation stands in for the whole gateway, so it has to hand back a token// too: without one nothing downstream can practise taking a later payment.
function Paystack_simulatedAuthorization(string $reference)
{
        return [
            'authorization_code' => 'AUTH_SIM_' . substr(md5($reference), 0, 12),
            'last4' => '4081',
            'card_type' => 'simulated',
            'bank' => 'Simulated Bank',
            'exp_month' => '12',
            'exp_year' => date('Y', strtotime('+3 years')),
            'reusable' => true,
        ];
    }

// Nigerian bank list for payouts. Simulated mode (or missing keys) returns a
// short fixed list so redeem can be practised without calling Paystack.
function Paystack_banks()
{
        $config = load_config('paystack');

        if (!empty($config['simulate']) || empty($config['secret_key'])){
            return [
                ['code' => '999', 'name' => 'Simulated Bank'],
                ['code' => '058', 'name' => 'Guaranty Trust Bank'],
                ['code' => '011', 'name' => 'First Bank of Nigeria'],
            ];
        }

        $response = Paystack_request('GET', '/bank?currency=NGN&country=nigeria');

        if (empty($response['status']) || !is_array($response['data'] ?? null)){
            throw new Exception("Paystack could not list banks: " . ($response['message'] ?? 'unknown error'));
        }

        $banks = [];
        foreach ($response['data'] as $row){
            $code = trim((string) ($row['code'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));
            if ($code === '' || $name === ''){
                continue;
            }
            $banks[] = ['code' => $code, 'name' => $name];
        }

        usort($banks, function ($first, $second) {
            return strcasecmp($first['name'], $second['name']);
        });

        return $banks;
    }

function Paystack_bankName(string $bankCode)
{
        foreach (Paystack_banks() as $bank){
            if ($bank['code'] == $bankCode){
                return $bank['name'];
            }
        }

        throw new Exception("That bank is not on the list");
    }

// Creates (or refreshes) a transfer recipient Paystack can pay into. The code is
// stored on the payout account so later redeems skip this step when unchanged.
function Paystack_createTransferRecipient(
    BankCode $bankCode,
    BankAccountNumber $accountNumber,
    BankAccountName $accountName
){
        if (Paystack_simulating()){
            return 'RCP_SIM_' . substr(md5($bankCode->value() . $accountNumber->value()), 0, 12);
        }

        $response = Paystack_request('POST', '/transferrecipient', [
            'type' => 'nuban',
            'name' => $accountName->value(),
            'account_number' => $accountNumber->value(),
            'bank_code' => $bankCode->value(),
            'currency' => (load_config('app')['currency'] ?? 'NGN'),
        ]);

        if (empty($response['status']) || empty($response['data']['recipient_code'])){
            throw new Exception("Paystack could not save that bank account: " . ($response['message'] ?? 'unknown error'));
        }

        return (string) $response['data']['recipient_code'];
    }

function Paystack_transfer(string $recipientCode, PositiveMoney $amount, PaymentReference $reference, string $reason = 'Wallet withdrawal')
{
        if ($recipientCode === ''){
            throw new Exception("There is no bank account to pay into");
        }

        if (Paystack_simulating()){
            return [
                'success' => true,
                'status' => 'success',
                'transfer_code' => 'TRF_SIM_' . substr(md5($reference->value()), 0, 12),
                'message' => 'Approved locally, Paystack was not called',
                'simulated' => true,
            ];
        }

        $appConfig = load_config('app');

        $response = Paystack_request('POST', '/transfer', [
            'source' => 'balance',
            'amount' => (int) round($amount->value() * 100),
            'recipient' => $recipientCode,
            'reference' => $reference->value(),
            'reason' => $reason,
            'currency' => $appConfig['currency'] ?? 'NGN',
        ]);

        $status = $response['data']['status'] ?? 'failed';
        $ok = !empty($response['status']) && in_array($status, ['success', 'pending', 'otp', 'received'], true);

        return [
            'success' => $ok,
            'status' => $status,
            'transfer_code' => (string) ($response['data']['transfer_code'] ?? ''),
            'message' => $response['message'] ?? ($response['data']['gateway_response'] ?? 'The transfer was refused'),
            'simulated' => false,
        ];
    }

function Paystack_request(string $method, string $path, array $payload = [])
{
        $config = Paystack_config();
        $baseUrl = rtrim($config['base_url'] ?? 'https://api.paystack.co', '/');

        $handle = curl_init($baseUrl . $path);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $config['secret_key'],
                'Content-Type: application/json',
                'Cache-Control: no-cache',
            ],
        ];

        if ($method == 'POST'){
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = json_encode($payload);
        }

        curl_setopt_array($handle, $options);
        $body = curl_exec($handle);
        $error = curl_error($handle);
        curl_close($handle);

        if ($body === false || $error){
            throw new Exception("Could not reach Paystack: " . $error);
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)){
            throw new Exception("Paystack returned a response we could not read");
        }

        return $decoded;
    }

