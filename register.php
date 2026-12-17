<?php
require_once "auth.php";
require_once "db.php";
require_once "functions.php";
require_role(["admin", "security"]);

$hosts = $pdo->query(
    "SELECT id, full_name, job_title, department
     FROM users
     WHERE role = 'host' AND is_active = 1
     ORDER BY department, full_name"
)->fetchAll();

// Checking in someone who was pre-registered? Pre-fill the form.
$pre = null;
$preId = filter_input(INPUT_GET, "pre", FILTER_VALIDATE_INT);
if ($preId) {
    $stmt = $pdo->prepare("SELECT * FROM pre_registrations WHERE id = ? AND status = 'pending'");
    $stmt->execute([$preId]);
    $pre = $stmt->fetch() ?: null;
}
$val = fn(string $k) => e($pre[$k] ?? "");

$pageTitle   = "Register visitor";
$activePage  = "register";
$eyebrow     = "Gate / Registration";
$heading     = t("register_visitor");
$sub         = "Enter the visitor's details below.";
include "layout_top.php";

$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);
?>

<?php if ($flash): ?>
    <div class="<?= $flash[0] === "success" ? "success" : "alert" ?>"><?= e($flash[1]) ?>
        <?php if (!empty($flash["visitor_id"])): ?>
            <a class="text-link" href="visitor_pass.php?id=<?= (int)$flash["visitor_id"] ?>">Issue visitor pass</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

        <?php if (isset($_GET["success"])): ?>
            <div class="success">Visitor registered successfully.</div>
        <?php endif; ?>

        <?php if ($pre): ?>
            <div class="alert">
                Checking in a pre-registered visitor<?= $pre["group_name"] ? " (group: " . e($pre["group_name"]) . ")" : "" ?>.
                Please add their NIC / passport number.
            </div>
        <?php endif; ?>

        <section class="content-grid single">
            <div class="panel" id="register">

                <form action="save_visitor.php" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="pre_id" value="<?= e($pre["id"] ?? "") ?>">


                    <label for="visitor_name"><?= e(t("full_name")) ?> *</label>
                    <input type="text" id="visitor_name" name="visitor_name" maxlength="100"
                           autocomplete="name" value="<?= $val("visitor_name") ?>" required>

                    <label for="mobile_number"><?= e(t("mobile")) ?> *</label>
                    <input type="tel" id="mobile_number" name="mobile_number" maxlength="20"
                           autocomplete="tel" placeholder="e.g. 0771234567"
                           value="<?= $val("mobile_number") ?>" required>

                    <label for="id_number"><?= e(t("nic")) ?> *</label>
                    <input type="text" id="id_number" name="id_number" maxlength="30"
                           autocomplete="off" required>

                    <label for="company"><?= e(t("company")) ?></label>
                    <input type="text" id="company" name="company" maxlength="150"
                           value="<?= $val("company") ?>">

                    <label for="purpose"><?= e(t("purpose")) ?> *</label>
                    <input type="text" id="purpose" name="purpose" maxlength="255"
                           value="<?= $val("purpose") ?>" required>

                    <label for="host_id"><?= e(t("person_to_visit")) ?> *</label>
                    <?php if ($hosts): ?>
                        <select id="host_id" name="host_id" required>
                            <option value=""><?= e(t("select_host")) ?></option>
                            <?php foreach ($hosts as $h): ?>
                                <option value="<?= e($h["id"]) ?>"
                                    <?= (int)($pre["host_id"] ?? 0) === (int)$h["id"] ? "selected" : "" ?>>
                                    <?= e(($h["job_title"] ? $h["job_title"] . " – " : "")
                                        . $h["full_name"] . " (" . $h["department"] . ")") ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-hint">The person you choose is notified straight away.</p>
                    <?php else: ?>
                        <div class="alert">No staff hosts have been added yet. An administrator can add them under Users.</div>
                    <?php endif; ?>

                    <button class="btn full" type="submit" <?= $hosts ? "" : "disabled" ?>>
                        <?= e(t("register_btn")) ?>
                    </button>
                </form>

            </div>
        </section>

<?php include "layout_bottom.php"; ?>