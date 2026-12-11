<?php
require_once __DIR__ . '/../includes/student_auth_check.php';
$title = 'My Profile';
$sid = (int)$currentStudent['id'];

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $oldPass = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';
    $confirmPass = $_POST['confirm_password'] ?? '';

    $stAuth = $pdo->prepare("SELECT password_hash FROM students WHERE id = ?");
    $stAuth->execute([$sid]);
    $hash = $stAuth->fetchColumn();

    if (!$hash || !password_verify($oldPass, $hash)) $errors[] = 'Current password is incorrect.';
    if (strlen($newPass) < 6) $errors[] = 'New password must be at least 6 characters.';
    if ($newPass !== $confirmPass) $errors[] = 'New passwords do not match.';

    if (!$errors) {
        $pdo->prepare("UPDATE students SET password_hash = ? WHERE id = ?")
            ->execute([password_hash($newPass, PASSWORD_DEFAULT), $sid]);
        log_activity($pdo, 'Security', 'Student Portal', "Student {$currentStudent['roll_number']} updated password");
        flash('Password updated successfully.');
        redirect('/student/profile.php');
    }
}

$subjects = [];
if (!empty($currentStudent['class_id'])) {
    $stSub = $pdo->prepare("SELECT * FROM v_class_subject_details WHERE class_id = ? ORDER BY subject_code");
    $stSub->execute([(int)$currentStudent['class_id']]);
    $subjects = $stSub->fetchAll();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header">Personal &amp; Academic Details</div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr><th class="text-muted" width="40%">Full Name</th><td class="fw-bold"><?= e($currentStudent['full_name']) ?></td></tr>
                    <tr><th class="text-muted">Roll Number</th><td><?= e($currentStudent['roll_number']) ?></td></tr>
                    <tr><th class="text-muted">Admission No</th><td><?= e($currentStudent['admission_no'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Admission Date</th><td><?= e($currentStudent['admission_date'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Session</th><td><?= e($currentStudent['session_name'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Course</th><td><?= e($currentStudent['course_name'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Class / Section</th><td><?= e($currentStudent['class_name'] ?? '-') ?><?= $currentStudent['section_name'] ? ' - ' . e($currentStudent['section_name']) : '' ?></td></tr>
                    <tr><th class="text-muted">Email</th><td><?= e($currentStudent['email'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Phone</th><td><?= e($currentStudent['phone'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">DOB / Gender</th><td><?= e($currentStudent['dob'] ?? '-') ?> / <?= e($currentStudent['gender'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Guardian</th><td><?= e($currentStudent['guardian_name'] ?? '-') ?> <?= $currentStudent['guardian_phone'] ? '(' . e($currentStudent['guardian_phone']) . ')' : '' ?></td></tr>
                    <tr><th class="text-muted">Address</th><td><?= e($currentStudent['address'] ?? '-') ?></td></tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card mb-3">
            <div class="card-header">My Class Subjects</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Code</th><th>Subject</th><th>Faculty</th></tr></thead>
                    <tbody>
                    <?php foreach ($subjects as $sub): ?>
                        <tr>
                            <td><span class="badge badge-soft-blue"><?= e($sub['subject_code']) ?></span></td>
                            <td class="fw-semibold"><?= e($sub['subject_name']) ?></td>
                            <td><?= e($sub['teacher_name'] ?: 'TBA') ?></td>
                        </tr>
                    <?php endforeach; if (!$subjects): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No subjects mapped to your class yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Change Portal Password</div>
            <div class="card-body">
                <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">New Password (min 6 chars)</label>
                        <input type="password" name="new_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <button class="btn btn-navy btn-sm">Update Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
