<?php
// Shared helpers used by every page.

// Email is optional. XAMPP needs sendmail configured before this can work,
// so it is switched off by default. The in-app notification always works.
const MAIL_ENABLED = false;
const MAIL_FROM = "visitors@guestway.example"; // Set a sender address before enabling email.

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function role_label(string $role): string {
    $labels = [
        "admin"    => "Administrator",
        "hradmin"  => "HR Administrator",
        "security" => "Security officer",
        "host"     => "Staff host",
    ];
    return $labels[$role] ?? "User";
}

function unread_count(PDO $pdo, int $userId): int {
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM notifications
         WHERE user_id = ? AND is_read = 0"
    );
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}

function notify_user(PDO $pdo, int $userId, ?int $visitorId, string $message): void {
    $stmt = $pdo->prepare(
        "INSERT INTO notifications (user_id, visitor_id, message)
         VALUES (?, ?, ?)"
    );
    $stmt->execute([$userId, $visitorId, $message]);
}

function send_host_email(?string $to, string $subject, string $body): void {
    if (!MAIL_ENABLED || !$to || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return;
    }
    @mail($to, $subject, $body, "From: " . MAIL_FROM);
}
// ---------------------------------------------------------------------
// Added for the feature update
// ---------------------------------------------------------------------

// Saves a webcam picture (JPEG data URL) outside the web folder.
// Returns the stored file name, or null when there is no valid photo.
function save_photo(?string $dataUrl): ?string {
    $prefix = "data:image/jpeg;base64,";
    if (!$dataUrl || strncmp($dataUrl, $prefix, strlen($prefix)) !== 0) {
        return null;
    }
    $bin = base64_decode(substr($dataUrl, strlen($prefix)), true);
    if ($bin === false || strlen($bin) > 1500000) {
        return null;
    }
    $info = @getimagesizefromstring($bin);
    if (!$info || $info[2] !== IMAGETYPE_JPEG) {
        return null;                       // not a real JPEG
    }
    $dir = __DIR__ . "/storage/photos";
    if (!is_dir($dir) && !mkdir($dir, 0750, true)) {
        return null;
    }
    $name = bin2hex(random_bytes(16)) . ".jpg";
    return file_put_contents($dir . "/" . $name, $bin) === false ? null : $name;
}

// Excel-friendly CSV download (stops spreadsheet formula tricks).
function csv_download(string $filename, array $header, array $rows): void {
    header("Content-Type: text/csv; charset=UTF-8");
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    echo "\xEF\xBB\xBF";
    $out = fopen("php://output", "w");
    fputcsv($out, $header, ",", '"', "\\");
    foreach ($rows as $r) {
        $safe = array_map(fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v, $r);
        fputcsv($out, $safe, ",", '"', "\\");
    }
    fclose($out);
    exit;
}

// Validated ?from= & ?to= dates (default: this month, up to $defaultTo or today).
function report_range(?string $defaultTo = null): array {
    $ok = fn($d) => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
    $from = $_GET["from"] ?? date("Y-m-01");
    $to   = $_GET["to"]   ?? ($defaultTo ?? date("Y-m-d"));
    if (!$ok($from)) { $from = date("Y-m-01"); }
    if (!$ok($to))   { $to   = $defaultTo ?? date("Y-m-d"); }
    if ($from > $to) { [$from, $to] = [$to, $from]; }
    return [$from, $to];
}

require_once __DIR__ . "/lang.php";

// ------------------------------------------------------------
// Audit logging helper (professional enhancement)
// ------------------------------------------------------------
/**
 * Record an audit event.
 *
 * @param PDO $pdo Database connection
 * @param int $userId ID of the user performing the action
 * @param string $action Short action name (e.g. 'login', 'logout', 'user_add', 'visitor_create')
 * @param string $details Optional free-form details (JSON or plain text)
 */
function audit_log(PDO $pdo, int $userId, string $action, string $details = ''): void {
    $stmt = $pdo->prepare("INSERT INTO audit_log (user_id, action, details) VALUES (?,?,?)");
    $stmt->execute([$userId, $action, $details]);
}

// ---------------------------------------------------------------------
// CSRF protection for forms (token is stored in the session)
// ---------------------------------------------------------------------
function csrf_token(): string {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION["csrf"])) {
        $_SESSION["csrf"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf"];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8") . '">';
}

function csrf_verify(): void {
    $sent = $_POST["csrf_token"] ?? "";

    if (!is_string($sent) || $sent === "" || !hash_equals(csrf_token(), $sent)) {
        http_response_code(403);
        exit("Your session expired or the form is not valid. Go back, refresh the page and try again.");
    }
}