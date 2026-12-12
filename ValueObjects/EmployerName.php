<?php

class EmployerName
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim($value);

        if (strlen($value) < 2) {
            throw new Exception("Tell us who you work for");
        }

        $this->value = substr($value, 0, 190);
    }

    function value(): string
    {
        return $this->value;
    }
}
