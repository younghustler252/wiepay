<?php 

class BnplInstallmentPaidHook{

    public int $installmentId = 0;
    public int $planId = 0;
    public int $userId = 0;
    public int $position = 0;
    public float $amount = 0.0;
    public string $channel = '';
    public string $reference = '';

    function __construct(
        int $installmentId,
        int $planId,
        int $userId,
        int $position,
        float $amount,
        string $channel,
        string $reference
    ){
        $this->installmentId = $installmentId;
        $this->planId = $planId;
        $this->userId = $userId;
        $this->position = $position;
        $this->amount = $amount;
        $this->channel = $channel;
        $this->reference = $reference;
    }
}
