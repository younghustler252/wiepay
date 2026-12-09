<?php 

class ReviewDeletedHook{

    public int $id = 0;
    public int $productId = 0;
    public int $userId = 0;

    function __construct(int $id, int $productId, int $userId){
        $this->id = $id;
        $this->productId = $productId;
        $this->userId = $userId;
    }
}
