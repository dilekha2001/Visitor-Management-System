<?php
require_once "auth.php";
require_once "db.php";
require_once "functions.php";
require_role(["admin", "security", "hradmin"]);

// Date range (defaults to the current month).
$from = $_GET["from"] ?? date("Y-m-01");
$to   = $_GET["to"]   ?? date("Y-m-d");

$validDate = fn($d) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) !== false;
if (!$validDate($from)) { $from = date("Y-m-01"); }
if (!$validDate($to))   { $to   = date("Y-m-d"); }
if ($from > $to) { [$from, $to] = [$to, $from]; }

$stmt = $pdo->prepare(
    "SELECT id, visitor_name, mobile_number, id_number, company, purpose,
            person_to_visit, department, arrival_time, departure_time
     FROM visitors
     WHERE DATE(arrival_time) BETWEEN ? AND ?
     ORDER BY arrival_time DESC"
);
$stmt->execute([$from, $to]);
$rows = $stmt->fetchAll();

function duration_text(?string $in, ?string $out): string {
    if (!$in || !$out) { return ""; }
    $mins = (int)round((strtotime($out) - strtotime($in)) / 60);
    if ($mins < 0) { return ""; }
    return intdiv($mins, 60) . "h " . ($mins % 60) . "m";
}

// Excel-compatible CSV download.
if (($_GET["export"] ?? "") === "csv") {
    header("Content-Type: text/csv; charset=UTF-8");
    header("Content-Disposition: attachment; filename=\"visitor_report_{$from}_to_{$to}.csv\"");
    echo "\xEF\xBB\xBF"; // UTF-8 BOM(byte order mark) so Excel reads it correctly
    $out = fopen("php://output", "w");
    fputcsv($out, ["ID", "Visitor", "Mobile", "NIC/Passport", "Company", "Purpose",
                   "Person visited", "Department", "Arrival", "Departure", "Duration"]);
    foreach ($rows as $r) {
        // Prefix risky leading characters so spreadsheets don't run them as formulas.
        $safe = fn($v) => preg_match('/^[=+\-@]/', (string)$v) ? "'" . $v : $v;
        fputcsv($out, [
            $r["id"], $safe($r["visitor_name"]), $safe($r["mobile_number"]), $safe($r["id_number"]),
            $safe($r["company"]), $safe($r["purpose"]), $safe($r["person_to_visit"]),
            $safe($r["department"]), $r["arrival_time"], $r["departure_time"],
            duration_text($r["arrival_time"], $r["departure_time"]),
        ]);
    }
    fclose($out);
    exit;
}

$total   = count($rows);
$inside  = count(array_filter($rows, fn($r) => $r["departure_time"] === null));
$done    = $total - $inside;
$perDept = [];
foreach ($rows as $r) {
    $d = $r["department"] ?: "—";
    $perDept[$d] = ($perDept[$d] ?? 0) + 1;
}
arsort($perDept);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Visitor Report | Avenford Engineering</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <style>
        .print-only { display: none; }
        @media print {
            .sidebar, .search-form, .no-print, .page-footer { display: none !important; }
            .app { display: block; }
            .main { margin: 0; padding: 0; }
            .print-only { display: block; }
            .panel, .stat-card { box-shadow: none; }
            table { font-size: 11px; }
        }
    </style>
</head>
<body>
<div class="app">

    <?php $activePage = "report"; include "sidebar.php"; ?>

    <main class="main">

        <header class="topbar">
            <div>
                <p class="eyebrow">Reports</p>
                <h1>Visitor Report</h1>
                <p class="muted">Summary of visitors for a chosen period.</p>
            </div>
            <div class="no-print" style="display:flex;gap:8px;flex-wrap:wrap;">
                <a class="btn" href="?from=<?= e($from) ?>&to=<?= e($to) ?>&export=csv">Download Excel (CSV)</a>
                <button class="btn btn-light" type="button" onclick="window.print()">Print / Save as PDF</button>
            </div>
        </header>

        <form method="GET" class="search-form">
            <label for="from" style="margin:0;align-self:center;">From</label>
            <input type="date" id="from" name="from" value="<?= e($from) ?>" max="<?= e(date("Y-m-d")) ?>">
            <label for="to" style="margin:0;align-self:center;">To</label>
            <input type="date" id="to" name="to" value="<?= e($to) ?>" max="<?= e(date("Y-m-d")) ?>">
            <button class="btn" type="submit">Apply</button>
            <a class="btn btn-light" href="report.php">This month</a>
        </form>

        <p class="print-only"><strong>Avenford Engineering – Visitor Report</strong><br>
            Period: <?= e($from) ?> to <?= e($to) ?> · Generated <?= e(date("Y-m-d H:i")) ?>
            by <?= e($_SESSION["user_name"] ?? "") ?></p>

        <section class="stats">
            <div class="stat-card">
                <span class="stat-label">Total Visitors</span>
                <strong><?= $total ?></strong>
                <small><?= e($from) ?> to <?= e($to) ?></small>
            </div>
            <div class="stat-card">
                <span class="stat-label">Checked Out</span>
                <strong><?= $done ?></strong>
                <small>Completed visits</small>
            </div>
            <div class="stat-card">
                <span class="stat-label">Still Inside</span>
                <strong><?= $inside ?></strong>
                <small>Not checked out</small>
            </div>
            <div class="stat-card">
                <span class="stat-label">Top Department</span>
                <strong style="font-size:1.1rem;"><?= e($perDept ? array_key_first($perDept) : "—") ?></strong>
                <small><?= $perDept ? (int)reset($perDept) . " visitors" : "No data" ?></small>
            </div>
        </section>

        <section class="panel">
            <div class="panel-heading">
                <div>
                    <h2>Visitors in this period</h2>
                    <p class="muted"><?= $total ?> record(s)</p>
                </div>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th><th>Visitor</th><th>NIC / Passport</th><th>Company</th>
                            <th>Purpose</th><th>Visited</th><th>Department</th>
                            <th>Arrival</th><th>Departure</th><th>Duration</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="10">No visitors in this period.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?= e($r["id"]) ?></td>
                            <td><strong><?= e($r["visitor_name"]) ?></strong><br><small><?= e($r["mobile_number"]) ?></small></td>
                            <td><?= e($r["id_number"]) ?></td>
                            <td><?= e($r["company"] ?: "—") ?></td>
                            <td><?= e($r["purpose"]) ?></td>
                            <td><?= e($r["person_to_visit"]) ?></td>
                            <td><?= e($r["department"]) ?></td>
                            <td><?= e($r["arrival_time"]) ?></td>
                            <td><?= e($r["departure_time"] ?: "Inside") ?></td>
                            <td><?= e(duration_text($r["arrival_time"], $r["departure_time"]) ?: "—") ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="page-footer">Avenford Engineering · Visitor Management System</footer>
    </main>
</div>
</body>
</html>