<?php 

class MerchantSettlementReleasedHook{

    public int $id = 0;
    public int $merchantId = 0;
    public int $orderId = 0;
    public int $userId = 0;
    public float $amount = 0.0;
    public string $reference = '';

    function __construct(
        int $id,
        int $merchantId,
        int $orderId,
        int $userId,
        float $amount,
        string $reference
    ){
        $this->id = $id;
        $this->merchantId = $merchantId;
        $this->orderId = $orderId;
        $this->userId = $userId;
        $this->amount = $amount;
        $this->reference = $reference;
    }
}
