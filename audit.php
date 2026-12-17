<?php
require_once "auth.php";
require_once "db.php";
require_once "functions.php";
require_role(["admin"]);

// Use the database clock so "today" always matches the stored log times.
$dbToday  = $pdo->query("SELECT CURDATE()")->fetchColumn();
$weekAgo  = date("Y-m-d", strtotime("$dbToday -6 days"));
$monthStart = date("Y-m-01", strtotime($dbToday));

$ok = function ($d) {
    if (!is_string($d) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $m)) { return false; }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
};

$from = $_GET["from"] ?? $weekAgo;
$to   = $_GET["to"]   ?? $dbToday;
if (!$ok($from)) { $from = $weekAgo; }
if (!$ok($to))   { $to   = $dbToday; }
if ($from > $to) { [$from, $to] = [$to, $from]; }
$action = trim($_GET["action"] ?? "");

$actions = $pdo->query("SELECT DISTINCT action FROM audit_log ORDER BY action")
               ->fetchAll(PDO::FETCH_COLUMN);

$sql = "SELECT a.created_at, a.action, a.details, u.full_name, u.username
        FROM audit_log a
        LEFT JOIN users u ON u.id = a.user_id
        WHERE a.created_at >= ? AND a.created_at < DATE_ADD(?, INTERVAL 1 DAY)";
$params = [$from, $to];
if ($action !== "") {
    $sql .= " AND a.action = ?";
    $params[] = $action;
}
$sql .= " ORDER BY a.id DESC LIMIT 500";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle  = "Audit log";
$activePage = "audit";
$eyebrow    = "Administration / Security";
$heading    = "Audit log";
$sub        = count($rows) . " event(s) from $from to $to"
            . ($action !== "" ? " (action: $action)" : "") . ". Newest first, up to 500 shown.";
$extraHead  = '<style>
.search-form { flex-wrap: wrap; }
.search-form input[type=date] { flex: 0 0 auto; min-width: 170px; }
.search-form select { min-height: 44px; }
</style>';
include "layout_top.php";
?>

        <form method="GET" class="search-form">
            <label for="from" style="margin:0;align-self:center;">From</label>
            <input type="date" id="from" name="from" value="<?= e($from) ?>">
            <label for="to" style="margin:0;align-self:center;">To</label>
            <input type="date" id="to" name="to" value="<?= e($to) ?>">
            <select name="action" aria-label="Action">
                <option value="">All actions</option>
                <?php foreach ($actions as $a): ?>
                    <option value="<?= e($a) ?>" <?= $a === $action ? "selected" : "" ?>><?= e($a) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn" type="submit">Apply</button>
            <a class="btn btn-light" href="audit.php?from=<?= e($dbToday) ?>&to=<?= e($dbToday) ?>">Today</a>
            <a class="btn btn-light" href="audit.php">Last 7 days</a>
            <a class="btn btn-light" href="audit.php?from=<?= e($monthStart) ?>&to=<?= e($dbToday) ?>">This month</a>
        </form>

        <section class="panel">
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>Time</th><th>User</th><th>Action</th><th>Details</th></tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="4">No events from <?= e($from) ?> to <?= e($to) ?>.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= e($r["created_at"]) ?></td>
                            <td><strong><?= e($r["full_name"] ?? "Deleted user") ?></strong><br><small><?= e($r["username"] ?? "") ?></small></td>
                            <td><?= e($r["action"]) ?></td>
                            <td><?= e($r["details"] ?? "") ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

<?php include "layout_bottom.php"; ?>