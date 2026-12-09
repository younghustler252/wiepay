<?php

class SlideTitle
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim($value);

        if ($value === '') {
            throw new Exception("Give the slide a title");
        }

        $this->value = substr($value, 0, 190);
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
