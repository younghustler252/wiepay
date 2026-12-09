<?php 

class ProductBulkImportedHook{

    public int $merchantId = 0;
    public int $created = 0;
    public int $failed = 0;
    public array $errors = [];

    function __construct(int $merchantId, int $created, int $failed, array $errors){
        $this->merchantId = $merchantId;
        $this->created = $created;
        $this->failed = $failed;
        $this->errors = $errors;
    }
}
