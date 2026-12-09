<?php 

class MerchantAppliedHook{

    public int $id = 0;
    public int $userId = 0;
    public string $businessName = '';
    public string $email = '';

    function __construct(int $id, int $userId, string $businessName, string $email){
        $this->id = $id;
        $this->userId = $userId;
        $this->businessName = $businessName;
        $this->email = $email;
    }
}
