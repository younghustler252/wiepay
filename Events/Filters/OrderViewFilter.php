<?php 

// View context for the customer /order receipt. Providers annotate the order
// for display, attach line items and collect side panels so CheckoutModule::show
// stays a thin passer of already-shaped data (same idea as CheckoutViewFilter).
class OrderViewFilter{

    public array $order = [];
    public array $items = [];
    public array $panels = [];
    public array $fulfillmentStatuses = [];
    public array $paymentStatuses = [];
    public $flash = null;

    public function __construct(array $order){
        $this->order = $order;
    }

    public function setOrder(array $order){
        $this->order = $order;
        return $this;
    }

    public function setItems(array $items){
        $this->items = $items;
        return $this;
    }

    public function setPanels(array $panels){
        $this->panels = $panels;
        return $this;
    }

    public function setFulfillmentStatuses(array $fulfillmentStatuses){
        $this->fulfillmentStatuses = $fulfillmentStatuses;
        return $this;
    }

    public function setPaymentStatuses(array $paymentStatuses){
        $this->paymentStatuses = $paymentStatuses;
        return $this;
    }

    public function setFlash($flash){
        $this->flash = $flash;
        return $this;
    }

}
