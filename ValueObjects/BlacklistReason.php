<?php

class BlacklistReason
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim($value);

        if ($value === '') {
            throw new Exception("Give a reason for blacklisting this merchant");
        }

        $this->value = substr($value, 0, 255);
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
