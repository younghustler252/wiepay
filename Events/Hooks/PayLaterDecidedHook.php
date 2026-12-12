<?php

class PayLaterDecidedHook{

    public int $userId = 0;
    public bool $approved = false;
    public string $reason = '';

    function __construct(int $userId, bool $approved, string $reason){
        $this->userId = $userId;
        $this->approved = $approved;
        $this->reason = $reason;
    }
}
