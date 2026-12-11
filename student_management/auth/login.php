<?php
require_once __DIR__ . '/../includes/init.php';

if (is_admin()) redirect('/admin/dashboard.php');
if (is_student()) redirect('/student/dashboard.php');

$role = ($_POST['role'] ?? $_GET['role'] ?? 'admin') === 'student' ? 'student' : 'admin';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $identifier = trim($_POST['identifier'] ?? $_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($role === 'admin') {
        $st = $pdo->prepare("SELECT * FROM admins WHERE email = ? AND is_active = 1 LIMIT 1");
        $st->execute([$identifier]);
        $admin = $st->fetch();
        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int)$admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_role'] = $admin['role'] ?? 'Super Admin';
            $_SESSION['user_role'] = 'admin';
            $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?")->execute([$admin['id']]);
            log_activity($pdo, 'Login', 'Auth', "Admin {$admin['name']} signed in", 'Admin', (int)$admin['id'], $admin['name']);
            redirect('/admin/dashboard.php');
        }
        $error = 'Invalid admin email or password.';
    } else {
        $st = $pdo->prepare(
            "SELECT * FROM students WHERE (roll_number = ? OR email = ? OR admission_no = ?) AND status = 'Active' LIMIT 1"
        );
        $st->execute([$identifier, $identifier, $identifier]);
        $student = $st->fetch();
        if ($student && !empty($student['password_hash']) && password_verify($password, $student['password_hash'])) {
            session_regenerate_id(true);
            $fullName = trim($student['first_name'] . ' ' . ($student['last_name'] ?? ''));
            $_SESSION['student_id'] = (int)$student['id'];
            $_SESSION['student_name'] = $fullName;
            $_SESSION['student_roll'] = $student['roll_number'];
            $_SESSION['user_role'] = 'student';
            log_activity($pdo, 'Login', 'Auth', "Student {$fullName} ({$student['roll_number']}) signed in", 'Student', (int)$student['id'], $fullName);
            redirect('/student/dashboard.php');
        }
        $error = 'Invalid Roll Number / Email or password, or student account inactive.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign In | School Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-bg">
<div class="auth-card row g-0">
    <div class="col-lg-5 auth-hero d-flex flex-column justify-content-between">
        <div>
            <div class="d-flex align-items-center gap-2 mb-4">
                <div class="sms-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
                <div>
                    <div class="fw-bold fs-5">EduCore SMS</div>
                    <small class="text-white-50">School Management System</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-7 p-4 p-md-5 bg-white">
        <h4 class="fw-bold text-dark mb-1">Welcome Back</h4>
        <p class="text-muted small mb-4">Select your portal role and sign in to continue.</p>

        <ul class="nav nav-pills role-pill-tabs gap-2 mb-4" role="tablist">
            <li class="nav-item flex-fill">
                <a class="nav-link text-center <?= $role === 'admin' ? 'active' : '' ?>" href="?role=admin">
                    <i class="bi bi-person-badge me-1"></i> Admin Portal
                </a>
            </li>
            <li class="nav-item flex-fill">
                <a class="nav-link text-center <?= $role === 'student' ? 'active' : '' ?>" href="?role=student">
                    <i class="bi bi-person-workspace me-1"></i> Student Portal
                </a>
            </li>
        </ul>

        <?= flash() ?>
        <?php if ($error): ?>
            <div class="alert alert-danger d-flex align-items-center gap-2 py-2">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <div><?= e($error) ?></div>
            </div>
        <?php endif; ?>

        <form method="post" autocomplete="on">
            <?= csrf_field() ?>
            <input type="hidden" name="role" value="<?= e($role) ?>">

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    <?= $role === 'admin' ? 'Admin Email' : 'Roll Number, Admission No, or Email' ?>
                </label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi <?= $role === 'admin' ? 'bi-envelope' : 'bi-person-vcard' ?>"></i></span>
                    <input type="<?= $role === 'admin' ? 'email' : 'text' ?>"
                           name="identifier"
                           class="form-control"
                           value="<?= e($_POST['identifier'] ?? '') ?>"
                           placeholder="<?= $role === 'admin' ? 'admin@example.com' : 'e.g. 102 or priya102@example.com' ?>"
                           required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-navy w-100 py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i>
                Sign In as <?= $role === 'admin' ? 'Administrator' : 'Student' ?>
            </button>
        </form>

        <div class="mt-4 p-3 rounded-3" style="background-color: var(--sms-sky-50); border: 1px solid var(--sms-border);">
            <div class="small fw-semibold text-primary mb-1"><i class="bi bi-info-circle me-1"></i>Portal Login Guide</div>
            <?php if ($role === 'admin'): ?>
                <div class="small text-muted">Administrators sign in with their registered admin email and password.</div>
            <?php else: ?>
                <div class="small text-muted">Students can sign in using their Roll Number, Admission No, or Email and portal password (initial password for existing records: <code>student123</code>).</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
