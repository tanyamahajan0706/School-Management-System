<?php
require_once __DIR__ . '/init.php';
if (is_student() && !is_admin()) {
    flash('Access denied. Student accounts cannot access Admin pages.', 'warning');
    redirect('/student/dashboard.php');
}
if (!is_admin()) {
    redirect('/auth/login.php');
}
