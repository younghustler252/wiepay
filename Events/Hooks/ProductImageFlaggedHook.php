<?php 

class ProductImageFlaggedHook{

    public int $id = 0;
    public int $productId = 0;
    public int $adminId = 0;
    public string $reason = '';

    function __construct(int $id, int $productId, int $adminId, string $reason){
        $this->id = $id;
        $this->productId = $productId;
        $this->adminId = $adminId;
        $this->reason = $reason;
    }
}
