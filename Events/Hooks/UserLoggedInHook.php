<?php 

class UserLoggedInHook{

    public string $email = '';
    public string $password = '';
    public int $id = 0;

    function __construct(string $email, string $password, int $id = 0){
        $this->email = $email;
        $this->password = $password;
        $this->id = $id;
    }
}
