<?php

class StockCount
{
    private int $value;

    function __construct(int $value)
    {
        if ($value < 0) {
            throw new Exception("Stock cannot be negative");
        }

        $this->value = $value;
    }

    function value(): int
    {
        return $this->value;
    }

    function __toString(): string
    {
        return (string) $this->value;
    }
}
