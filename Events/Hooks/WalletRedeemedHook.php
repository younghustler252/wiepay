<?php 

class WalletRedeemedHook{

    public int $userId = 0;
    public float $amount = 0.0;
    public string $reference = '';
    public float $balance = 0.0;
    public string $bankName = '';
    public string $accountNumber = '';

    function __construct(
        int $userId,
        float $amount,
        string $reference,
        float $balance,
        string $bankName,
        string $accountNumber
    ){
        $this->userId = $userId;
        $this->amount = $amount;
        $this->reference = $reference;
        $this->balance = $balance;
        $this->bankName = $bankName;
        $this->accountNumber = $accountNumber;
    }
}
