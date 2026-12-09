<?php 

class NavigationFilter{

    public array $links = [];
    public array $search = [];

    public function __construct(array $links){
        $this->links = $links;
    }

    // A link that changes state asks for POST, which keeps its token out of the URL.
    //
    // The header has three slots: "main" sits beside the brand, "account" sits on
    // the right with the sign in and profile links, and "cart" is the icon at the
    // end. A module that does not care lands in "main" and renders as plain text.
    // An icon is a Font Awesome name and a badge is the little count on the icon.
    public function addLink(string $label, string $uri, int $position = 50, string $method = 'GET', array $options = []){
        $this->links[] = [
            'label' => $label,
            'uri' => $uri,
            'position' => $position,
            'method' => strtoupper($method),
            'group' => $options['group'] ?? 'main',
            'icon' => $options['icon'] ?? '',
            'badge' => $options['badge'] ?? '',
            'children' => [],
            // A shortcut is a link that is also reachable somewhere else, so the
            // header may drop it when the row is tight rather than squash the lot.
            'shortcut' => !empty($options['shortcut']),
            // Paths that should light this link up besides its own uri.
            'match' => $options['match'] ?? [],
        ];

        return $this;
    }

    // A header row is only so wide, so a module with more links than it deserves
    // can hand over one label with the rest folded underneath it. The uri is where
    // the label itself goes for anyone who cannot open a menu.
    public function addMenu(string $label, string $uri, array $items, int $position = 50, array $options = []){
        $children = [];
        foreach ($items as $item){
            $children[] = $this->menuItem($item);
        }

        $this->links[] = [
            'label' => $label,
            'uri' => $uri,
            'position' => $position,
            'method' => 'GET',
            'group' => $options['group'] ?? 'main',
            'icon' => $options['icon'] ?? '',
            'badge' => $options['badge'] ?? '',
            'children' => $children,
            'shortcut' => false,
        ];

        return $this;
    }

    // Which is how a second module drops something into a menu it does not own.
    public function addToMenu(string $label, array $item){
        foreach ($this->links as $at => $link){
            if ($link['label'] === $label && !empty($link['children'])){
                $this->links[$at]['children'][] = $this->menuItem($item);
                return $this;
            }
        }

        return $this;
    }

    // An item carries a note of its own — a count, a price, whatever the module
    // wants beside the label — and nothing else has to know what it means.
    public function menuItem(array $item){
        return [
            'label' => (string) ($item['label'] ?? ''),
            'uri' => (string) ($item['uri'] ?? '/'),
            'note' => (string) ($item['note'] ?? ''),
        ];
    }

    // The header only shows a search box if a module asks for one, so the layout
    // does not have to know which module owns the product listing.
    public function addSearch(string $uri, string $name = 'q', string $placeholder = 'Search', string $value = ''){
        $this->search = [
            'uri' => $uri,
            'name' => $name,
            'placeholder' => $placeholder,
            'value' => $value,
        ];

        return $this;
    }

    public function sorted(string $group = ''){
        $links = [];
        foreach ($this->links as $link){
            // Links added before groups existed still read as "main".
            $its = $link['group'] ?? 'main';
            if ($group === '' || $its === $group){
                $links[] = $link;
            }
        }

        usort($links, function ($first, $second) {
            return $first['position'] - $second['position'];
        });

        return $links;
    }

}
