<?php

class EmergencyReason
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim($value);

        if (strlen($value) < 10) {
            throw new Exception("An emergency administrator needs a reason of at least 10 characters on record");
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
