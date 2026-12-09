<?php 

class MerchantBlacklistedHook{

    public int $id = 0;
    public int $userId = 0;
    public string $businessName = '';
    public int $adminId = 0;
    public string $reason = '';
    public int $hiddenProducts = 0;

    function __construct(int $id, int $userId, string $businessName, int $adminId, string $reason, int $hiddenProducts){
        $this->id = $id;
        $this->userId = $userId;
        $this->businessName = $businessName;
        $this->adminId = $adminId;
        $this->reason = $reason;
        $this->hiddenProducts = $hiddenProducts;
    }
}
