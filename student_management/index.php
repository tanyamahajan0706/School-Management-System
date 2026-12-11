<?php
require_once __DIR__ . '/includes/init.php';
if (is_admin()) {
    redirect('/admin/dashboard.php');
}
if (is_student()) {
    redirect('/student/dashboard.php');
}
redirect('/auth/login.php');
