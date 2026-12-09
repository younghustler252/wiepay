<?php 

class PaymentMethodFilter{

    public array $methods = [];
    // What the order comes to, so an option that only applies above or below a
    // figure can decide for itself whether to appear.
    public float $total = 0.0;

    public function __construct(array $methods, float $total = 0.0){
        $this->methods = $methods;
        $this->total = $total;
    }

    public function addMethod(string $key, string $label, string $description = ''){
        $this->methods[$key] = [
            'key' => $key,
            'label' => $label,
            'description' => $description,
            'fields' => [],
        ];
    }

    // One more answer a method needs before it can be used, asked for on the
    // checkout form itself: how many instalments, which saved card, and so on.
    // type is 'select', in which case $options is value => label, or 'text'.
    // Whatever is declared here is what the checkout collects and passes on, so
    // nothing else off that form can reach the payment.
    public function addField(
        string $key,
        string $name,
        string $label,
        string $type = 'select',
        array $options = [],
        string $value = ''
    ){
        if (!isset($this->methods[$key])){
            return $this;
        }

        $this->methods[$key]['fields'][$name] = [
            'name' => $name,
            'label' => $label,
            'type' => $type,
            'options' => $options,
            'value' => $value,
        ];

        return $this;
    }

    public function fields(string $key){
        return $this->methods[$key]['fields'] ?? [];
    }

    public function removeMethod(string $key){
        unset($this->methods[$key]);
    }

    public function has(string $key){
        return isset($this->methods[$key]);
    }

}
