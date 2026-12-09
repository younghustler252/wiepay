<?php

class WalletCode
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim($value);

        if (stripos($value, 'wallet:') === 0) {
            $value = substr($value, 7);
        }

        $value = strtoupper(trim($value));

        if ($value === '') {
            throw new Exception("Enter a wallet code");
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
