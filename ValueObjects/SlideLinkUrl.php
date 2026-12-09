<?php

class SlideLinkUrl
{
    private string $value;

    function __construct(string $value = '')
    {
        $value = trim($value);

        if ($value !== '') {
            $isLocal = strpos($value, '/') === 0 && strpos($value, '//') !== 0;

            if (!$isLocal && !preg_match('#^https?://[^\s]+$#i', $value)) {
                throw new Exception("A slide link has to start with / or be a full http address");
            }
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
