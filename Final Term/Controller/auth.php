<?php
require_once __DIR__ . "/request.php";
require_once __DIR__ . "/../Model/db.php";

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
