<?php

class ProductPrice
{
    private float $value;

    function __construct(float $value)
    {
        if ($value <= 0) {
            throw new Exception("Set a price above zero");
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
