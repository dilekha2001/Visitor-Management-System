<?php
require_once "auth.php";
require_once "db.php";
require_once "functions.php";
require_role(["admin", "security"]);

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
$stmt = $pdo->prepare("SELECT visitor_name, visitor_code, arrival_time FROM visitors WHERE id = ?");
$stmt->execute([$id ?: 0]);
$visitor = $stmt->fetch();
$code = strtoupper($visitor["visitor_code"] ?? "");
$hasPass = preg_match('/\A[A-Z0-9-]{1,20}\z/', $code) === 1;

if (!$hasPass) {
    http_response_code(404);
} else {
    // Code 39 symbols are nine alternating bar/space elements, three of them wide.
    // https://github.com/zxing/zxing/blob/master/core/src/main/java/com/google/zxing/oned/Code39Reader.java
    $patterns = array_combine(str_split("0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ-*"), [
        0x034, 0x121, 0x061, 0x160, 0x031, 0x130, 0x070, 0x025, 0x124, 0x064,
        0x109, 0x049, 0x148, 0x019, 0x118, 0x058, 0x00D, 0x10C, 0x04C, 0x01C,
        0x103, 0x043, 0x142, 0x013, 0x112, 0x052, 0x007, 0x106, 0x046, 0x016,
        0x181, 0x0C1, 0x1C0, 0x091, 0x190, 0x0D0, 0x085, 0x094,
    ]);
    $x = 10;
    $bars = [];
    foreach (str_split("*" . $code . "*") as $symbol) {
        $pattern = $patterns[$symbol];
        for ($element = 0; $element < 9; $element++) {
            $width = ($pattern & (1 << (8 - $element))) ? 3 : 1;
            if ($element % 2 === 0) {
                $bars[] = "M{$x} 0h{$width}v36h-" . $width . "z";
            }
            $x += $width;
        }
        $x++;
    }
    $barcodeWidth = $x + 9;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Visitor pass | Avenford Engineering</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main class="pass-page">
    <?php if (!$hasPass): ?>
        <h1>Visitor pass unavailable</h1>
        <p>This visit has no printable visitor code.</p>
        <a class="btn btn-light" href="visitors.php">Visitor records</a>
    <?php else: ?>
        <div class="pass-actions">
            <button type="button" class="btn" onclick="window.print()">Print pass</button>
            <a class="btn btn-light" href="visitors.php?code=<?= rawurlencode($code) ?>">Open visitor record</a>
        </div>
        <article class="visitor-pass">
            <p>Avenford Engineering</p>
            <h1>Visitor pass</h1>
            <p><strong><?= e($visitor["visitor_name"]) ?></strong></p>
            <p><?= e(date("j F Y, H:i", strtotime($visitor["arrival_time"]))) ?></p>
            <svg viewBox="0 0 <?= $barcodeWidth ?> 36" role="img" aria-label="Barcode for visitor code <?= e($code) ?>">
                <path fill="#000" d="<?= implode("", $bars) ?>"/>
            </svg>
            <p class="pass-code"><?= e($code) ?></p>
        </article>
    <?php endif; ?>
</main>
</body>
</html>
