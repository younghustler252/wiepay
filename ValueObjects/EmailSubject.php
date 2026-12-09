<?php

class EmailSubject
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim($value);

        if ($value === '') {
            throw new Exception("An email needs a subject");
        }

        $this->value = str_replace(["\r", "\n"], '', $value);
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
