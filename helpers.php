<?php

// Send PHP and application logs to a file under storage/logs. Without this,
// error_log() has nowhere useful to go under php -S (and storage/logs stays empty).
function configure_error_log()
{
    $dir = __DIR__ . '/storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    $path = $dir . '/app.log';
    ini_set('log_errors', '1');
    ini_set('error_log', $path);
}

configure_error_log();

function load_config(string $key)
{
    global $config;
    $values = $config[$key] ?? [];

    // Settings saved in the back office override the file, so changing the
    // platform name or the mail driver takes effect without an edit and a
    // deploy. The database's own credentials cannot come from the database, and
    // Core may not be loaded yet, so both cases fall through to the file.
    if ($key != 'database' && function_exists('Setting_overlay')) {
        $values = Setting_overlay($key, $values);
    }

    return $values;
}


function load_value_objects()
{
    $dir = glob("ValueObjects/*");
    foreach ($dir as $d) {
        $file = $d;
        if (file_exists($file)) {
            include_once $file;
        }
    }
}

function load_core()
{
    global $glob_listeners;
    $dir = glob("Core/*");
    foreach ($dir as $d) {
        $file = $d;
        if (file_exists($file)) {
            $basename = basename($file);
            $basename = str_replace('.php', '', $basename);
            $glob_listeners[$basename] = $basename;    
            include_once $file;
        }
    }
}

function load_modules()
{
    global $glob_listeners;
    $dir = glob("Modules/*");
    foreach ($dir as $d) {
        $file = $d;
        if (file_exists($file)) {
            $basename = basename($file);
            $basename = str_replace('.php', '', $basename);
            $glob_listeners[$basename] = $basename;
            include_once $file;
        }
    }
}

function load_filters(){
    $dir = glob("Events/Filters/*");
    foreach ($dir as $d) {
        $file = $d;
        if (file_exists($file)) {
            include_once $file;
        }
    }
}

function load_hooks(){
    $dir = glob("Events/Hooks/*");
    foreach ($dir as $d) {
        $file = $d;
        if (file_exists($file)) {
            include_once $file;
        }
    }
}

function resolve_template(string $name)
{
    $name = trim($name, '/');
    if ($name === '' || strpos($name, '..') !== false || strpos($name, "\0") !== false) {
        return null;
    }

    foreach (['templates/components/', 'templates/'] as $directory) {
        $path = $directory . $name . '.tpl.php';
        if (is_file($path)) {
            return $path;
        }
    }

    return null;
}

function load_template(string $template, array $data = [], string $layout = "default")
{
    $template_path = resolve_template($template);
    if ($template_path === null) {
        throw new Exception("Template {$template} not found");
    }

    $layout_path = $layout !== '' ? resolve_template($layout) : null;

    extract($data);
    ob_start();
    include $template_path;
    $content = ob_get_clean();

    if ($layout_path !== null) {
        include $layout_path;
    } else {
        echo $content;
    }
}

// Page files call start before the HTML and stop after. The captured body is
// handed to the matching layout as $content. Pass the same $data used for
// extract() so layout variables (flash) are visible inside the helper scope.
function fe_start(array $data = [])
{
    $GLOBALS['_page_layout_data'] = $data;
    ob_start();
}

function fe_stop()
{
    $content = ob_get_clean();
    extract($GLOBALS['_page_layout_data'] ?? []);
    unset($GLOBALS['_page_layout_data']);
    include 'templates/default.tpl.php';
}

function admin_start(array $data = [])
{
    $GLOBALS['_page_layout_data'] = $data;
    ob_start();
}

function admin_stop()
{
    $content = ob_get_clean();
    extract($GLOBALS['_page_layout_data'] ?? []);
    unset($GLOBALS['_page_layout_data']);
    include 'templates/admin.tpl.php';
}


