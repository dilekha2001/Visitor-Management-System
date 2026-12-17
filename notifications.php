<?php
require_once "auth.php";
require_once "db.php";
require_once "functions.php";
require_role(["host"]);

$userId = (int)$_SESSION["user_id"];

$stmt = $pdo->prepare(
    "SELECT id, message, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY id DESC
     LIMIT 50"
);
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

// Opening this page marks everything as read.
$pdo->prepare(
    "UPDATE notifications SET is_read = 1
     WHERE user_id = ? AND is_read = 0"
)->execute([$userId]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Notifications | Avenford Engineering</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>
<div class="app">

    <?php $activePage = "notifications"; include "sidebar.php"; ?>

    <main class="main">

        <header class="topbar">
            <div>
                <p class="eyebrow">Staff / Notifications</p>

                <h1>Notifications</h1>

                <p class="muted">
                    Alerts when a visitor arrives to meet you.
                </p>
            </div>
        </header>

        <section class="panel">

            <?php if (!$notifications): ?>
                <p class="empty">
                    Nothing yet. When the gate registers a visitor
                    for you, the alert appears here.
                </p>
            <?php endif; ?>

            <div class="notification-list">
                <?php foreach ($notifications as $n): ?>
                    <div class="notification-item <?= $n["is_read"] ? "" : "unread" ?>">

                        <span class="notification-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        </span>

                        <div class="notification-text">
                            <p><?= e($n["message"]) ?></p>
                            <small><?= e($n["created_at"]) ?></small>
                        </div>

                        <?php if (!$n["is_read"]): ?>
                            <span class="status inside">New</span>
                        <?php endif; ?>

                    </div>
                <?php endforeach; ?>
            </div>

        </section>

        <footer class="page-footer">
            Avenford Engineering · Visitor Management System
        </footer>

    </main>
</div>
</body>
</html>