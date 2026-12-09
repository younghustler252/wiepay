<?php

class TopupAmount
{
    private float $value;

    function __construct(float $value)
    {
        $walletConfig = load_config('wallet');
        $minimum = (float) ($walletConfig['minimum_topup'] ?? 100);
        $maximum = (float) ($walletConfig['maximum_topup'] ?? 1000000);

        if ($value < $minimum) {
            throw new Exception("The smallest top up is " . format_money($minimum));
        }

        if ($value > $maximum) {
            throw new Exception("The largest top up is " . format_money($maximum));
        }

        $this->value = $value;
    }

    function value(): float
    {
        return $this->value;
    }

    function __toString(): string
    {
        return (string) $this->value;
    }
}
