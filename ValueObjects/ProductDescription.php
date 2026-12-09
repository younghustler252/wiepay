<?php

class ProductDescription
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim($value);

        if ($value === '') {
            throw new Exception("Describe the product so customers know what it is");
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
