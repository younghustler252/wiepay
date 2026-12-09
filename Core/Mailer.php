<?php

function Mailer_drivers()
{
        return [
            'native' => 'Native PHP mail()',
            'mailtrap' => 'Mailtrap (API)',
            'log' => 'Log only (development)',
        ];
    }

// True on a developer's machine: PHP's built-in server, or a site served from
// localhost, an IP address or a .test/.local/.localhost name. No mail server is
// reachable there, so mail() can only fail.
function Mailer_isLocal()
{
        if (PHP_SAPI === 'cli-server'){
            return true;
        }
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? parse_url((string) getenv('APP_URL'), PHP_URL_HOST)));
        $host = preg_replace('/:\d+$/', '', $host);

        return $host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP) !== false
            || preg_match('/\.(test|local|localhost)$/', $host) === 1;
    }

function Mailer_driver()
{
        $config = load_config('email');
        $driver = $config['driver'] ?? 'native';

        // PHP's built-in development server has no mail server behind it, so mail()
        // can only fail there. Under it the message goes to the log instead; any real
        // host (Apache, nginx, PHP-FPM) is untouched, so going live changes nothing.
        if ($driver === 'native' && Mailer_isLocal()){
            $driver = 'log';
        }

        return isset(Mailer_drivers()[$driver]) ? $driver : 'native';
    }

function Mailer_fromAddress()
{
        $config = load_config('email');
        return $config['from_address'] ?? 'no-reply@localhost';
    }

function Mailer_fromName()
{
        $config = load_config('email');
        return $config['from_name'] ?? '';
    }

function Mailer_from()
{
        $name = Mailer_fromName();
        $address = Mailer_fromAddress();

        return $name === '' ? $address : Mailer_encodeName($name) . ' <' . $address . '>';
    }

// Keeps a display name with a comma or a non-ascii character from breaking// the header it sits in.
function Mailer_encodeName(string $name)
{
        $name = str_replace(["\r", "\n"], '', $name);

        return preg_match('/^[\x20-\x7e]*$/', $name) && strpos($name, ',') === false
            ? '"' . str_replace('"', '', $name) . '"'
            : '=?UTF-8?B?' . base64_encode($name) . '?=';
    }

// Sending must never break the flow that triggered it, so failures are// logged and reported rather than thrown. Use deliver() when the caller// wants to show the reason, as the settings page does.
function Mailer_send(Email $to, EmailSubject $subject, string $body)
{
        $driver = Mailer_driver();

        try {
            Mailer_deliver($to, $subject, $body);
            error_log("Mail sent via {$driver} to {$to->value()}: {$subject->value()}");
            return true;
        } catch (Exception $e) {
            // The subject is logged on the way out too, so a failure says which
            // message was lost rather than only that one was.
            error_log("Mail via {$driver} to {$to->value()}: {$subject->value()} failed: " . $e->getMessage());
            return false;
        }
    }

function Mailer_deliver(Email $to, EmailSubject $subject, string $body)
{
        // Development only: nothing is sent, the whole message lands in the server
        // log so a verification or reset code can be read from there.
        if (Mailer_driver() == 'log'){
            error_log("\n---- MAIL (log driver, not sent) ----\nTo: {$to->value()}\nSubject: {$subject->value()}\n\n{$body}\n---- end ----");
            return true;
        }

        if (Mailer_driver() == 'mailtrap'){
            return Mailer_deliverOverApi($to->value(), $subject->value(), $body);
        }

        return Mailer_deliverNatively($to->value(), $subject->value(), $body);
    }

function Mailer_headers()
{
        return [
            'From' => Mailer_from(),
            'MIME-Version' => '1.0',
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Transfer-Encoding' => '8bit',
        ];
    }

function Mailer_deliverNatively(string $to, string $subject, string $body)
{
        $headers = [];
        foreach (Mailer_headers() as $name => $value){
            $headers[] = $name . ': ' . $value;
        }

        if (!mail($to, $subject, $body, implode("\r\n", $headers))){
            throw new Exception("The native mail() call was refused by this server");
        }

        return true;
    }

// The sandbox URL already carries the inbox id, so it is used as given.// Rebuilding it from inbox_id is only the fallback for a blank URL, which// is what keeps the inbox id worth storing on its own.
function Mailer_apiUrl()
{
        $config = load_config('mailtrap');
        $url = trim((string) ($config['api_url'] ?? ''));

        if ($url === ''){
            $inbox = trim((string) ($config['inbox_id'] ?? ''));

            if ($inbox === ''){
                return '';
            }

            $url = 'https://sandbox.api.mailtrap.io/api/send/' . rawurlencode($inbox);
        }

        // The API token is sent to whatever this points at, so a value that is
        // not an http(s) endpoint is refused rather than handed to cURL.
        if (!preg_match('#^https?://#i', $url)){
            throw new Exception("The Mailtrap API URL has to start with http:// or https://");
        }

        return $url;
    }

// One JSON POST per message, authenticated by the token header.
function Mailer_deliverOverApi(string $to, string $subject, string $body)
{
        $config = load_config('mailtrap');
        $token = trim((string) ($config['api_token'] ?? ''));
        $url = Mailer_apiUrl();

        if ($token === ''){
            throw new Exception("Mailtrap needs an API token before it can send");
        }

        if ($url === ''){
            throw new Exception("Mailtrap needs an API URL or an inbox id before it can send");
        }

        $payload = [
            'from' => ['email' => Mailer_fromAddress()],
            'to' => [['email' => $to]],
            'subject' => $subject,
            'text' => $body,
        ];

        $name = Mailer_fromName();
        if ($name !== ''){
            // The API carries the display name in its own field, so it goes as
            // typed rather than folded into a header.
            $payload['from']['name'] = $name;
        }

        $handle = curl_init($url);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Api-Token: ' . $token,
                'Content-Type: application/json',
                'Accept: application/json',
            ],
        ]);

        // Everything worth knowing is read off the handle before it goes out of
        // scope, which is what frees it. Closing it by hand raises a deprecation
        // notice from PHP 8.5 on, printed into the page that triggered the send.
        $response = curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
        $error = curl_error($handle);

        if ($response === false || $error !== ''){
            throw new Exception("Could not reach Mailtrap at {$url}: " . $error);
        }

        $decoded = json_decode($response, true);

        if ($status < 200 || $status > 299){
            throw new Exception(
                "Mailtrap refused the message (HTTP {$status}): " . Mailer_apiProblem($decoded, $response)
            );
        }

        // A 2xx without success set means something answered that was not
        // Mailtrap, so it is not treated as sent.
        if (!is_array($decoded) || empty($decoded['success'])){
            throw new Exception("Mailtrap did not confirm the message: " . Mailer_apiProblem($decoded, $response));
        }

        return true;
    }

// Mailtrap explains itself in an "errors" list, which is sometimes a flat// list of strings and sometimes keyed by field. Anything else answering on// that URL falls back to its raw body.
function Mailer_apiProblem($decoded, string $raw)
{
        if (is_array($decoded) && !empty($decoded['errors'])){
            // array_walk_recursive takes its subject by reference, so the list
            // has to be a variable rather than a cast in the call.
            $errors = (array) $decoded['errors'];
            $flat = [];
            array_walk_recursive($errors, function ($message) use (&$flat) {
                $flat[] = trim((string) $message);
            });

            if (!empty($flat)){
                return implode(', ', $flat);
            }
        }

        if (is_array($decoded) && !empty($decoded['message'])){
            return trim((string) $decoded['message']);
        }

        $raw = trim($raw);

        return $raw === '' ? 'it sent back an empty response' : substr($raw, 0, 150);
    }

