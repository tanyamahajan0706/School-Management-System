<?php
require_once __DIR__ . '/../../includes/auth_check.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare("DELETE FROM teachers WHERE id = ?")->execute([$id]);
    log_activity($pdo, 'Delete', 'Teachers', "Deleted teacher ID #$id");
    flash('Teacher profile deleted.');
}
redirect('/admin/teachers/list.php');
