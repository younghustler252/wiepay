<?php 

class PasswordChangedHook{

    public int $id = 0;
    public string $name = '';
    public string $email = '';
    public int $changedBy = 0;

    function __construct(int $id, string $name, string $email, int $changedBy){
        $this->id = $id;
        $this->name = $name;
        $this->email = $email;
        $this->changedBy = $changedBy;
    }
}
