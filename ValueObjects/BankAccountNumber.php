<?php

class BankAccountNumber
{
    private string $value;

    function __construct(string $value)
    {
        $value = preg_replace('/\s+/', '', trim($value));

        if ($value === '' || !preg_match('/^[0-9]{10}$/', $value)) {
            throw new Exception("Enter a 10 digit bank account number");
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
