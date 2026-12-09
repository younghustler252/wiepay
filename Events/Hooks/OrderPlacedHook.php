<?php 

class OrderPlacedHook{

    public int $id = 0;
    public string $email = '';
    public float $total = 0.0;
    public string $paymentMethod = '';
    public string $reference = '';

    function __construct(int $id, string $email, float $total, string $paymentMethod, string $reference){
        $this->id = $id;
        $this->email = $email;
        $this->total = $total;
        $this->paymentMethod = $paymentMethod;
        $this->reference = $reference;
    }
}
