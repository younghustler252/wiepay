<?php

class PositiveMoney
{
    private float $value;

    function __construct(float $value)
    {
        if ($value <= 0) {
            throw new Exception("A payment has to be more than zero");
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
