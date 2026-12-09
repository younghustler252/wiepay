<?php 

class MerchantSettlementScheduledHook{

    public int $id = 0;
    public int $merchantId = 0;
    public int $orderId = 0;
    public float $amount = 0.0;
    public string $dueAt = '';
    public string $reference = '';

    function __construct(
        int $id,
        int $merchantId,
        int $orderId,
        float $amount,
        string $dueAt,
        string $reference
    ){
        $this->id = $id;
        $this->merchantId = $merchantId;
        $this->orderId = $orderId;
        $this->amount = $amount;
        $this->dueAt = $dueAt;
        $this->reference = $reference;
    }
}
