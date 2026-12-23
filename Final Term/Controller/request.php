<?php
// Prepare the HTTP request and session before any page sends output.

if (!isset($page)) {
    http_response_code(404);
    exit;
}

date_default_timezone_set('Asia/Dhaka');
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

// Keep sessions and redirects inside the current XAMPP folder.
$path = str_replace("\\", "/", $_SERVER["SCRIPT_NAME"]);
$folder = $page === "home" ? dirname($path) : dirname($path, 4);
define("BASE", rtrim($folder, "/") . "/");

define('LOCAL', in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1','::ffff:127.0.0.1'], true));
define('COOKIE_OPTIONS', [
    'path' => BASE, 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true, 'samesite' => 'Lax'
]);
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; object-src 'none'");
session_name('FOODLOOP');
session_set_cookie_params(COOKIE_OPTIONS);
if (!session_start()) {
    stopRequest(503, 'PHP could not save a session. Check session.save_path in php.ini.');
}
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(32));

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input($array, $key, $trim = true)
{
    $value = $array[$key] ?? '';
    return is_string($value) ? ($trim ? trim($value) : $value) : '';
}

function numberInput($array, $key)
{
    return (int) filter_var(input($array, $key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
}

function redirect($path, $message = '', $kind = 'success')
{
    if ($message !== '') {
        $_SESSION['flash'] = [$message, $kind];
    }
    header('Location: ' . BASE . $path, true, 303);
    exit;
}

function stopRequest($code, $message)
{
    http_response_code($code);
    echo '<!DOCTYPE html><html lang="en"><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>FoodLoop</title><link rel="stylesheet" href="' . e(BASE) . 'View/Design/style.css">';
    echo '<main class="account panel"><h1>FoodLoop</h1><p>' . e($message) . '</p>';
    echo '<a class="button" href="' . e(BASE) . '">Go to home</a></main></html>';
    exit;
}

set_exception_handler(function ($exception) {
    error_log('FoodLoop error ' . $exception->getCode() . ' in ' .
        basename($exception->getFile()) . ' at line ' . $exception->getLine());
    stopRequest(500, 'Something went wrong. Please try again. Check the PHP error log if this continues.');
});

function isPost()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

if (isPost() && !hash_equals($_SESSION['csrf'], input($_POST, 'csrf'))) {
    stopRequest(403, 'This form has expired. Reload the page and try again.');
}
if (!in_array($_SERVER['REQUEST_METHOD'], ['GET','POST','HEAD'], true)) {
    stopRequest(405, 'Unsupported request method.');
}

function loginPath($role)
{
    return rolePath($role, "login");
}

function pageLink($page)
{
    if (in_array($page, ["profile", "reports", "history"], true)) {
        return "dashboard.php?tab=" . $page;
    }
    return $page . ".php";
}

function rolePath($role, $page)
{
    return "View/Pages/" . $role . "/" . pageLink($page);
}

function validText($text, $min, $max)
{
    return !preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $text)
        && preg_match('/^.{'.$min.','.$max.'}$/usD', $text);
}

$errors = [];
$data = [];
$action = input($_POST, "action");
