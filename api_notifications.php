<?php
// Small JSON endpoint the sidebar polls to show new-visitor alerts.
require_once "auth.php";
require_once "db.php";
require_once "functions.php";

$userId = (int)$_SESSION["user_id"];
session_write_close();

header("Content-Type: application/json");

$unread = unread_count($pdo, $userId);
$latest = null;

if ($unread > 0) {
    $stmt = $pdo->prepare(
        "SELECT message FROM notifications
         WHERE user_id = ? AND is_read = 0
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute([$userId]);
    $latest = $stmt->fetchColumn() ?: null;
}

echo json_encode(["unread" => $unread, "latest" => $latest]);