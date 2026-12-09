<?php

class RejectReason
{
    private string $value;

    function __construct(string $value)
    {
        $value = trim($value);

        if ($value === '') {
            throw new Exception("Give a reason so the applicant knows what to fix");
        }

        $this->value = substr($value, 0, 255);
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
