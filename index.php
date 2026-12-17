<?php
require_once "auth.php";
require_once "db.php";
require_once "functions.php";
require_role(["admin", "security"]);

$total     = (int)$pdo->query("SELECT COUNT(*) FROM visitors")->fetchColumn();
$today     = (int)$pdo->query("SELECT COUNT(*) FROM visitors WHERE arrival_time >= CURDATE() AND arrival_time < CURDATE() + INTERVAL 1 DAY")->fetchColumn();
$inside    = (int)$pdo->query("SELECT COUNT(*) FROM visitors WHERE departure_time IS NULL")->fetchColumn();
$todayCheckouts = $pdo->query(
    "SELECT COUNT(*) AS departures,
            ROUND(AVG(CASE WHEN departure_time >= arrival_time
                           THEN TIMESTAMPDIFF(SECOND, arrival_time, departure_time) END) / 60) AS average_minutes
     FROM visitors
     WHERE departure_time >= CURDATE() AND departure_time < CURDATE() + INTERVAL 1 DAY"
)->fetch();
$averageMinutes = $todayCheckouts["average_minutes"];
$averageDuration = $averageMinutes === null ? "No data" : $averageMinutes . " min";

$departments = $pdo->query(
    "SELECT COALESCE(NULLIF(TRIM(department), ''), 'Unassigned') AS name, COUNT(*) AS visits
     FROM visitors
     WHERE arrival_time >= CURDATE() - INTERVAL 6 DAY
       AND arrival_time < CURDATE() + INTERVAL 1 DAY
     GROUP BY name
     ORDER BY visits DESC, name ASC
     LIMIT 5"
)->fetchAll();
$departmentMax = (int)($departments[0]["visits"] ?? 1);

$recent = $pdo->query("SELECT * FROM visitors ORDER BY id DESC LIMIT 8")->fetchAll();

// Visitors who arrived on an earlier day and were never checked out
$forgotten = (int)$pdo->query(
    "SELECT COUNT(*) FROM visitors
     WHERE departure_time IS NULL AND arrival_time < CURDATE()"
)->fetchColumn();

// Arrivals for the last 7 days
$todayDate = $pdo->query("SELECT CURDATE()")->fetchColumn();
$week = [];
for ($i = 6; $i >= 0; $i--) {
    $week[date("Y-m-d", strtotime("$todayDate -$i day"))] = 0;
}
$rows = $pdo->query(
    "SELECT DATE(arrival_time) AS d, COUNT(*) AS n
     FROM visitors
     WHERE arrival_time >= CURDATE() - INTERVAL 6 DAY
     GROUP BY DATE(arrival_time)"
)->fetchAll();
foreach ($rows as $r) {
    if (isset($week[$r["d"]])) { $week[$r["d"]] = (int)$r["n"]; }
}
$weekMax = max(1, max($week));

