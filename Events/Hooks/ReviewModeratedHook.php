<?php 

class ReviewModeratedHook{

    public int $id = 0;
    public int $productId = 0;
    public string $status = '';
    public int $adminId = 0;

    function __construct(int $id, int $productId, string $status, int $adminId){
        $this->id = $id;
        $this->productId = $productId;
        $this->status = $status;
        $this->adminId = $adminId;
    }
}
