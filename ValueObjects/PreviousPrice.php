<?php

class PreviousPrice
{
    private float $value;

    function __construct(float $value)
    {
        if ($value < 0) {
            throw new Exception("A previous price cannot be negative");
        }

        $this->value = $value;
    }

    function value(): float
    {
        return $this->value;
    }

    function __toString(): string
    {
        return (string) $this->value;
    }
}
