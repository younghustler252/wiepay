<?php 

class CategorySavedHook{

    public int $id = 0;
    public string $name = '';
    public string $slug = '';
    public string $action = '';
    public bool $hasImage = false;
    public int $adminId = 0;

    function __construct(int $id, string $name, string $slug, string $action, bool $hasImage, int $adminId){
        $this->id = $id;
        $this->name = $name;
        $this->slug = $slug;
        $this->action = $action;
        $this->hasImage = $hasImage;
        $this->adminId = $adminId;
    }
}
