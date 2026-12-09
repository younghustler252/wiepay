<?php 

class ProductUpdatedHook{

    public int $id = 0;
    public int $merchantId = 0;
    public string $name = '';
    public float $price = 0.0;
    // The field names that actually moved, so a listener can tell a price change
    // from a typo fixed in the description.
    public array $changed = [];

    function __construct(int $id, int $merchantId, string $name, float $price, array $changed){
        $this->id = $id;
        $this->merchantId = $merchantId;
        $this->name = $name;
        $this->price = $price;
        $this->changed = $changed;
    }
}
