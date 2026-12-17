<?php
require_once "auth.php";
require_once "db.php";
require_once "functions.php";
require_role(["admin", "security"]);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: register.php");
    exit;
}
csrf_verify();

$name          = trim($_POST["visitor_name"] ?? "");
$mobile_number = trim($_POST["mobile_number"] ?? "");
$id_number     = trim($_POST["id_number"] ?? "");
$company       = trim($_POST["company"] ?? "");
$purpose       = trim($_POST["purpose"] ?? "");
$host_id       = filter_input(INPUT_POST, "host_id", FILTER_VALIDATE_INT);
$pre_id        = filter_input(INPUT_POST, "pre_id", FILTER_VALIDATE_INT) ?: null;

if (
    $name === "" || strlen($name) > 100 ||
    $mobile_number === "" || strlen($mobile_number) > 20 ||
    $id_number === "" || strlen($id_number) > 30 ||
    strlen($company) > 150 ||
    $purpose === "" || strlen($purpose) > 255 ||
    !$host_id || $host_id < 1
) {
    exit("Invalid input. Go back to the registration page and check your details.");
}

$hostStmt = $pdo->prepare(
    "SELECT id, full_name, department, email
     FROM users WHERE id = ? AND role = 'host' AND is_active = 1"
);
$hostStmt->execute([$host_id]);
$host = $hostStmt->fetch();
if (!$host) {
    exit("The selected person was not found. Go back and choose again.");
}
$department = $host["department"] ?: "Administration";

// Group name comes from the pre-registration, if there is one.
$group = null;
if ($pre_id) {
    $p = $pdo->prepare("SELECT group_name FROM pre_registrations WHERE id = ? AND status = 'pending'");
    $p->execute([$pre_id]);
    $row = $p->fetch();
    if ($row) { $group = $row["group_name"]; } else { $pre_id = null; }
}

$photo = save_photo($_POST["photo_data"] ?? null);   // optional

try {
    $pdo->beginTransaction();

    $pdo->prepare(
        "INSERT INTO visitors
            (visitor_name, mobile_number, id_number, company, purpose,
             person_to_visit, department, host_id, photo_file, group_name)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    )->execute([
        $name, $mobile_number, $id_number, $company, $purpose,
        $host["full_name"], $department, $host["id"], $photo, $group,
    ]);
    $visitorId = (int)$pdo->lastInsertId();

    // Use the database clock so the ID, badge and alert all agree.
    $info = $pdo->prepare(
        "SELECT DATE_FORMAT(arrival_time, '%y%m%d') AS d,
                DATE_FORMAT(arrival_time, '%H:%i')  AS t
         FROM visitors WHERE id = ?"
    );
    $info->execute([$visitorId]);
    $when = $info->fetch();

    $code = "V" . $when["d"] . "-" . str_pad((string)$visitorId, 4, "0", STR_PAD_LEFT);
    $pdo->prepare("UPDATE visitors SET visitor_code = ? WHERE id = ?")->execute([$code, $visitorId]);

    if ($pre_id) {
        $pdo->prepare(
            "UPDATE pre_registrations SET status = 'arrived', visitor_id = ?
             WHERE id = ? AND status = 'pending'"
        )->execute([$visitorId, $pre_id]);
    }

    $who     = $company !== "" ? "$name ($company)" : $name;
    $message = "$who checked in at {$when["t"]} to see you. Purpose: $purpose";
    notify_user($pdo, (int)$host["id"], $visitorId, $message);

    $pdo->commit();
        audit_log($pdo, (int)$_SESSION["user_id"], "visitor_create", "Visitor $name (ID $visitorId) created");

} catch (PDOException $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    if ($photo) { @unlink(__DIR__ . "/storage/photos/" . $photo); }
    error_log($e->getMessage());
    http_response_code(500);
    exit("Unable to register the visitor. Please check the database setup (run features.sql).");
}

send_host_email(
    $host["email"] ?? null,
    "Visitor at the gate: $name",
    "$message\nVisitor ID: $code"
);

$_SESSION["flash"] = ["success", "Visitor $name registered. Visitor ID: $code", "visitor_id" => $visitorId];
header("Location: register.php");
exit;