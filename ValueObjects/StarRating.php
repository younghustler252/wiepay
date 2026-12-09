<?php

class StarRating
{
    private int $value;

    function __construct(int $value)
    {
        if ($value < 1 || $value > 5) {
            throw new Exception("Give the product a rating from 1 to 5 stars");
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
