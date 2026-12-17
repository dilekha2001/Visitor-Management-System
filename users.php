<?php
require_once "auth.php";
require_once "db.php";
require_once "functions.php";
require_role(["admin", "hradmin"]);

$departments = [
    "IT", "HR", "Finance", "Stores", "Marketing",
     "Technical",
    "Quality Assurance", "Corporate", "Transport", "Supplies",
    "Plant1", "Plant2", "Electrical"
];

$roles = [
    "admin"    => "Administrator",
    "hradmin"  => "HR Administrator",
    "security" => "Security officer",
    "host"     => "Staff host",
];

$isHr = ($_SESSION["user_role"] ?? "") === "hradmin";
if ($isHr) { $roles = ["host" => "Staff host"]; }

$error = "";
$old = [
    "full_name" => "", "username" => "", "role" => "",
    "job_title" => "", "department" => "", "email" => "",
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";

    if ($action === "toggle") {
        $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

        // Nobody can disable their own account. HR can only change staff hosts.
        if ($id && $id !== (int)$_SESSION["user_id"]) {
            $sql = "UPDATE users SET is_active = 1 - is_active WHERE id = ?"
                 . ($isHr ? " AND role = 'host'" : "");
            $pdo->prepare($sql)->execute([$id]);
            audit_log($pdo, (int)$_SESSION["user_id"], "user_toggle", "Toggled active status of user ID $id");
        }

        header("Location: users.php?updated=1");
        exit;
    }

    if ($action === "add") {
        foreach ($old as $key => $unused) {
            $old[$key] = trim($_POST[$key] ?? "");
        }
        $password = $_POST["password"] ?? "";

        if ($old["full_name"] === "" || strlen($old["full_name"]) > 100) {
            $error = "Enter the person's full name (up to 100 characters).";
        } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $old["username"])) {
            $error = "Username must be 3-50 characters: letters, numbers, dot, dash or underscore.";
        } elseif (!isset($roles[$old["role"]])) {
            $error = "Choose a role.";
        } elseif (strlen($old["job_title"]) > 100) {
            $error = "Job title is too long.";
        } elseif ($old["role"] === "host" && !in_array($old["department"], $departments, true)) {
            $error = "Staff hosts need a department so visitors can find them.";
        } elseif ($old["department"] !== "" && !in_array($old["department"], $departments, true)) {
            $error = "Choose a department from the list.";
        } elseif ($old["email"] !== "" && (!filter_var($old["email"], FILTER_VALIDATE_EMAIL) || strlen($old["email"]) > 150)) {
            $error = "Enter a valid email address or leave it empty.";
        } elseif (strlen($password) < 8) {
            $error = "Password must be at least 8 characters.";
        } else {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO users
                     (full_name, username, password_hash, role, job_title, department, email)
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $old["full_name"],
                    $old["username"],
                    password_hash($password, PASSWORD_DEFAULT),
                    $old["role"],
                    $old["job_title"] ?: null,
                    $old["department"] ?: null,
                    $old["email"] ?: null,
                ]);

                audit_log($pdo, (int)$_SESSION["user_id"], "user_add", "Added user {$old["username"]}");
        header("Location: users.php?added=1");
                exit;

            } catch (PDOException $ex) {
                if ($ex->getCode() === "23000") {
                    $error = "That username is already taken.";
                } else {
                    error_log($ex->getMessage());
                    $error = "Could not save the user. Check the database columns.";
                }
            }
        }
    }
}

