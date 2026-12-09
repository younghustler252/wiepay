<?php 

// The cards Paystack has told us we may charge again. Nothing here is card data:
// the gateway hands back a token once the customer has approved a payment, and
// that token is what a later instalment is taken against.

// Called after any successful verification. A guest has no account to keep a// card against, and a one-off authorisation cannot be charged twice, so both// are quietly ignored rather than treated as a failure.
function PaymentAuthorization_remember(int $userId, Email $email, array $authorization)
{
        if ($userId < 1 || empty($authorization['authorization_code'])){
            return null;
        }

        if (array_key_exists('reusable', $authorization) && empty($authorization['reusable'])){
            return null;
        }

        $code = (string) $authorization['authorization_code'];
        $existing = PaymentAuthorization_findByCode($code);

        if ($existing !== null){
            db_query(
                "UPDATE payment_authorizations SET status = ?, email = ? WHERE authorization_code = ?",
                ['active', $email->value(), $code]
            );

            return PaymentAuthorization_findByCode($code);
        }

        db_query(
            "INSERT INTO payment_authorizations (user_id, email, authorization_code, last4, card_type, bank,"
            . " exp_month, exp_year, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $userId,
                $email->value(),
                $code,
                substr((string) ($authorization['last4'] ?? ''), 0, 8),
                substr((string) ($authorization['card_type'] ?? ''), 0, 40),
                substr((string) ($authorization['bank'] ?? ''), 0, 120),
                substr((string) ($authorization['exp_month'] ?? ''), 0, 4),
                substr((string) ($authorization['exp_year'] ?? ''), 0, 8),
                'active',
                date('Y-m-d H:i:s'),
            ]
        );

        return PaymentAuthorization_findByCode($code);
    }

// The card a scheduled payment should be taken from: the most recent one the// customer approved.
function PaymentAuthorization_active(int $userId)
{
        return db_fetch(
            "SELECT * FROM payment_authorizations WHERE user_id = ? AND status = ? ORDER BY id DESC LIMIT 1",
            [$userId, 'active']
        );
    }

function PaymentAuthorization_forUser(int $userId)
{
        return db_fetch_all(
            "SELECT * FROM payment_authorizations WHERE user_id = ? ORDER BY id DESC",
            [$userId]
        );
    }

function PaymentAuthorization_findByCode(string $code)
{
        return db_fetch("SELECT * FROM payment_authorizations WHERE authorization_code = ?", [$code]);
    }

function PaymentAuthorization_revoke(string $code)
{
        db_query(
            "UPDATE payment_authorizations SET status = ? WHERE authorization_code = ?",
            ['revoked', $code]
        );

        return true;
    }

function PaymentAuthorization_label(array $row)
{
        $card = trim(($row['card_type'] ?? '') . ' ' . ($row['bank'] ?? ''));
        $last4 = (string) ($row['last4'] ?? '');

        if ($last4 !== ''){
            $card = trim($card . ' ending ' . $last4);
        }

        return $card === '' ? 'Saved card' : $card;
    }

