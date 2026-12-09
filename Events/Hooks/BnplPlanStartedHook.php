<?php 

class BnplPlanStartedHook{

    public int $planId = 0;
    public int $orderId = 0;
    public int $userId = 0;
    public string $reference = '';
    public float $total = 0.0;
    public int $intervals = 0;

    function __construct(int $planId, int $orderId, int $userId, string $reference, float $total, int $intervals){
        $this->planId = $planId;
        $this->orderId = $orderId;
        $this->userId = $userId;
        $this->reference = $reference;
        $this->total = $total;
        $this->intervals = $intervals;
    }
}
