<?php 

// Every module declares the permissions it owns here, so the list of what can be
// granted grows with the modules installed rather than with a hardcoded table.
// install.php syncs these declarations into the permissions table.
class PermissionFilter{

    public array $permissions = [];

    public function __construct(array $permissions){
        $this->permissions = $permissions;
    }

    public function add(string $slug, string $name, string $area = 'General', array $defaultRoles = []){
        $this->permissions[$slug] = [
            'slug' => $slug,
            'name' => $name,
            'area' => $area,
            'default_roles' => $defaultRoles,
        ];
    }

    public function slugs(){
        return array_keys($this->permissions);
    }

    public function byArea(){
        $areas = [];
        foreach ($this->permissions as $permission){
            $areas[$permission['area']][] = $permission;
        }
        ksort($areas);

        return $areas;
    }

}
