<?php 

class StoreSaleCompletedHook{

    public int $orderId = 0;
    public int $merchantId = 0;
    public int $userId = 0;
    public string $reference = '';
    public float $total = 0.0;
    public string $email = '';

    function __construct(int $orderId, int $merchantId, int $userId, string $reference, float $total, string $email){
        $this->orderId = $orderId;
        $this->merchantId = $merchantId;
        $this->userId = $userId;
        $this->reference = $reference;
        $this->total = $total;
        $this->email = $email;
    }
}
