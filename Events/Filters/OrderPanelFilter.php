<?php 

// Extra panels down the side of an order page. The order is handed over so a
// module can decide whether it has anything to say about this one, which is how
// an instalment plan shows up on the order it belongs to without the order page
// knowing instalments exist.
class OrderPanelFilter{

    public array $order = [];
    public array $panels = [];

    public function __construct(array $order){
        $this->order = $order;
    }

    // $template names a file in templates/ and $data is what it is rendered with.
    public function addPanel(string $key, string $title, string $template, array $data = [], int $position = 50){
        $this->panels[$key] = [
            'key' => $key,
            'title' => $title,
            'template' => $template,
            'data' => $data,
            'position' => $position,
        ];

        return $this;
    }

    public function removePanel(string $key){
        unset($this->panels[$key]);
    }

    public function sorted(){
        $panels = $this->panels;
        usort($panels, function ($first, $second) {
            return $first['position'] - $second['position'];
        });

        return $panels;
    }

}
