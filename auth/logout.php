<?php
require_once("../config/security.php");
require_once("../config/database.php");
require_once("../config/admin_activity.php");
crims_start_session();

if (!empty($_SESSION['admin_id'])) {
    crims_log_admin_activity(
        $conn,
        'LOGOUT',
        'Auth',
        'Logged out of Admin Panel',
        (int)$_SESSION['admin_id'],
        (string)($_SESSION['admin_name'] ?? ''),
        (string)($_SESSION['admin_username'] ?? '')
    );
}

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}
session_destroy();

header("Location: login.php");
exit();