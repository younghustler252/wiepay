<?php 

class CategoryDeletedHook{

    public int $id = 0;
    public string $name = '';
    public int $adminId = 0;

    function __construct(int $id, string $name, int $adminId){
        $this->id = $id;
        $this->name = $name;
        $this->adminId = $adminId;
    }
}
