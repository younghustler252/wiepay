<?php

class ReviewBody
{
    private string $value;

    function __construct(string $value, int $maxLength = 2000)
    {
        $value = trim($value);

        if ($value === '') {
            throw new Exception("Say something about the product");
        }

        $this->value = substr($value, 0, $maxLength);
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
