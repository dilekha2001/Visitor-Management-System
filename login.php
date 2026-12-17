<?php
session_start();
require_once "db.php";
require_once "functions.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $submittedUsername = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $pdo->prepare(
        "SELECT id, username, full_name, role, password_hash, is_active
         FROM users
         WHERE username = ?"
    );

    $stmt->execute([$submittedUsername]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user["password_hash"])) {

        if ((int)$user["is_active"] !== 1) {
            $error = "This account is disabled. Please contact the administrator.";
        } else {
            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_username"] = $user["username"];
            $_SESSION["user_name"] = $user["full_name"] ?: $user["username"];
            $_SESSION["user_role"] = $user["role"];

            audit_log($pdo, (int)$user["id"], "login", "User logged in");
        $home = ["host" => "my_visitors.php", "hradmin" => "users.php"];
        header("Location: " . ($home[$user["role"]] ?? "index.php"));
            exit;
        }

    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Sign in | Avenford Engineering</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body class="login-body">
<div class="login-layout">
    <div class="login-shell">

        <section class="login-hero">
            <div class="hero-digital" aria-hidden="true"></div>
            <div class="login-brand">
                <?php include __DIR__ . "/avenford-logo.svg"; ?>
            </div>

            <div class="hero-copy">
                <h2>Visitor management</h2>
                <p>Staff portal for the Avenford site.</p>
            </div>
        </section>

        <main class="login-card">

            <h1>Sign in</h1>

            <p class="muted">
                Enter your staff account details to continue.
            </p>

            <?php if ($error !== ""): ?>
                <div class="alert" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">

                <label for="username">Username</label>

                <input
                    id="username"
                    type="text"
                    name="username"
                    autocomplete="username"
                    value="<?= e($submittedUsername ?? "") ?>"
                    required
                >

                <label for="password">Password</label>

                <input
                    id="password"
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >

                <button class="btn full" type="submit">
                    Sign in
                </button>

            </form>

            <p class="footer-note">
                Authorized access only
            </p>

        </main>

    </div>
    <aside class="login-features" aria-labelledby="login-features-heading">
        <h2 id="login-features-heading">From arrival to checkout</h2>
        <ul>
            <li><strong>Register arrivals</strong><span>Capture visitor details at the gate.</span></li>
            <li><strong>Notify hosts</strong><span>Send an alert when their visitor checks in.</span></li>
            <li><strong>Track visits</strong><span>See who is on site and record departures.</span></li>
        </ul>
    </aside>
</div>
</body>
</html>