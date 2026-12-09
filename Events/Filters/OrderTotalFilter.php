<?php 

class OrderTotalFilter{

    public float $total = 0.0;
    public array $adjustments = [];

    public function __construct(float $total){
        $this->total = $total;
    }

    public function discount(string $label, float $amount){
        if ($amount <= 0) {
            return;
        }

        if ($amount > $this->total) {
            $amount = $this->total;
        }

        $this->total = $this->total - $amount;
        $this->adjustments[] = ['label' => $label, 'amount' => -$amount];
    }

    public function charge(string $label, float $amount){
        if ($amount <= 0) {
            return;
        }

        $this->total = $this->total + $amount;
        $this->adjustments[] = ['label' => $label, 'amount' => $amount];
    }

}
