<?php

class MonthlySalary
{
    private float $value;

    function __construct(string $value)
    {
        // People type 250,000 as often as 250000.
        $value = str_replace([',', ' ', "\u{20A6}"], '', trim($value));

        if (!is_numeric($value) || (float) $value <= 0 || (float) $value > 100000000) {
            throw new Exception("Enter your monthly take home pay in naira");
        }

        $this->value = round((float) $value, 2);
    }

    function value(): float
    {
        return $this->value;
    }
}
