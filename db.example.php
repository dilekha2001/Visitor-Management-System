
<?php
$host     = "localhost";
$dbname   = "guestway_demo";
$username = "guestway_app";
$password = "REPLACE_WITH_LOCAL_DB_PASSWORD";

try {
    $pdo = new PDO(
        "mysql:host=$host;port=3306;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

    date_default_timezone_set("Asia/Colombo");
    $pdo->exec("SET time_zone = '+05:30'");

} catch (PDOException $e) {
    error_log($e->getMessage());
    exit("Database connection failed. Please contact the system administrator.");
}
?>