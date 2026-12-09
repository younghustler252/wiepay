<?php 

// View context for the /checkout page. Providers fill the order summary,
// payment methods, signed-in account and flash so another module can extend
// the page without editing CheckoutModule::index.
class CheckoutViewFilter{

    public array $summary = [];
    public array $methods = [];
    public ?array $account = null;
    public $flash = null;

    public function setSummary(array $summary){
        $this->summary = $summary;
        return $this;
    }

    public function setMethods(array $methods){
        $this->methods = $methods;
        return $this;
    }

    public function setAccount(?array $account){
        $this->account = $account;
        return $this;
    }

    public function setFlash($flash){
        $this->flash = $flash;
        return $this;
    }

}
