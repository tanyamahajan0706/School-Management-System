<?php
require_once __DIR__ . '/../includes/init.php';
$role = is_student() ? 'student' : 'admin';
if (is_admin()) {
    log_activity($pdo, 'Logout', 'Auth', 'Admin signed out');
} elseif (is_student()) {
    log_activity($pdo, 'Logout', 'Auth', 'Student signed out');
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();
redirect('/auth/login.php?role=' . $role);
