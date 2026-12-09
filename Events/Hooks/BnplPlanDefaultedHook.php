<?php 

class BnplPlanDefaultedHook{

    public int $planId = 0;
    public int $orderId = 0;
    public int $userId = 0;
    public string $reference = '';
    public float $outstanding = 0.0;
    public string $reason = '';

    function __construct(int $planId, int $orderId, int $userId, string $reference, float $outstanding, string $reason){
        $this->planId = $planId;
        $this->orderId = $orderId;
        $this->userId = $userId;
        $this->reference = $reference;
        $this->outstanding = $outstanding;
        $this->reason = $reason;
    }
}
