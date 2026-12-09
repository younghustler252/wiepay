<?php

class Address
{
    private string $value;

    function __construct(string $value = '')
    {
        $this->value = trim($value);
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
