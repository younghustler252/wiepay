<?php

return [

    "app" => [
        "name" => "Wiepay",
        "url" => getenv('APP_URL') ?: "http://127.0.0.1:8000",
        "currency" => "NGN",
        "currency_symbol" => "\u{20a6}",
        "logo" => "./assets/wiepay-logo.png",
    ],

    "database" => [
        "driver" => getenv('DB_DRIVER') ?: "mysql",
        "host" => getenv('DB_HOST') ?: "127.0.0.1",
        "port" => (int) (getenv('DB_PORT') ?: 3306),
        "dbname" => getenv('DB_NAME') ?: "myapp",
        "username" => getenv('DB_USERNAME') ?: "root",
        "password" => getenv('DB_PASSWORD') ?: "",
        "charset" => "utf8mb4"
    ],

    "session" => [
        "key" => "abcdefghijklmnopqrstuvwxyz",
    ],
    // Defaults only. The back office settings page overrides these, and
    // load_config() merges the stored values over what is here.
    "email" => [
        "driver" => "native",
        "from_name" => "Wiepay",
        "from_address" => "no-reply@aurora.test",
    ],
    // Mailtrap is spoken to over its HTTP send API, not SMTP. The sandbox URL
    // already carries the inbox id; inbox_id is what the URL is rebuilt from if
    // it is ever left empty.
    // Text messages. "log" is a temporary stand in that sends nothing; see Core/Sms.php.
    "sms" => [
        "driver" => getenv('SMS_DRIVER') ?: "log",
    ],
    "mailtrap" => [
        "api_token" => getenv('MAILTRAP_API_TOKEN') ?: "", // e.g. set your Mailtrap API token here
        "inbox_id" => "1716409",
        "api_url" => "https://sandbox.api.mailtrap.io/api/send/1716409",
    ],
    "paystack" => [
        "secret_key" => getenv('PAYSTACK_SECRET_KEY') ?: "sk_test_1234567890",
        "public_key" => getenv('PAYSTACK_PUBLIC_KEY') ?: "pk_test_1234567890",
        "base_url" => "https://api.paystack.co",
        // Paystack insists on an email. Customers without one are sent as
        // <number>@this domain. Use a domain you own before going live.
        "fallback_email_domain" => getenv('PAYSTACK_EMAIL_DOMAIN') ?: "customers.example.com",
        // With no live keys the gateway cannot be reached. Turn this on to run the
        // payment flows end to end locally: initialise returns the callback URL and
        // verification reports success without leaving the machine.
        "simulate" => getenv('PAYSTACK_SIMULATE') == '1',
    ],

    // header_categories is how many categories are named in the header before the
    // rest fold into one menu. Zero puts all of them behind it.
    "shop" => [
        "per_page" => 9,
        "header_categories" => 3,
        "related_count" => 4,
    ],
    "home" => [
        "featured_count" => 6,
    ],
    "checkout" => [
        "tax_percent" => 7.5,
        "service_percent" => 1.5,
        "shipping_flat" => 1500,
    ],
    "wallet" => [
        "minimum_topup" => 100,
        "maximum_topup" => 1000000,
        "minimum_redeem" => 100,
        "maximum_redeem" => 1000000,
    ],
    // One time codes, emailed. Short lived and few, because the whole safety of a
    // six digit number rests on how little time and how few guesses it allows.
    "verification" => [
        "code_length" => 6,
        "expires_minutes" => 15,
        "resend_seconds" => 60,
        "max_attempts" => 5,
    ],
    // A merchant's own counter, where a walk-in customer pays by presenting the
    // QR code from their wallet. The ceiling caps what a scanned code can cost
    // its owner in one go.
    "store" => [
        "max_sale" => 200000,
    ],
    // After delivery (or a counter sale, which is already handed over), the
    // merchant's share sits until delivered_at + hold_days. One day is 24 hours.
    "settlement" => [
        "hold_days" => 1,
        // Percent of each sale the platform keeps. Zero pays sellers in full.
        "commission_percent" => 0,
    ],
    // Buy now pay later. The customer picks how many payments to split an order
    // into from interval_choices; intervals is the ceiling none of them may pass,
    // and interval_days how far apart the expected payment dates fall.
    "bnpl" => [
        "enabled" => true,
        "intervals" => 6,
        "interval_choices" => "2,3,4,6",
        "interval_days" => 30,
        "minimum_total" => 10000,
        "max_attempts" => 3,
    ],
    // Address search for the checkout and account forms. Photon is free and
    // keyless but meant for light use; point provider_url at your own Photon
    // or any service that answers in the same GeoJSON shape for heavy traffic.
    "address" => [
        "provider_url" => "https://photon.komoot.io/api/",
        "countries" => ["NG"],
        "bbox" => "2.6,4.2,14.7,13.9",
        "timeout" => 4,
    ],
    // Who may pay later. A band applies from its monthly salary upwards.
    "paylater" => [
        "band1_minimum" => 70000,  "band1_percent" => 20, "band1_months" => 3, "band1_ceiling" => 60000,
        "band2_minimum" => 150000, "band2_percent" => 25, "band2_months" => 4, "band2_ceiling" => 300000,
        "band3_minimum" => 350000, "band3_percent" => 30, "band3_months" => 6, "band3_ceiling" => 900000,
        "band4_minimum" => 750000, "band4_percent" => 33, "band4_months" => 6, "band4_ceiling" => 2000000,
        "starter_percent" => 50,
        "valid_months" => 6,
    ],
    // Scheduled work runs from cron.php. A token here also opens /cron/run for
    // hosts that can only call a URL on a timer; blank keeps that URL shut.
    "cron" => [
        "token" => getenv('CRON_TOKEN') ?: "",
    ],

    "uploads" => [
        // Kept out of the document root. Files are only ever served through a
        // route, which is what lets a flagged image be withheld.
        "path" => "storage/uploads",
        "max_size" => 8388608,
        // Product photos smaller than this on their longer side are refused.
        "min_product_image" => 600,
        "max_product_images" => 6,
        "max_csv_rows" => 500,
        "image_mimes" => ["image/jpeg", "image/png", "image/webp", "image/gif"],
        "document_mimes" => ["image/jpeg", "image/png", "application/pdf"],
        // finfo often reports CSV as text/plain or application/vnd.ms-excel.
        "csv_mimes" => ["text/csv", "text/plain", "application/csv", "application/vnd.ms-excel"],
    ],

    "kyc" => [
        "document_types" => [
            "id_card" => "Government issued ID",
            "registration" => "Business registration certificate",
            "address_proof" => "Proof of business address",
        ],
        "required_document" => "id_card",
    ]

];
