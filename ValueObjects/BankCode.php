<?php

class BankCode
{
    private string $value;

    function __construct(string $value)
    {
        $value = strtoupper(trim($value));

        if ($value === '' || !preg_match('/^[A-Z0-9]{2,20}$/', $value)) {
            throw new Exception("Choose a bank from the list");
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
