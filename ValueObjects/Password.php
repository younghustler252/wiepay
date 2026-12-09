<?php

class Password
{
    private string $value;

    function __construct(string $value)
    {
        if (strlen($value) < 6) {
            throw new Exception("Your password needs at least 6 characters");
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
