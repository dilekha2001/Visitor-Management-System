<?php
// Shared sidebar. Set $activePage before including it.
// Needs auth.php, db.php and functions.php to be loaded first.
$activePage = $activePage ?? "";
$role = $_SESSION["user_role"] ?? "";
$displayName = $_SESSION["user_name"] ?? ($_SESSION["user_username"] ?? "User");
$unread = $role === "host" ? unread_count($pdo, (int)$_SESSION["user_id"]) : 0;

function nav_class(string $page, string $active): string {
    return $page === $active ? "nav-link active" : "nav-link";
}

$icons = [
    "dashboard"     => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
    "register"      => '<path d="M15 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><path d="M20 8v6M23 11h-6"/>',
    "pre"           => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    "checkout"      => '<path d="M20 6L9 17l-5-5"/>',
    "list"          => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
    "report"        => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
    "users"         => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    "notifications" => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
];

// [page key, file, text key, icon]
$links = [];
if ($role === "admin" || $role === "security") {
    $links[] = ["dashboard",     "index.php",         "dashboard",        "dashboard"];
    $links[] = ["register",      "register.php",      "register_visitor", "register"];
    $links[] = ["visitors",      "visitors.php",      "visitor_records",  "list"];
    $links[] = ["report",        "report.php",        "reports",          "report"];
}
if ($role === "admin") {
    $links[] = ["users",         "users.php",         "users",            "users"];
    $links[] = ["audit",         "audit.php",         "audit_log",        "list"];
}
if ($role === "hradmin") {
    $links[] = ["users",         "users.php",         "users",            "users"];
    $links[] = ["report",        "report.php",        "reports",          "report"];
}
if ($role === "host") {
    $links[] = ["my_visitors",   "my_visitors.php",   "my_visitors",      "list"];
    $links[] = ["notifications", "notifications.php", "notifications",    "notifications"];
}
?>
<aside class="sidebar">

    <div class="brand">
        <div class="brand-logo"><?php include __DIR__ . "/avenford-logo.svg"; ?></div>
        <span class="brand-sub">Visitor Management</span>
    </div>

    <p class="nav-label"><?= e(t("workspace")) ?></p>

    <nav class="sidebar-nav" aria-label="Workspace">
        <?php foreach ($links as [$page, $file, $textKey, $icon]): ?>
            <a class="<?= nav_class($page, $activePage) ?>" href="<?= e($file) ?>">
                <svg viewBox="0 0 24 24" aria-hidden="true"><?= $icons[$icon] ?></svg>
                <?= e(t($textKey)) ?>
                <?php if ($page === "notifications"): ?>
                    <span class="nav-badge" id="nav-badge" <?= $unread > 0 ? "" : "hidden" ?>><?= $unread ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="sidebar-bottom">
        <div class="user-chip">
            <span class="user-avatar">
                <?= e(strtoupper(substr($displayName, 0, 1))) ?>
            </span>
            <div>
                <small><?= e(role_label($role)) ?></small>
                <strong><?= e($displayName) ?></strong>
            </div>
        </div>

        <a class="nav-link" href="logout.php">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg>
            <?= e(t("log_out")) ?>
        </a>
    </div>

</aside>

<?php if ($role === "host"): ?>
    <div class="toast-area" id="toast-area" aria-live="polite"></div>

    <script>
    // Checks for new visitors every 10 seconds and shows an alert.
    (function () {
        var badge = document.getElementById("nav-badge");
        var area = document.getElementById("toast-area");
        var last = <?= (int)$unread ?>;

        function showToast(message) {
            var toast = document.createElement("div");
            toast.className = "toast";
            toast.textContent = message;
            area.appendChild(toast);
            setTimeout(function () { toast.remove(); }, 10000);
        }

        function poll() {
            fetch("api_notifications.php", { credentials: "same-origin" })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.unread > last && data.latest) {
                        showToast(data.latest);
                    }
                    last = data.unread;
                    badge.textContent = data.unread;
                    badge.hidden = data.unread === 0;
                })
                .catch(function () {});
        }

        setInterval(poll, 10000);
    })();
    </script>
<?php endif; ?>