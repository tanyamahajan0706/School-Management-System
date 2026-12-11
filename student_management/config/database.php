<?php
// Agar project folder ka naam alag hai to BASE_URL change karein
define('BASE_URL', '/student_management');
$host = "localhost"; $dbname = "student_management"; $user = "root"; $password = ""; // XAMPP default
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    die("Database connection failed. Check config/database.php and make sure MySQL is running.");
}
