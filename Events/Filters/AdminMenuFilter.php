<?php 

// Back office sections are contributed by the modules that own them, so the
// admin layout never needs to know what features exist.
class AdminMenuFilter{

    public array $items = [];

    public function addItem(string $label, string $uri, string $permission = '', int $position = 50){
        $this->items[] = [
            'label' => $label,
            'uri' => $uri,
            'permission' => $permission,
            'position' => $position,
        ];
    }

    public function sorted(){
        $items = $this->items;
        usort($items, function ($first, $second) {
            return $first['position'] - $second['position'];
        });

        return $items;
    }

}
