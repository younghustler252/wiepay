<?php 

class MerchantRejectedHook{

    public int $id = 0;
    public int $userId = 0;
    public string $businessName = '';
    public int $adminId = 0;
    public string $reason = '';

    function __construct(int $id, int $userId, string $businessName, int $adminId, string $reason){
        $this->id = $id;
        $this->userId = $userId;
        $this->businessName = $businessName;
        $this->adminId = $adminId;
        $this->reason = $reason;
    }
}
