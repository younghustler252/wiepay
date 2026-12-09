<?php 

class WalletCodeIssuedHook{

    public int $userId = 0;
    public string $code = '';

    function __construct(int $userId, string $code){
        $this->userId = $userId;
        $this->code = $code;
    }
}
