<?php
require_once "auth.php";
require_once "db.php";
require_once "functions.php";
require_role(["host"]);

$userId = (int)$_SESSION["user_id"];

$stmt = $pdo->prepare(
    "SELECT * FROM visitors
     WHERE host_id = ?
     ORDER BY id DESC
     LIMIT 100"
);
$stmt->execute([$userId]);
$visitors = $stmt->fetchAll();

$waiting = 0;
$today = 0;

foreach ($visitors as $v) {
    if ($v["departure_time"] === null) {
        $waiting++;
    }
    if (substr((string)$v["arrival_time"], 0, 10) === date("Y-m-d")) {
        $today++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>My Visitors | Avenford Engineering</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>
<div class="app">

    <?php $activePage = "my_visitors"; include "sidebar.php"; ?>

    <main class="main">

        <header class="topbar">
            <div>
                <p class="eyebrow">Staff / My visitors</p>

                <h1>My Visitors</h1>

                <p class="muted">
                    People who have come to the gate to meet you.
                </p>
            </div>

            <span class="admin-pill"><?= e($_SESSION["user_name"] ?? "") ?></span>
        </header>

        <section class="stats three">

            <div class="stat-card">
                <span class="stat-label">Waiting for you</span>
                <strong><?= $waiting ?></strong>
                <small>Not checked out yet</small>
            </div>

            <div class="stat-card">
                <span class="stat-label">Visitors today</span>
                <strong><?= $today ?></strong>
                <small>Arrivals today</small>
            </div>

            <div class="stat-card">
                <span class="stat-label">Recent visits</span>
                <strong><?= count($visitors) ?></strong>
                <small>Your latest 100</small>
            </div>

        </section>

        <section class="panel">

            <div class="panel-heading">
                <div>
                    <h2>Visitors to meet you</h2>

                    <p class="muted">
                        Newest first. Visitors who are still inside are marked.
                    </p>
                </div>
            </div>

            <?php if (!$visitors): ?>
                <p class="empty">
                    No visitors have been registered to meet you yet.
                    You will get a notification as soon as one arrives.
                </p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Visitor</th>
                                <th>Company</th>
                                <th>Purpose</th>
                                <th>Arrival</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($visitors as $v): ?>
                            <tr>
                                <td><strong><?= e($v["visitor_name"]) ?></strong></td>
                                <td><?= e($v["company"] ?: "—") ?></td>
                                <td><?= e($v["purpose"]) ?></td>
                                <td><?= e($v["arrival_time"]) ?></td>
                                <td>
                                    <?php if ($v["departure_time"] === null): ?>
                                        <span class="status inside">Waiting</span>
                                    <?php else: ?>
                                        <span class="status completed">Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </section>

        <footer class="page-footer">
            Avenford Engineering · Visitor Management System
        </footer>

    </main>
</div>
</body>
</html>