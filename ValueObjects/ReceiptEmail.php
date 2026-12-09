<?php

class ReceiptEmail
{
    private string $value;

    function __construct(string $value)
    {
        $value = strtolower(trim($value));

        if ($value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Enter a valid email address so we can send your receipt");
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
