<?php 

class UserRegisteredHook{

    public int $id = 0;
    public string $name = '';
    public string $email = '';

    function __construct(int $id, string $name, string $email){
        $this->id = $id;
        $this->name = $name;
        $this->email = $email;
    }
}
