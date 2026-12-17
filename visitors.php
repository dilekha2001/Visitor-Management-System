<?php
require_once "auth.php";
require_once "db.php";
require_once "functions.php";
require_role(["admin", "security"]);

$search = trim((string)filter_input(INPUT_GET, "search"));
$codeLookup = strtoupper(trim((string)filter_input(INPUT_GET, "code")));

if ($codeLookup !== "") {
    $stmt = $pdo->prepare("SELECT * FROM visitors WHERE visitor_code = :code ORDER BY id DESC");
    $stmt->execute([":code" => $codeLookup]);
} else {
    $sql = "SELECT * FROM visitors
            WHERE visitor_name LIKE :s1
               OR mobile_number LIKE :s2
               OR id_number LIKE :s3
               OR company LIKE :s4
               OR purpose LIKE :s5
               OR department LIKE :s6
               OR visitor_code LIKE :s7
            ORDER BY id DESC";

    $stmt = $pdo->prepare($sql);
    $term = "%" . $search . "%";

    $stmt->execute([
        ":s1" => $term,
        ":s2" => $term,
        ":s3" => $term,
        ":s4" => $term,
        ":s5" => $term,
        ":s6" => $term,
        ":s7" => $term,
    ]);
}

$visitors = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Visitor Records | Avenford Engineering</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>
<div class="app">

    <?php $activePage = "visitors"; include "sidebar.php"; ?>

    <main class="main">

        <header class="topbar">
            <div>
                <p class="eyebrow">Administration / Records</p>

                <h1>Visitor Records</h1>

                <p class="muted">
                    Search and manage registered visitors.
                </p>
            </div>

            <a class="btn" href="register.php">
                ＋ Register visitor
            </a>
        </header>

        <?php if (isset($_GET["checkout"])): ?>
            <div class="success">
                Visitor checked out successfully.
            </div>
        <?php endif; ?>

        <section class="panel">

            <div class="panel-heading">
                <div>
                    <h2>All Visitor Records</h2>

                    <p class="muted">
                        Search visitor details and check their status.
                    </p>
                </div>
            </div>

            <form method="GET" class="search-form">
                <input
                    type="search"
                    name="search"
                    value="<?= e($search) ?>"
                    placeholder="Search name, mobile, NIC, company or department..."
                    aria-label="Search visitor records"
                >

                <button class="btn" type="submit">
                    Search
                </button>

                <a class="btn btn-light" href="visitors.php">
                    Clear
                </a>
            </form>

            <form method="GET" class="pass-lookup">
                <label for="visitor-code">Find by pass barcode</label>
                <div class="search-form">
                    <input type="text" id="visitor-code" name="code" value="<?= e($codeLookup) ?>"
                           maxlength="20" placeholder="Scan the barcode or type the visitor code"
                           autocomplete="off" autocapitalize="characters" spellcheck="false" required>
                    <button class="btn" type="submit">Find pass</button>
                </div>
                <p class="form-hint">Select the field before scanning. Press Enter if the scanner does not submit automatically.</p>
            </form>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Visitor</th>
                            <th>Mobile Number</th>
                            <th>NIC / Passport</th>
                            <th>Company</th>
                            <th>Purpose</th>
                            <th>Department</th>
                            <th>Arrival</th>
                            <th>Departure</th>
                            <th>Status / Action</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (!$visitors): ?>
                        <tr>
                            <td colspan="10">
                                No matching visitor records.
                            </td>
                        </tr>
                    <?php endif; ?>

                    <?php foreach ($visitors as $v): ?>
                        <tr>

                            <td>
                                <?= e($v["visitor_code"] ?: $v["id"]) ?>
                                <?php if (preg_match('/\A[A-Z0-9-]{1,20}\z/i', $v["visitor_code"] ?? "")): ?>
                                    <br><a class="text-link" href="visitor_pass.php?id=<?= (int)$v["id"] ?>">Print pass</a>
                                <?php endif; ?>
                            </td>

                            <td>
                                <strong>
                                    <?= e($v["visitor_name"]) ?>
                                </strong>
                                <br>
                                <small>
                                    <?= e($v["person_to_visit"]) ?>
                                </small>
                            </td>

                            <td>
                                <?= e($v["mobile_number"] ?? "") ?>
                            </td>

                            <td>
                                <?= e($v["id_number"] ?? "") ?>
                            </td>

                            <td>
                                <?= e($v["company"] ?: "—") ?>
                            </td>

                            <td>
                                <?= e($v["purpose"]) ?>
                            </td>

                            <td>
                                <?= e($v["department"]) ?>
                            </td>

                            <td>
                                <?= e($v["arrival_time"]) ?>
                            </td>

                            <td>
                                <?= e($v["departure_time"] ?: "—") ?>
                            </td>

                            <td>
                                <?php if ($v["departure_time"] === null): ?>

                                    <span class="status inside">
                                        Inside
                                    </span>

                                    <form method="POST" action="checkout.php">
                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= e($v["id"]) ?>"
                                        >

                                        <button
                                            class="btn btn-small"
                                            type="submit"
                                        >
                                            Check out
                                        </button>
                                    </form>

                                <?php else: ?>

                                    <span class="status completed">
                                        Completed
                                    </span>

                                <?php endif; ?>
                            </td>

                        </tr>
                    <?php endforeach; ?>

                    </tbody>
                </table>
            </div>

        </section>

        <footer class="page-footer">
            Avenford Engineering · Visitor Management System
        </footer>

    </main>
</div>
</body>
</html>