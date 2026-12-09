<?php 

class AccountVerifiedHook{

    public int $userId = 0;
    public string $name = '';
    public string $email = '';

    function __construct(int $userId, string $name, string $email){
        $this->userId = $userId;
        $this->name = $name;
        $this->email = $email;
    }
}
