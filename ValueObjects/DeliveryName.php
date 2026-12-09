<?php

class DeliveryName
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim($value);

        if ($value === '') {
            throw new Exception("Enter the name for delivery");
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
