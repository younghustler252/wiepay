<?php 

// Fired when an order's agent and/or dispatcher assignment changes.
class OrderAssignedHook{

    public int $orderId = 0;
    public string $reference = '';
    public ?int $agentId = null;
    public ?int $dispatcherId = null;
    public int $assignedBy = 0;

    function __construct(int $orderId, string $reference, ?int $agentId, ?int $dispatcherId, int $assignedBy){
        $this->orderId = $orderId;
        $this->reference = $reference;
        $this->agentId = $agentId;
        $this->dispatcherId = $dispatcherId;
        $this->assignedBy = $assignedBy;
    }
}
