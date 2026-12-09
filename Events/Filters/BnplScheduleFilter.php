<?php 

// The instalment plan Core worked out from the settings, offered up before any
// of it is written down. A module can reshape it here: charge a larger deposit,
// move a due date off a weekend, or hand back a different number of payments
// for a particular customer.
//
// Each instalment is ['position' => int, 'amount' => float, 'due_at' => 'Y-m-d H:i:s'].
class BnplScheduleFilter{

    public float $total = 0.0;
    public int $intervals = 0;
    public int $intervalDays = 0;
    public array $installments = [];

    public function __construct(float $total, int $intervals, int $intervalDays, array $installments){
        $this->total = $total;
        $this->intervals = $intervals;
        $this->intervalDays = $intervalDays;
        $this->installments = $installments;
    }

    public function replace(array $installments){
        $this->installments = $installments;

        return $this;
    }

    // Moves one payment's expected date without touching what is owed.
    public function moveDueDate(int $position, string $dueAt){
        foreach ($this->installments as $index => $installment){
            if ((int) $installment['position'] == $position){
                $this->installments[$index]['due_at'] = $dueAt;
            }
        }

        return $this;
    }

    public function total(){
        $total = 0.0;
        foreach ($this->installments as $installment){
            $total = $total + (float) $installment['amount'];
        }

        return round($total, 2);
    }

}
