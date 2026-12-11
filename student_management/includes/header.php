<?php
$currSess = isset($pdo) ? get_current_session($pdo) : null;
$isStudentPortal = ($portalMode ?? '') === 'student';
$displayName = $isStudentPortal ? ($_SESSION['student_name'] ?? 'Student') : ($_SESSION['admin_name'] ?? 'Admin');
$roleLabel = $isStudentPortal ? ('Student · Roll ' . ($_SESSION['student_roll'] ?? '')) : ($_SESSION['admin_role'] ?? 'Administrator');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'School Management System') ?> | EduCore SMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/style.css?v=2" rel="stylesheet">
</head>
<body>
<div class="sms-backdrop" id="smsBackdrop"></div>
<div class="sms-wrapper">
    <aside class="sms-sidebar" id="smsSidebar">
        <div class="sms-sidebar-brand">
            <div class="sms-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
            <div>
                <div class="fw-bold lh-sm">EduCore SMS</div>
                <small class="text-white-50" style="font-size:0.75rem;"><?= $isStudentPortal ? 'Student Portal' : 'Admin Console' ?></small>
            </div>
        </div>

        <nav class="sms-sidebar-nav">
            <?php if ($isStudentPortal): ?>
                <div class="sms-nav-section">Student Menu</div>
                <a class="sms-nav-link <?= active_nav('/student/dashboard.php') ?>" href="<?= BASE_URL ?>/student/dashboard.php">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/student/profile.php') ?>" href="<?= BASE_URL ?>/student/profile.php">
                    <i class="bi bi-person-circle"></i><span>My Profile</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/student/attendance.php') ?>" href="<?= BASE_URL ?>/student/attendance.php">
                    <i class="bi bi-calendar-check"></i><span>My Attendance</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/student/fees.php') ?: active_nav('/student/receipt.php') ?>" href="<?= BASE_URL ?>/student/fees.php">
                    <i class="bi bi-receipt"></i><span>Fees &amp; Payments</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/student/results.php') ?: active_nav('/student/report_card.php') ?>" href="<?= BASE_URL ?>/student/results.php">
                    <i class="bi bi-award"></i><span>Exam Results</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/student/notices.php') ?>" href="<?= BASE_URL ?>/student/notices.php">
                    <i class="bi bi-megaphone"></i><span>Notices</span>
                </a>
            <?php else: ?>
                <div class="sms-nav-section">Overview</div>
                <a class="sms-nav-link <?= active_nav('/admin/dashboard.php') ?>" href="<?= BASE_URL ?>/admin/dashboard.php">
                    <i class="bi bi-speedometer2"></i><span>Dashboard</span>
                </a>

                <div class="sms-nav-section">People</div>
                <a class="sms-nav-link <?= active_nav('/admin/students/') ?>" href="<?= BASE_URL ?>/admin/students/list.php">
                    <i class="bi bi-people"></i><span>Students</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/admin/teachers/') ?>" href="<?= BASE_URL ?>/admin/teachers/list.php">
                    <i class="bi bi-person-workspace"></i><span>Teachers</span>
                </a>

                <div class="sms-nav-section">Academics</div>
                <a class="sms-nav-link <?= active_nav('/admin/academics/sessions.php') ?>" href="<?= BASE_URL ?>/admin/academics/sessions.php">
                    <i class="bi bi-calendar-range"></i><span>Academic Sessions</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/admin/academics/classes.php') ?>" href="<?= BASE_URL ?>/admin/academics/classes.php">
                    <i class="bi bi-building"></i><span>Classes &amp; Sections</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/admin/academics/subjects.php') ?>" href="<?= BASE_URL ?>/admin/academics/subjects.php">
                    <i class="bi bi-book"></i><span>Subjects &amp; Mapping</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/admin/courses/') ?>" href="<?= BASE_URL ?>/admin/courses/list.php">
                    <i class="bi bi-journal-bookmark"></i><span>Courses</span>
                </a>

                <div class="sms-nav-section">Operations</div>
                <a class="sms-nav-link <?= active_nav('/admin/attendance/') ?>" href="<?= BASE_URL ?>/admin/attendance/mark.php">
                    <i class="bi bi-calendar2-check"></i><span>Attendance</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/admin/fees/') ?>" href="<?= BASE_URL ?>/admin/fees/invoices.php">
                    <i class="bi bi-cash-coin"></i><span>Fee Management</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/admin/exams/') ?>" href="<?= BASE_URL ?>/admin/exams/list.php">
                    <i class="bi bi-clipboard2-data"></i><span>Exams &amp; Results</span>
                </a>

                <div class="sms-nav-section">Insights &amp; Comms</div>
                <a class="sms-nav-link <?= active_nav('/admin/notices/') ?>" href="<?= BASE_URL ?>/admin/notices/list.php">
                    <i class="bi bi-megaphone"></i><span>Notices</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/admin/reports/index.php') ?>" href="<?= BASE_URL ?>/admin/reports/index.php">
                    <i class="bi bi-file-earmark-bar-graph"></i><span>Reports</span>
                </a>
                <a class="sms-nav-link <?= active_nav('/admin/reports/dbms_demo.php') ?>" href="<?= BASE_URL ?>/admin/reports/dbms_demo.php">
                    <i class="bi bi-database-gear"></i><span>DBMS &amp; ACID Demo</span>
                </a>
            <?php endif; ?>
        </nav>

        <div class="sms-sidebar-footer">
            <div class="d-flex align-items-center justify-content-between">
                <div class="text-truncate me-2">
                    <div class="small fw-semibold text-white text-truncate"><?= e($displayName) ?></div>
                    <div class="text-white-50 text-truncate" style="font-size:0.72rem;"><?= e($roleLabel) ?></div>
                </div>
                <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-sm btn-outline-light" title="Logout">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </aside>

    <div class="sms-main">
        <header class="sms-topbar">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" id="sidebarToggle" type="button">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="mb-0 fw-bold text-dark"><?= e($title ?? 'Dashboard') ?></h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <?php if ($currSess): ?>
                    <span class="badge badge-soft-blue px-3 py-2 d-none d-sm-inline-flex align-items-center gap-1">
                        <i class="bi bi-calendar3"></i> Session: <?= e($currSess['session_name']) ?>
                    </span>
                <?php endif; ?>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 d-none d-md-inline">
                    <?= e($displayName) ?>
                </span>
                <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline-danger btn-sm">
                    <i class="bi bi-box-arrow-right me-1"></i>Logout
                </a>
            </div>
        </header>

        <main class="sms-content">
            <?= flash() ?>
