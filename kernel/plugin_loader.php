<?php 

$hook_actions = [];
$hook_filters = [];

function add_action(string $hookClass, string $class, string $method){
    global $hook_actions;
    $hook_actions[$hookClass][] = [
        "class" => $class,
        "method" => $method
    ];
}

function do_action(object $hookObject){
    $hookClass = get_class($hookObject);
    global $glob_listeners;
    // global $hook_actions;

    foreach($glob_listeners as $listener){
        $fn = $listener . '_' . $hookClass;
        if(function_exists($fn)){
            $fn($hookObject);
        }
    }
}


// to remove
function add_filter(string $hookClass, string $class, string $method){
    global $hook_filters;
    $hook_filters[$hookClass][] = [
        "class" => $class,
        "method" => $method
    ];
}

/**
 * Apply registered filters to the given hook object.
 *
 * @template T of object
 * @param T $hookObject The hook object to filter.
 * @return T The filtered hook object.
 */
function apply_filter(object $hookObject){
    global $glob_listeners;
    // print_r($glob_listeners);

    $hookClass = get_class($hookObject);

    foreach($glob_listeners as $listener){
        $fn = $listener . '_' . $hookClass;
        if(function_exists($fn)){
            $fn($hookObject);
        }
    }
    return $hookObject;
}


