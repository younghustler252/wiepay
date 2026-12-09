<?php

class BusinessAddress
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim($value);

        if ($value === '') {
            throw new Exception("Enter your business address");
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