$users = $pdo->query(
    "SELECT id, full_name, username, role, job_title, department, email, is_active
     FROM users
     ORDER BY is_active DESC, role, full_name"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Users | Avenford Engineering</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>
<div class="app">

    <?php $activePage = "users"; include "sidebar.php"; ?>

    <main class="main">

        <header class="topbar">
            <div>
                <p class="eyebrow">Administration / Users</p>

                <h1>Users</h1>

                <p class="muted">
                    Control who can sign in and who receives visitor alerts.
                </p>
            </div>

            <span class="admin-pill"><?= e(role_label($_SESSION["user_role"] ?? "")) ?></span>
        </header>

        <?php if (isset($_GET["added"])): ?>
            <div class="success">User added successfully.</div>
        <?php endif; ?>

        <?php if (isset($_GET["updated"])): ?>
            <div class="success">User status updated.</div>
        <?php endif; ?>

        <section class="content-grid users-grid">

            <div class="panel">

                <div class="panel-heading">
                    <div>
                        <h2>Add a user</h2>

                        <p class="muted">
                            Staff hosts appear in the visitor form and get the alerts.
                        </p>
                    </div>

                    <span class="panel-icon">＋</span>
                </div>

                <?php if ($error !== ""): ?>
                    <div class="alert" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="users.php">
                    <input type="hidden" name="action" value="add">

                    <label for="full_name">Full name *</label>
                    <input type="text" id="full_name" name="full_name"
                           maxlength="100" required
                           value="<?= e($old["full_name"]) ?>">

                    <label for="role">Role *</label>
                    <select id="role" name="role" required>
                        <option value="">Select role</option>
                        <?php foreach ($roles as $key => $label): ?>
                            <option value="<?= e($key) ?>"
                                <?= $old["role"] === $key ? "selected" : "" ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-hint">
                        Security officers register visitors. Staff hosts are the people visitors come to see.
                    </p>

                    <label for="job_title">Job title</label>
                    <input type="text" id="job_title" name="job_title"
                           maxlength="100" placeholder="e.g. IT Manager"
                           value="<?= e($old["job_title"]) ?>">

                    <label for="department">Department</label>
                    <select id="department" name="department">
                        <option value="">Select department</option>
                        <?php foreach ($departments as $d): ?>
                            <option value="<?= e($d) ?>"
                                <?= $old["department"] === $d ? "selected" : "" ?>>
                                <?= e($d) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label for="email">Email</label>
                    <input type="email" id="email" name="email"
                           maxlength="150" placeholder="Optional"
                           value="<?= e($old["email"]) ?>">

                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username"
                           maxlength="50" autocomplete="off" required
                           value="<?= e($old["username"]) ?>">

                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password"
                           minlength="8" autocomplete="new-password" required>
                    <p class="form-hint">At least 8 characters.</p>

                    <button class="btn full" type="submit">Add user</button>
                </form>

            </div>

            <div class="panel">

                <div class="panel-heading">
                    <div>
                        <h2>All users</h2>

                        <p class="muted">
                            Disabled users cannot sign in.
                        </p>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Department</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <strong><?= e($u["full_name"] ?: $u["username"]) ?></strong>
                                    <br>
                                    <small>
                                        <?= e($u["job_title"] ?: "@" . $u["username"]) ?>
                                    </small>
                                </td>

                                <td><?= e(role_label($u["role"])) ?></td>

                                <td><?= e($u["department"] ?: "—") ?></td>

                                <td>
                                    <?php if ($u["is_active"]): ?>
                                        <span class="status completed">Active</span>
                                    <?php else: ?>
                                        <span class="status off">Disabled</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ((int)$u["id"] === (int)$_SESSION["user_id"]): ?>
                                        <small>You</small>
                                    <?php else: ?>
                                        <form method="POST" action="users.php">
                                            <input type="hidden" name="action" value="toggle">
                                            <input type="hidden" name="id" value="<?= e($u["id"]) ?>">

                                            <button class="btn btn-small <?= $u["is_active"] ? "btn-muted" : "" ?>"
                                                    type="submit">
                                                <?= $u["is_active"] ? "Disable" : "Enable" ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

            </div>

        </section>

        <footer class="page-footer">
            Avenford Engineering · Visitor Management System
        </footer>

    </main>
</div>
</body>
</html>