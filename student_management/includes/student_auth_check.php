<?php
require_once __DIR__ . '/init.php';
if (is_admin() && !is_student()) {
    redirect('/admin/dashboard.php');
}
if (!is_student()) {
    redirect('/auth/login.php?role=student');
}
$stMe = $pdo->prepare("SELECT * FROM v_student_directory WHERE id = ? LIMIT 1");
$stMe->execute([(int)$_SESSION['student_id']]);
$currentStudent = $stMe->fetch();
if (!$currentStudent) {
    $_SESSION = [];
    session_destroy();
    redirect('/auth/login.php?role=student');
}
$portalMode = 'student';
