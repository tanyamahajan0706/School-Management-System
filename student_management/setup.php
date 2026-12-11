<?php
// Ek baar chalayein: http://localhost/student_management/setup.php  (phir ye file DELETE kar dein)
require_once __DIR__ . '/includes/init.php';
if ($pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn() > 0) die("Admin already exists. Delete setup.php.");
$pdo->prepare("INSERT INTO admins (name,email,password_hash) VALUES (?,?,?)")
    ->execute(['Admin', 'admin@example.com', password_hash('admin123', PASSWORD_DEFAULT)]);
echo "Admin created. Email: admin@example.com | Password: admin123 <br><a href='auth/login.php'>Login</a><br><b>Now delete setup.php</b>";