function get_request_uri()
{
    $uri = $_SERVER['REQUEST_URI'];

    $queryPosition = strpos($uri, '?');
    if ($queryPosition !== false) {
        $uri = substr($uri, 0, $queryPosition);
    }

    // Routes are registered without a trailing slash, so /products/ matches /products.
    if (strlen($uri) > 1) {
        $uri = rtrim($uri, '/');
    }

    return $uri === '' ? '/' : $uri;
}

function get_request_method()
{
    return $_SERVER['REQUEST_METHOD'];
}

function get_request_data()
{
    return $_REQUEST;
}

function get_request_param(string $param)
{
    return $_REQUEST[$param] ?? null;
}

function get_request_file(string $field)
{
    return $_FILES[$field] ?? [];
}

function get_request_files()
{
    return $_FILES;
}

function set_session(string $key,mixed $value){
    $sessionConfig = load_config('session');  
    $sessionKey = $sessionConfig['key'];
    if (!isset($_SESSION[$sessionKey])){
        $_SESSION[$sessionKey] = [];
    }
    $_SESSION[$sessionKey][$key] = $value;
}

function get_session(string $key){
    $sessionConfig = load_config('session');  
    $sessionKey = $sessionConfig['key'];
    return $_SESSION[$sessionKey][$key] ?? null;
}

function forget_session(string $key){
    $sessionConfig = load_config('session');
    $sessionKey = $sessionConfig['key'];
    unset($_SESSION[$sessionKey][$key]);
}

function set_flash(string $message, string $type = 'info'){
    set_session('flash', ['message' => $message, 'type' => $type]);
}

function take_flash(){
    $flash = get_session('flash');
    forget_session('flash');
    return $flash;
}

function url(string $path = '/'){
    $appConfig = load_config('app');
    $base = rtrim($appConfig['url'] ?? '', '/');
    if ($path === '' || $path[0] != '/') {
        $path = '/' . $path;
    }

    return $base . $path;
}

function redirect(string $path){
    $location = strpos($path, 'http') === 0 ? $path : url($path);
    header("Location: " . $location);
    exit;
}

// Only a path inside this app is an acceptable redirect target. Guarding here
// stops a crafted ?next= from bouncing someone off the site after they sign in,
// and keeps CR/LF out of the Location header.
function local_path(string $path, string $fallback = '/'){
    if ($path === '' || $path[0] != '/'){
        return $fallback;
    }

    // "//evil.com" and "/\evil.com" are both read as another host by browsers.
    if (strpos($path, '//') === 0 || strpos($path, '/\\') === 0){
        return $fallback;
    }

    if (preg_match('/[\r\n\x00]/', $path)){
        return $fallback;
    }

    return $path;
}

function can(string $permission){
    return Access_can($permission);
}

function csrf_field(){
    echo '<input type="hidden" name="_token" value="' . htmlspecialchars(Csrf_token()) . '">';
}

function generate_reference(string $prefix){
    return $prefix . '_' . time() . '_' . bin2hex(random_bytes(4));
}

function format_money(float $amount){
    $appConfig = load_config('app');
    $symbol = $appConfig['currency_symbol'] ?? '';
    return $symbol . number_format($amount, 2);
}

// Same idea as Product_saving: status labels live on Core/Order, templates echo.
function order_payment_label($status){
    $statuses = Order_paymentStatuses();
    $key = (string) $status;

    return $statuses[$key] ?? $key;
}

function order_fulfillment_label($status){
    $statuses = Order_fulfillmentStatuses();
    $key = (string) ($status === null || $status === '' ? 'unassigned' : $status);

    return $statuses[$key] ?? $key;
}


function route_listen(string $uri, string $method){
    // File-based routing: /products → pages/products.page.php, / → pages/index.page.php
    $path = trim($uri, '/');
    if ($path === '') {
        $path = 'index';
    }
    $page = PAGES_DIR . '/' . $path . '.page.php';
    if (!file_exists($page)) {
        throw new Exception("404");
    }

    // Guard after the page exists so unknown paths stay 404, not 419.
    Csrf_guard($uri === '' ? '/' : $uri, $method);

    include $page;
}