<?php

class CategoryName
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim(preg_replace('/\s+/', ' ', $value));

        if ($value === '') {
            throw new Exception("Give the category a name");
        }

        $this->value = substr($value, 0, 120);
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
