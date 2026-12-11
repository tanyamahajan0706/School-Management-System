<?php
require_once __DIR__ . '/../../includes/auth_check.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    try {
        $pdo->prepare("DELETE FROM students WHERE id = ?")->execute([$id]);
        log_activity($pdo, 'Delete', 'Students', "Deleted student ID #$id");
        flash('Student deleted successfully.');
    } catch (PDOException $e) {
        flash('Cannot delete: student has related attendance, fee, or exam records.', 'danger');
    }
}
redirect('/admin/students/list.php');
