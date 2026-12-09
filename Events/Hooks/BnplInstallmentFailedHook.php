<?php 

class BnplInstallmentFailedHook{

    public int $installmentId = 0;
    public int $planId = 0;
    public int $userId = 0;
    public int $position = 0;
    public float $amount = 0.0;
    public int $attempts = 0;
    public bool $exhausted = false;
    public string $reason = '';

    function __construct(
        int $installmentId,
        int $planId,
        int $userId,
        int $position,
        float $amount,
        int $attempts,
        bool $exhausted,
        string $reason
    ){
        $this->installmentId = $installmentId;
        $this->planId = $planId;
        $this->userId = $userId;
        $this->position = $position;
        $this->amount = $amount;
        $this->attempts = $attempts;
        $this->exhausted = $exhausted;
        $this->reason = $reason;
    }
}
