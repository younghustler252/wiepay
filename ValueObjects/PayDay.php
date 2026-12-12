<?php

class PayDay
{
    private int $value;

    function __construct(string $value)
    {
        $value = trim($value);

        if (!ctype_digit($value) || (int) $value < 1 || (int) $value > 31) {
            throw new Exception("Enter the day of the month you are paid, from 1 to 31");
        }

        $this->value = (int) $value;
    }

    function value(): int
    {
        return $this->value;
    }
}
