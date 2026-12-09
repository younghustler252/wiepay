<?php

class BankAccountName
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim(preg_replace('/\s+/', ' ', $value));

        if (strlen($value) < 2 || strlen($value) > 120) {
            throw new Exception("Enter the name on the bank account");
        }

        $this->value = $value;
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
