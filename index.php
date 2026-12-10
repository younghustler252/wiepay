<?php
if (PHP_SAPI === 'cli-server') {
    $requested = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $asset = realpath(__DIR__ . $requested);
    if ($asset !== false && is_file($asset) && strpos($asset, __DIR__ . '/assets/') === 0) {
        return false;
    }
}

// Lax stops the session cookie riding along with a cross-site POST, which backs
// up the CSRF token rather than replacing it. Secure follows the scheme so local
// http still works.
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);
session_start();
$config = require 'config.php';
include_once 'helpers.php';
include_once 'database.php';
include_once 'kernel/plugin_loader.php';

define('PAGES_DIR', __DIR__ . '/pages');

$glob_listeners = [];

load_filters();
load_hooks();
load_value_objects();

load_core();
load_modules();

try {   
    // Customers and sellers see different sites.
    $detour = Access_detour(get_request_uri());

    if ($detour !== null){
        redirect($detour);
    } else {
        route_listen(
            get_request_uri(),
            get_request_method()
        );
    }
} catch (Exception $e) {
    $message = $e->getMessage();
    if ($message == "404"){
        http_response_code(404);
        render_safely('404');
    }elseif ($message == "403"){
        // Signed in, but without the permission the route asks for.
        http_response_code(403);
        render_safely('forbidden');
    }elseif ($message == "419"){
        // A missing or stale CSRF token, which is usually a form left open too long.
        http_response_code(419);
        render_safely('expired');
    }else{
        // Anything reaching here is unexpected, so the detail goes to the log
        // rather than to the visitor.
        http_response_code(500);
        error_log($message);
        render_safely('error');
    }
}

function render_safely(string $template)
{
    try {
        load_template($template);
    } catch (Exception $e) {
        // The layout itself failed, so fall back to plain text.
        error_log($e->getMessage());
        $plain = [
            '404' => 'Page not found',
            'forbidden' => 'You do not have permission to do that',
            'expired' => 'That form expired, please go back and try again',
        ];
        echo $plain[$template] ?? 'Something went wrong on our side';
    }

    
}