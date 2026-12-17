<?php
require_once "auth.php";
require_once "db.php";
require_once "functions.php";
require_role(["admin", "security"]);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: visitors.php");
    exit;
}

$id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit("Invalid visitor ID.");
}

$stmt = $pdo->prepare(
    "UPDATE visitors
     SET departure_time = NOW()
     WHERE id = ? AND departure_time IS NULL"
);

$stmt->execute([$id]);
audit_log($pdo, (int)$_SESSION["user_id"], "visitor_checkout", "Visitor ID $id checked out");

header("Location: visitors.php?checkout=1");
exit;
?>