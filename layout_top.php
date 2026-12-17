<?php
// Shared page top. Set these before including it:
//   $pageTitle, $activePage, $eyebrow, $heading, $sub (optional),
//   $topbarExtra (optional HTML), $extraHead (optional HTML)
?>
<!DOCTYPE html>
<html lang="<?= e($_SESSION["lang"] ?? "en") ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Avenford Engineering</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <?= $extraHead ?? "" ?>
</head>
<body>
<div class="app">

    <?php include "sidebar.php"; ?>

    <main class="main">

        <header class="topbar">
            <div>
                <p class="eyebrow"><?= e($eyebrow) ?></p>
                <h1><?= e($heading) ?></h1>
                <?php if (!empty($sub)): ?><p class="muted"><?= e($sub) ?></p><?php endif; ?>
            </div>

            <div class="no-print" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                <?= $topbarExtra ?? "" ?>
                <span class="admin-pill"><?= e(role_label($_SESSION["user_role"] ?? "")) ?></span>
            </div>
        </header>