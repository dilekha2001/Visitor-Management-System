<?php
require_once "db.php";
require_once "functions.php";

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Record the logout while we still know who the user is.
$userId = (int)($_SESSION["user_id"] ?? 0);
if ($userId > 0) {
    try {
        audit_log($pdo, $userId, "logout", "User logged out");
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
}

// End the session completely, including the browser cookie.
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}
session_destroy();

header("Location: login.php");
exit;