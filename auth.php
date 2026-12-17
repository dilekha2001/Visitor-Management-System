<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

// Where each role starts after signing in.
function home_for_role(string $role): string {
    if ($role === "host")    { return "my_visitors.php"; }
    if ($role === "hradmin") { return "users.php"; }
    return "index.php";
}

// Stop anyone whose role is not allowed on this page.
function require_role(array $roles): void {
    $role = $_SESSION["user_role"] ?? "";

    if (!in_array($role, $roles, true)) {
        header("Location: " . home_for_role($role));
        exit;
    }
}