$departures = (int)$todayCheckouts["departures"];
$metrics = [
    "arrivals" => [
        "title" => "Today's Visitors",
        "value" => $today,
        "summary" => "Arrivals today",
        "details" => "This includes everyone who signed in today, whether they are still on site or have already left.",
        "link" => "report.php?from=" . $todayDate . "&to=" . $todayDate,
        "link_label" => "Open today's report",
    ],
    "inside" => [
        "title" => "Currently Inside",
        "value" => $inside,
        "summary" => "Not checked out",
        "details" => "This includes " . ($inside - $forgotten) . " from today and " . $forgotten . " from earlier days with no checkout recorded.",
        "link" => "visitors.php",
        "link_label" => "Open visitor records",
    ],
    "checkouts" => [
        "title" => "Today's Checkouts",
        "value" => $departures,
        "summary" => $total . " all-time registrations",
        "details" => "This counts every departure recorded today, including visitors who arrived on an earlier day.",
        "link" => "visitors.php",
        "link_label" => "Open visitor records",
    ],
    "duration" => [
        "title" => "Average visit",
        "value" => $averageDuration,
        "summary" => "For visits checked out today",
        "details" => $averageMinutes === null
            ? "No completed visit with a valid duration has been recorded today."
            : "This is the average time from arrival to departure for visits checked out today, rounded to the nearest minute.",
        "link" => "visitors.php",
        "link_label" => "Open visitor records",
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Dashboard | Avenford Engineering</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">

        <style>
        .topbar-actions { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }

        .dash-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(280px, 1fr);
            gap: 28px;
            align-items: start;
        }
        .dash-side { display: grid; gap: 28px; }
        @media (max-width: 1100px) { .dash-grid { grid-template-columns: 1fr; } }


        .week { display: flex; align-items: flex-end; gap: 10px; height: 160px; padding-top: 8px; }
        .week-col { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; gap: 4px; }
        .week-bar { width: 100%; max-width: 36px; min-height: 3px; background: var(--chart); border-radius: 6px 6px 0 0; }
        .week-col:last-child .week-bar { background: var(--chart-current); }
        .week-n { font-weight: 600; color: var(--ink); font-size: 13px; }
        .week-col small { color: var(--muted); }
        .department-list { display: grid; gap: 14px; margin: 0; padding: 0; list-style: none; }
        .department-label { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 5px; }
        .department-label span { overflow-wrap: anywhere; }
        .department-track { height: 7px; overflow: hidden; border-radius: 8px; background: var(--accent-tint); }
        .department-track span { display: block; height: 100%; border-radius: inherit; background: var(--chart); }

        .metric-card { text-align: left; cursor: pointer; padding-right: 36px; }
        .metric-card:hover { border-color: var(--chart); }
        .metric-arrow { position: absolute; right: 14px; top: 17px; color: var(--highlight); }
        .metric-dialog {
            width: min(460px, calc(100% - 32px));
            max-height: calc(100% - 32px);
            padding: 24px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: var(--surface);
            color: var(--text);
            box-shadow: var(--shadow);
        }
        .metric-dialog::backdrop { background: rgba(0, 0, 0, 0.58); }
        .metric-dialog-heading { display: flex; justify-content: space-between; align-items: center; gap: 16px; }
        .metric-dialog-heading h2 { margin: 0; }
        .metric-dialog-value { margin: 16px 0 4px; color: var(--ink); font-size: 34px; font-weight: 700; }
        .metric-dialog > .btn { margin-top: 20px; }
        .topbar + .alert { margin: 0 0 24px; }
    </style>
</head>

<body>
<div class="app">

    <?php $activePage = "dashboard"; include "sidebar.php"; ?>

    <main class="main">

        <header class="topbar">
            <div>
                <h1>Visitor dashboard</h1>
                <p class="muted"><?= e(date("l, j F Y", strtotime($todayDate))) ?></p>
            </div>

            <div class="topbar-actions">
                <span class="admin-pill"><?= e(role_label($_SESSION["user_role"] ?? "")) ?></span>
                <a class="btn" href="register.php">+ Register visitor</a>
            </div>
        </header>

        <?php if ($forgotten > 0): ?>
            <div class="alert">
                <?= $forgotten ?> visitor(s) from earlier days were never checked out.
                <a class="text-link" href="visitors.php">Review them</a>
            </div>
        <?php endif; ?>

        <section class="stats" aria-label="Visitor metrics">
            <?php foreach ($metrics as $id => $metric): ?>
                <button type="button" class="stat-card metric-card"
                        aria-haspopup="dialog" aria-controls="metric-<?= e($id) ?>">
                    <span class="stat-label"><?= e($metric["title"]) ?></span>
                    <strong><?= e($metric["value"]) ?></strong>
                    <small><?= e($metric["summary"]) ?></small>
                    <span class="metric-arrow" aria-hidden="true">↗</span>
                </button>
            <?php endforeach; ?>
        </section>

        <?php foreach ($metrics as $id => $metric): ?>
            <dialog class="metric-dialog" id="metric-<?= e($id) ?>" aria-labelledby="metric-title-<?= e($id) ?>">
                <div class="metric-dialog-heading">
                    <h2 id="metric-title-<?= e($id) ?>"><?= e($metric["title"]) ?></h2>
                    <form method="dialog">
                        <button type="submit" class="btn btn-light" autofocus>Close</button>
                    </form>
                </div>
                <p class="metric-dialog-value"><?= e($metric["value"]) ?></p>
                <p class="muted"><?= e($metric["details"]) ?></p>
                <a class="btn" href="<?= e($metric["link"]) ?>"><?= e($metric["link_label"]) ?></a>
            </dialog>
        <?php endforeach; ?>

        <section class="dash-grid">

            <!-- Left: recent visitors -->
            <div class="panel">

                <div class="panel-heading">
                    <div>
                        <h2>Recent Visitors</h2>
                        <p class="muted">The latest registrations.</p>
                    </div>
                    <a class="text-link" href="visitors.php">View all</a>
                </div>

                <div class="visitor-list">

                    <?php if (!$recent): ?>
                        <p class="muted">No visitors registered yet.</p>
                    <?php endif; ?>

                    <?php foreach ($recent as $visitor): ?>
                        <div class="visitor-item">

                            <div class="avatar">
                                <?= e(strtoupper(substr($visitor["visitor_name"], 0, 1))) ?>
                            </div>

                            <div class="visitor-info">
                                <strong><?= e($visitor["visitor_name"]) ?></strong>
                                <small><?= e($visitor["company"] ?: "Individual visitor") ?></small>
                                <small><?= e($visitor["department"]) ?> · <?= e($visitor["arrival_time"]) ?></small>
                            </div>

                            <?php if ($visitor["departure_time"] === null): ?>
                                <span class="status inside">Inside</span>
                            <?php else: ?>
                                <span class="status completed">Completed</span>
                            <?php endif; ?>

                        </div>
                    <?php endforeach; ?>

                </div>
            </div>

            <!-- Right: live and trend panels -->
            <div class="dash-side">

                <div class="panel">
                    <div class="panel-heading">
                        <div>
                            <h2>Last 7 days</h2>
                            <p class="muted">Visitors registered per day.</p>
                        </div>
                    </div>

                    <div class="week">
                        <?php foreach ($week as $day => $n): ?>
                            <div class="week-col">
                                <span class="week-n"><?= $n ?></span>
                                <div class="week-bar" aria-hidden="true" <?= $n === 0 ? "hidden" : "" ?> style="height:<?= (int)round($n / $weekMax * 100) ?>px"></div>
                                <small><?= e(date("D", strtotime($day))) ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-heading">
                        <div>
                            <h2>Visits by department</h2>
                            <p class="muted">Top five departments by arrivals in the last seven days.</p>
                        </div>
                    </div>
                    <?php if (!$departments): ?>
                        <p class="muted">No arrivals in the last seven days.</p>
                    <?php else: ?>
                        <ul class="department-list">
                            <?php foreach ($departments as $department): ?>
                                <li>
                                    <div class="department-label">
                                        <span><?= e($department["name"]) ?></span>
                                        <strong><?= (int)$department["visits"] ?></strong>
                                    </div>
                                    <div class="department-track" aria-hidden="true">
                                        <span style="width:<?= (int)round($department["visits"] / $departmentMax * 100) ?>%"></span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>

            </div>

        </section>

        <footer class="page-footer">
            Avenford Engineering · Visitor Management System
        </footer>

    </main>
</div>
<script>
    document.querySelectorAll('.metric-card').forEach(function (card) {
        card.addEventListener('click', function () {
            document.getElementById(card.getAttribute('aria-controls')).showModal();
        });
    });
</script>
</body>
</html>