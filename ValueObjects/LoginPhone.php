<?php

// The number an account signs in with. Nigerian mobiles only, stored in one
// shape (+2348031234567) so 0803..., 803... and +234803... are the same account.
// Contact numbers elsewhere (orders, merchants) stay free text in Phone.
class LoginPhone
{
    private string $value;

    function __construct(string $value)
    {
        $digits = preg_replace('/[\s().-]/', '', trim($value));

        if (!preg_match('/^(?:\+?234|0)?([789][01]\d{8})$/D', $digits, $found)) {
            throw new Exception("Enter a valid phone number, like 0803 123 4567");
        }

        $this->value = '+234' . $found[1];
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
