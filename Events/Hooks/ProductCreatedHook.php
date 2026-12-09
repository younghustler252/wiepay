<?php 

class ProductCreatedHook{

    public int $id = 0;
    public int $merchantId = 0;
    public string $name = '';
    public float $price = 0.0;

    function __construct(int $id, int $merchantId, string $name, float $price){
        $this->id = $id;
        $this->merchantId = $merchantId;
        $this->name = $name;
        $this->price = $price;
    }
}
