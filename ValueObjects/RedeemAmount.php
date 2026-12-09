<?php

class RedeemAmount
{
    private float $value;

    function __construct(float $value)
    {
        $walletConfig = load_config('wallet');
        $minimum = (float) ($walletConfig['minimum_redeem'] ?? 100);
        $maximum = (float) ($walletConfig['maximum_redeem'] ?? 1000000);

        if ($value < $minimum) {
            throw new Exception("The smallest withdrawal is " . format_money($minimum));
        }

        if ($value > $maximum) {
            throw new Exception("The largest withdrawal is " . format_money($maximum));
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
