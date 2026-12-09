<?php 

// Fired when fulfilment status moves (processing, out for delivery, delivered, …).
class OrderFulfillmentUpdatedHook{

    public int $orderId = 0;
    public string $reference = '';
    public string $fromStatus = '';
    public string $toStatus = '';
    public int $updatedBy = 0;

    function __construct(int $orderId, string $reference, string $fromStatus, string $toStatus, int $updatedBy){
        $this->orderId = $orderId;
        $this->reference = $reference;
        $this->fromStatus = $fromStatus;
        $this->toStatus = $toStatus;
        $this->updatedBy = $updatedBy;
    }
}
