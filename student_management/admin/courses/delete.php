<?php
require_once __DIR__ . '/../../includes/auth_check.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try { $pdo->prepare("DELETE FROM courses WHERE id=?")->execute([(int)($_POST['id'] ?? 0)]); flash('Course deleted.'); }
    catch (PDOException $e) { flash('Cannot delete: students are assigned to this course.', 'danger'); }
}
redirect('/admin/courses/list.php');
