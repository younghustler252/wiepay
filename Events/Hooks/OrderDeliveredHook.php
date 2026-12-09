<?php 

// Fired when a merchant's goods on an order are recorded as handed over.
// Listeners schedule the settlement that follows the hold period.
class OrderDeliveredHook{

    public int $orderId = 0;
    public int $merchantId = 0;
    public string $deliveredAt = '';
    public string $channel = '';

    function __construct(int $orderId, int $merchantId, string $deliveredAt, string $channel){
        $this->orderId = $orderId;
        $this->merchantId = $merchantId;
        $this->deliveredAt = $deliveredAt;
        $this->channel = $channel;
    }
}
