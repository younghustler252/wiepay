<?php

class VerificationCode
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim($value);

        if ($value === '' || !ctype_digit($value)) {
            throw new Exception("Enter the code we sent you");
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
