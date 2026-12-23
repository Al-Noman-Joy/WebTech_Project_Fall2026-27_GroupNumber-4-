<?php
// Shared session and database settings for all portals.
if (!isset($page)) {
    http_response_code(404);
    exit;
}
require_once __DIR__ . "/Model/db.php";

date_default_timezone_set('Asia/Dhaka');
ini_set('display_errors', '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

const ROLES = ['donor', 'receiver', 'volunteer', 'admin'];
const AREAS = ['Dhaka', 'Chattogram', 'Sylhet', 'Khulna'];
const OPTIONS = [
    'donor' => ['Prepared food', 'Raw ingredients', 'Packaged food'],
    'receiver' => ['Family', 'Organization'],
    'volunteer' => ['Weekdays', 'Weekends'],
    'admin' => []
];
const OPTION_LABELS = ['donor' => 'Food types', 'receiver' => 'Receiver type', 'volunteer' => 'Available on'];
const GENDERS = ['Male', 'Female', 'Prefer not to say'];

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

function openSession($db, $user, $remember)
{
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['uid'] = $user['id'];
    $_SESSION['version'] = $user['session_version'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $db->remember($user['id'], $token);
        setcookie('fl_remember', $token, COOKIE_OPTIONS + ['expires' => time() + 7 * 86400]);
    }
}

function closeSession($db)
{
    $token = input($_COOKIE, 'fl_remember');
    if ($token !== '') {
        $db->forget($token);
    }
    setcookie('fl_remember', '', COOKIE_OPTIONS + ['expires' => time() - 86400]);
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

function currentUser($db)
{
    if (isset($_SESSION['uid'])) {
        $user = $db->getUser($_SESSION['uid']);
        if ($user && $user['status'] === 'approved' && $user['session_version'] === $_SESSION['version']) {
            return $user;
        }
        closeSession($db);
    } elseif ($token = input($_COOKIE, 'fl_remember')) {
        $user = $db->consumeToken($token);
        if ($user && $user['status'] === 'approved') {
            openSession($db, $user, true);
            return $user;
        }
        closeSession($db);
    }
    return null;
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

function displayStatus($row)
{
    if (!in_array($row['status'], ['in_transit', 'completed', 'cancelled'], true)
        && strtotime($row['deadline']) <= time()) {
        return 'expired';
    }
    return $row['status'];
}

// A row lock prevents two people from taking the same donation.
function changeDonation($db, $user, $action, $change)
{
    return $db->transaction(function () use ($db, $user, $action, $change) {
        $row = $db->donationById(numberInput($_POST, "id"), true);
        if (!$row || $row["version"] !== numberInput($_POST, "version")) {
            throw new DomainException("This listing changed. Check its current status.");
        }
        if (!isset(allowedActions($row, $user)[$action])) {
            throw new DomainException("This action is unavailable for your account or this donation.");
        }
        if (in_array($action, ["request", "claim", "approve"], true)) {
            foreach (array_filter([$row["donor_id"], $row["receiver_id"]]) as $id) {
                if ($db->getUser($id)["status"] !== "approved") {
                    throw new DomainException("A participant account is inactive.");
                }
            }
        }
        $event = $change($row, $action, $user);
        $db->transition($row, $user["id"], $event);
        return ucfirst(str_replace("_", " ", $event)) . ".";
    });
}

function reopenDonation(&$row)
{
    $row["previous_receiver"] = $row["receiver_id"];
    $row["receiver_id"] = $row["delivery_address"] = $row["method"] = null;
    $row["status"] = "available";
}

// Open the shared database. The first administrator can initialize it on localhost.
if (!extension_loaded('mysqli')) {
    stopRequest(503, 'Enable the mysqli extension or start the project with XAMPP PHP.');
}
$db = null;
$user = null;
$setup = false;
try {
    $db = new Database();
    $setup = !$db->hasAdmin();
    if (!$db->hasRoleTable()) {
        stopRequest(503, "Existing database detected. Back it up and import Model/path.sql once in phpMyAdmin to link your user roles.");
    }
} catch (mysqli_sql_exception $error) {
    if (LOCAL && in_array($error->getCode(), [1049,1146], true)) {
        $db = null;
        $setup = true;
    } else {
        stopRequest(503, 'Database unavailable. Start MySQL in XAMPP and check Model/db.php.');
    }
}

if ($setup && !LOCAL) {
    stopRequest(503, "The first administrator must register on localhost.");
}
$user = $setup ? null : currentUser($db);
$errors = [];
$data = [];
$action = input($_POST, "action");

// The role is set in the controller for this page.
if ($setup && !in_array($page, ["home", "login", "registration"], true)) {
    redirect(rolePath("admin", "registration"));
}

if (in_array($page, ["home", "login", "registration"], true)) {
    if ($user) {
        redirect(rolePath($user["role"], "dashboard"));
    }
    return;
}

if (!$user) {
    redirect(loginPath($role), "Please log in to continue.", "info");
}

if ($user["role"] !== $role) {
    stopRequest(403, "Your account cannot access this portal.");
}
