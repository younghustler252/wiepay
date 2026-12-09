<?php 

class WalletToppedUpHook{

    public int $userId = 0;
    public float $amount = 0.0;
    public string $reference = '';
    public float $balance = 0.0;

    function __construct(int $userId, float $amount, string $reference, float $balance){
        $this->userId = $userId;
        $this->amount = $amount;
        $this->reference = $reference;
        $this->balance = $balance;
    }
}
