<?php 

// Every module declares the settings it owns here, so the back office settings
// page manages the whole application without knowing what features exist.
//
// A setting name is dotted and names the config section and key it overrides:
// 'app.name' overlays config.php's app => name, which is how a saved setting
// reaches code that only ever calls load_config().
class SettingFilter{

    public array $groups = [];

    public function __construct(array $groups){
        $this->groups = $groups;
    }

    public function addGroup(string $key, string $label, string $description = '', int $position = 50){
        if (!isset($this->groups[$key])){
            $this->groups[$key] = [
                'key' => $key,
                'label' => $label,
                'description' => $description,
                'position' => $position,
                'settings' => [],
                'actions' => [],
            ];
        }

        return $this;
    }

    // type is one of text, textarea, number, email, password, select, checkbox.
    // A password is never rendered back to the browser, and leaving it blank on
    // save keeps whatever is already stored.
    public function add(
        string $group,
        string $name,
        string $label,
        string $type = 'text',
        string $default = '',
        array $options = [],
        string $help = ''
    ){
        $this->addGroup($group, ucfirst($group));

        $this->groups[$group]['settings'][$name] = [
            'name' => $name,
            // PHP rewrites a dot in a form field name to an underscore, so the
            // browser is given a safe name and the dotted one is recovered on
            // save. See Setting::save().
            'field' => str_replace('.', '__', $name),
            'label' => $label,
            'type' => $type,
            'default' => $default,
            'options' => $options,
            'help' => $help,
            'group' => $group,
        ];

        return $this;
    }

    // A group can carry a button of its own, which is how the mail settings get
    // a "send test email" without the settings page knowing mail exists.
    public function addAction(
        string $group,
        string $label,
        string $uri,
        string $field = '',
        string $fieldLabel = '',
        string $help = ''
    ){
        $this->addGroup($group, ucfirst($group));

        $this->groups[$group]['actions'][] = [
            'label' => $label,
            'uri' => $uri,
            'field' => $field,
            'field_label' => $fieldLabel,
            'help' => $help,
        ];

        return $this;
    }

    public function sorted(){
        $groups = $this->groups;
        usort($groups, function ($first, $second) {
            return $first['position'] - $second['position'];
        });

        return $groups;
    }

    public function group(string $key){
        return $this->groups[$key] ?? null;
    }

    public function settings(){
        $flat = [];
        foreach ($this->groups as $group){
            foreach ($group['settings'] as $setting){
                $flat[$setting['name']] = $setting;
            }
        }

        return $flat;
    }

    public function find(string $name){
        $settings = $this->settings();
        return $settings[$name] ?? null;
    }

    public function defaults(){
        $defaults = [];
        foreach ($this->settings() as $setting){
            $defaults[$setting['name']] = $setting['default'];
        }

        return $defaults;
    }

}
