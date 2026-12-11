<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
$st->execute([$id]);
$teacher = $st->fetch();
if (!$teacher) {
    flash('Teacher not found.', 'danger');
    redirect('/admin/teachers/list.php');
}

$stSub = $pdo->prepare("SELECT * FROM v_class_subject_details WHERE teacher_id = ? ORDER BY class_name, subject_name");
$stSub->execute([$id]);
$assignments = $stSub->fetchAll();

$title = 'Teacher Profile';
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0"><?= e($teacher['first_name'] . ' ' . ($teacher['last_name'] ?? '')) ?></h4>
        <small class="text-muted">Employee Code: <?= e($teacher['employee_code']) ?></small>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-warning btn-sm" href="edit.php?id=<?= (int)$teacher['id'] ?>"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a class="btn btn-outline-secondary btn-sm" href="list.php"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Faculty Details</div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr><th class="text-muted" width="40%">Status</th><td><?= status_badge($teacher['status']) ?></td></tr>
                    <tr><th class="text-muted">Employee Code</th><td><?= e($teacher['employee_code']) ?></td></tr>
                    <tr><th class="text-muted">Email</th><td><?= e($teacher['email']) ?></td></tr>
                    <tr><th class="text-muted">Phone</th><td><?= e($teacher['phone'] ?: '-') ?></td></tr>
                    <tr><th class="text-muted">Gender</th><td><?= e($teacher['gender'] ?: '-') ?></td></tr>
                    <tr><th class="text-muted">Qualification</th><td><?= e($teacher['qualification'] ?: '-') ?></td></tr>
                    <tr><th class="text-muted">Specialization</th><td><?= e($teacher['specialization'] ?: '-') ?></td></tr>
                    <tr><th class="text-muted">Joining Date</th><td><?= e($teacher['joining_date'] ?: '-') ?></td></tr>
                    <tr><th class="text-muted">Salary</th><td><?= format_currency($teacher['salary']) ?></td></tr>
                    <tr><th class="text-muted">Address</th><td><?= e($teacher['address'] ?: '-') ?></td></tr>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Assigned Classes &amp; Subjects</span>
                <a href="<?= BASE_URL ?>/admin/academics/subjects.php" class="btn btn-sm btn-outline-primary">Manage Assignments</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Class</th><th>Subject</th><th>Session</th><th>Marks (Max/Pass)</th></tr></thead>
                    <tbody>
                    <?php foreach ($assignments as $a): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($a['class_name']) ?></td>
                            <td><?= e($a['subject_name']) ?> <small class="text-muted">(<?= e($a['subject_code']) ?>)</small></td>
                            <td><?= e($a['session_name'] ?? '-') ?></td>
                            <td><?= e($a['max_marks']) ?> / <?= e($a['pass_marks']) ?></td>
                        </tr>
                    <?php endforeach; if (!$assignments): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No subjects assigned yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
