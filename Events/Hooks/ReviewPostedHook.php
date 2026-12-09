<?php 

class ReviewPostedHook{

    public int $id = 0;
    public int $productId = 0;
    public int $userId = 0;
    public int $rating = 0;
    // 'posted' the first time, 'updated' when the customer changed their mind.
    public string $action = '';

    function __construct(int $id, int $productId, int $userId, int $rating, string $action){
        $this->id = $id;
        $this->productId = $productId;
        $this->userId = $userId;
        $this->rating = $rating;
        $this->action = $action;
    }
}
