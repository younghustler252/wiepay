<?php

// The number an account signs in with, stored as +<country code><number>.
// Nigerian numbers also accept 0803... and 803... so those are the same account
// as +234803...; any other country must give its + code.
// Contact numbers elsewhere (orders, merchants) stay free text in Phone.
class LoginPhone
{
    private string $value;

    function __construct(string $value)
    {
        $digits = preg_replace('/[\s().-]/', '', trim($value));

        if (preg_match('/^(?:\+?234|0)?([789][01]\d{8})$/D', $digits, $found)) {
            $this->value = '+234' . $found[1];
        } elseif (preg_match('/^\+(?!234)[1-9]\d{7,14}$/D', $digits)) {
            // Another country: the code picker always sends the full +number.
            $this->value = $digits;
        } else {
            throw new Exception("Enter a valid phone number with its country code, like +234 803 123 4567");
        }
    }

    function value(): string
    {
        return $this->value;
    }

    function __toString(): string
    {
        return $this->value;
    }
}
