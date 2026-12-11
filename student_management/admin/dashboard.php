<?php
require_once __DIR__ . '/../includes/auth_check.php';
$title = 'Admin Dashboard';

// Core entity counts from actual database tables
$totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$activeStudents = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status = 'Active'")->fetchColumn();
$totalTeachers = (int)$pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
$activeTeachers = (int)$pdo->query("SELECT COUNT(*) FROM teachers WHERE status = 'Active'")->fetchColumn();
$totalClasses = (int)$pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();
$totalCourses = (int)$pdo->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$totalSubjects = (int)$pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();

// Attendance Rate = present student-days / total marked student-days * 100
$attOverall = $pdo->query(
    "SELECT COUNT(*) AS total_days,
            SUM(CASE WHEN status = 'Present' THEN 1 ELSE 0 END) AS present_days
     FROM attendance"
)->fetch();
$attTotal = (int)($attOverall['total_days'] ?? 0);
$attPresent = (int)($attOverall['present_days'] ?? 0);
$attHasRecords = $attTotal > 0;
$attPct = $attHasRecords ? round(($attPresent * 100.0) / $attTotal, 1) : null;

$attToday = $pdo->query(
    "SELECT COUNT(*) AS marked,
            SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) AS present,
            SUM(CASE WHEN status='Absent' THEN 1 ELSE 0 END) AS absent,
            SUM(CASE WHEN status='Leave' THEN 1 ELSE 0 END) AS on_leave
     FROM attendance WHERE attendance_date = CURDATE()"
)->fetch();

// Fee Collection = sum of all successfully recorded fee payments
$payTotals = $pdo->query(
    "SELECT COUNT(*) AS payment_count,
            COALESCE(SUM(amount), 0) AS total_collected,
            COALESCE(SUM(CASE WHEN payment_date = CURDATE() THEN amount ELSE 0 END), 0) AS today_collected,
            COALESCE(SUM(CASE WHEN YEAR(payment_date) = YEAR(CURDATE()) AND MONTH(payment_date) = MONTH(CURDATE()) THEN amount ELSE 0 END), 0) AS month_collected
     FROM fee_payments"
)->fetch();

$invTotals = $pdo->query(
    "SELECT COUNT(*) AS invoice_count,
            COALESCE(SUM(total_amount), 0) AS total_assigned,
            SUM(CASE WHEN effective_status = 'Paid' THEN 1 ELSE 0 END) AS paid_count,
            SUM(CASE WHEN effective_status = 'Partial' THEN 1 ELSE 0 END) AS partial_count,
            SUM(CASE WHEN effective_status = 'Pending' THEN 1 ELSE 0 END) AS pending_count,
            SUM(CASE WHEN effective_status = 'Overdue' THEN 1 ELSE 0 END) AS overdue_count
     FROM v_fee_invoice_summary"
)->fetch();

$feeInvoiceCount = (int)($invTotals['invoice_count'] ?? 0);
$feePaymentCount = (int)($payTotals['payment_count'] ?? 0);
$feeHasRecords = ($feeInvoiceCount > 0 || $feePaymentCount > 0);
$totalAssigned = (float)($invTotals['total_assigned'] ?? 0);
$totalCollected = (float)($payTotals['total_collected'] ?? 0);
// Pending Fees = total assigned fees minus total successful payments
$pendingFees = max(0.0, round($totalAssigned - $totalCollected, 2));
$collectionPct = $totalAssigned > 0 ? min(100, round(($totalCollected * 100.0) / $totalAssigned, 1)) : 0.0;

$recentStudents = $pdo->query("SELECT id, roll_number, admission_no, full_name, class_name, section_name, course_name, status FROM v_student_directory ORDER BY id DESC LIMIT 5")->fetchAll();
$perClass = $pdo->query("SELECT cl.class_name, COUNT(s.id) AS total FROM classes cl LEFT JOIN students s ON s.class_id = cl.id GROUP BY cl.id, cl.class_name ORDER BY cl.class_name")->fetchAll();
$recentPayments = $pdo->query(
    "SELECT fp.id, fp.receipt_no, fp.amount, fp.payment_date, fp.payment_method, fi.invoice_no,
            CONCAT(s.first_name,' ',COALESCE(s.last_name,'')) AS student_name
     FROM fee_payments fp
     JOIN fee_invoices fi ON fi.id = fp.invoice_id
     JOIN students s ON s.id = fi.student_id
     ORDER BY fp.id DESC LIMIT 5"
)->fetchAll();
$recentLogs = $pdo->query("SELECT * FROM activity_logs ORDER BY id DESC LIMIT 6")->fetchAll();
$notices = $pdo->query("SELECT * FROM notices WHERE is_active = 1 ORDER BY FIELD(priority,'Urgent','Important','Normal'), id DESC LIMIT 4")->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h4 class="fw-bold mb-0 text-dark">School Overview</h4>
        <small class="text-muted">Live metrics, academics, attendance, fee collections, and campus activity</small>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-navy btn-sm" href="students/add.php"><i class="bi bi-person-plus me-1"></i>Add Student</a>
        <a class="btn btn-outline-primary btn-sm" href="teachers/add.php"><i class="bi bi-person-workspace me-1"></i>Add Teacher</a>
        <a class="btn btn-outline-primary btn-sm" href="attendance/mark.php"><i class="bi bi-calendar2-check me-1"></i>Mark Attendance</a>
        <a class="btn btn-outline-primary btn-sm" href="fees/invoices.php"><i class="bi bi-cash-coin me-1"></i>Manage Fees</a>
    </div>
</div>

<!-- KPI Row -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card navy h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Students</div>
                    <div class="fs-2 fw-bold text-dark"><?= $totalStudents ?></div>
                    <small class="text-success fw-semibold"><?= $activeStudents ?> Active Registered</small>
                </div>
                <div class="kpi-icon"><i class="bi bi-people-fill"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card sky h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Total Teachers</div>
                    <div class="fs-2 fw-bold text-dark"><?= $totalTeachers ?></div>
                    <small class="text-primary fw-semibold"><?= $activeTeachers ?> Active Faculty</small>
                </div>
                <div class="kpi-icon"><i class="bi bi-person-badge-fill"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card teal h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Classes &amp; Academics</div>
                    <div class="fs-2 fw-bold text-dark"><?= $totalClasses ?> <span class="fs-6 fw-normal text-muted">Classes</span></div>
                    <small class="text-muted"><?= $totalCourses ?> Courses &middot; <?= $totalSubjects ?> Subjects</small>
                </div>
                <div class="kpi-icon"><i class="bi bi-building"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Attendance Rate</div>
                    <?php if ($attHasRecords): ?>
                        <div class="fs-2 fw-bold text-dark"><?= number_format($attPct, 1) ?>%</div>
                        <small class="text-muted">
                            <?= $attPresent ?>/<?= $attTotal ?> student-days &middot;
                            Today: <?= (int)($attToday['present'] ?? 0) ?>P / <?= (int)($attToday['absent'] ?? 0) ?>A / <?= (int)($attToday['on_leave'] ?? 0) ?>L
                        </small>
                    <?php else: ?>
                        <div class="fs-5 fw-bold text-muted mt-1">No records yet</div>
                        <small><a href="attendance/mark.php" class="text-decoration-none">Mark daily attendance &rarr;</a></small>
                    <?php endif; ?>
                </div>
                <div class="kpi-icon"><i class="bi bi-calendar-check-fill"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card teal h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Fee Collection</div>
                    <?php if ($feeHasRecords): ?>
                        <div class="fs-2 fw-bold text-success"><?= format_currency($totalCollected) ?></div>
                        <small class="text-muted"><?= $feePaymentCount ?> payment(s) out of <?= format_currency($totalAssigned) ?> assigned</small>
                    <?php else: ?>
                        <div class="fs-5 fw-bold text-muted mt-1">No records yet</div>
                        <small><a href="fees/invoices.php" class="text-decoration-none">Assign student fees &rarr;</a></small>
                    <?php endif; ?>
                </div>
                <div class="kpi-icon"><i class="bi bi-wallet2"></i></div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card <?= ((int)($invTotals['overdue_count'] ?? 0) > 0) ? 'rose' : 'amber' ?> h-100">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold text-uppercase">Pending Fees</div>
                    <?php if ($feeHasRecords): ?>
                        <div class="fs-2 fw-bold <?= $pendingFees > 0 ? 'text-danger' : 'text-success' ?>"><?= format_currency($pendingFees) ?></div>
                        <small class="<?= ((int)($invTotals['overdue_count'] ?? 0) > 0) ? 'text-danger fw-semibold' : 'text-muted' ?>">
                            <?= (int)($invTotals['overdue_count'] ?? 0) ?> Overdue &middot; <?= (int)($invTotals['pending_count'] ?? 0) + (int)($invTotals['partial_count'] ?? 0) ?> Unsettled
                        </small>
                    <?php else: ?>
                        <div class="fs-5 fw-bold text-muted mt-1">No records yet</div>
                        <small class="text-muted">No fee invoices assigned</small>
                    <?php endif; ?>
                </div>
                <div class="kpi-icon"><i class="bi bi-exclamation-circle-fill"></i></div>
            </div>
        </div>
    </div>
</div>

<!-- Fee Collection Summary Bar -->
<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span><i class="bi bi-cash-stack me-2 text-primary"></i>Fee Collection Summary</span>
        <div class="d-flex gap-2">
            <a href="fees/reports.php" class="btn btn-sm btn-outline-primary">Collection Reports</a>
            <a href="fees/invoices.php" class="btn btn-sm btn-navy">Assign / Collect Fees</a>
        </div>
    </div>
    <div class="card-body">
        <?php if ($feeHasRecords): ?>
            <div class="row g-3 align-items-center mb-3">
                <div class="col-md-3">
                    <div class="small text-muted">Total Assigned Fees</div>
                    <div class="fs-5 fw-bold text-dark"><?= format_currency($totalAssigned) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">Today's Collection</div>
                    <div class="fs-5 fw-bold text-success"><?= format_currency($payTotals['today_collected']) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">This Month's Collection</div>
                    <div class="fs-5 fw-bold text-primary"><?= format_currency($payTotals['month_collected']) ?></div>
                </div>
                <div class="col-md-3">
                    <div class="small text-muted">Invoice Status Breakdown</div>
                    <div class="d-flex flex-wrap gap-1 mt-1">
                        <span class="badge text-bg-success"><?= (int)$invTotals['paid_count'] ?> Paid</span>
                        <span class="badge text-bg-info"><?= (int)$invTotals['partial_count'] ?> Partial</span>
                        <span class="badge text-bg-warning"><?= (int)$invTotals['pending_count'] ?> Pending</span>
                        <span class="badge text-bg-danger"><?= (int)$invTotals['overdue_count'] ?> Overdue</span>
                    </div>
                </div>
            </div>
            <div class="d-flex justify-content-between small mb-1">
                <span class="fw-semibold">Collection Progress</span>
                <span class="fw-bold text-primary"><?= number_format($collectionPct, 1) ?>% collected</span>
            </div>
            <div class="progress" style="height:10px;">
                <div class="progress-bar bg-success" style="width: <?= $collectionPct ?>%"></div>
            </div>
        <?php else: ?>
            <div class="text-center text-muted py-2">
                No fee records yet. <a href="fees/invoices.php" class="fw-semibold">Assign a student fee invoice</a> to start tracking collections and balances.
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <!-- Recent Students -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-people me-2 text-primary"></i>Recent Students</span>
                <a href="students/list.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr><th>Roll No</th><th>Student</th><th>Class</th><th>Course</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentStudents as $r): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($r['roll_number']) ?></td>
                            <td>
                                <a href="students/view.php?id=<?= (int)$r['id'] ?>" class="text-decoration-none fw-semibold">
                                    <?= e($r['full_name']) ?>
                                </a>
                                <div class="small text-muted"><?= e($r['admission_no'] ?? '') ?></div>
                            </td>
                            <td><?= e($r['class_name'] ?? 'Unassigned') ?><?= $r['section_name'] ? ' - ' . e($r['section_name']) : '' ?></td>
                            <td><?= e($r['course_name'] ?? '-') ?></td>
                            <td><?= status_badge($r['status'] ?? 'Active') ?></td>
                        </tr>
                    <?php endforeach; if (!$recentStudents): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No students yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Students per Class -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-bar-chart-fill me-2 text-primary"></i>Enrollment by Class</span>
                <a href="academics/classes.php" class="btn btn-sm btn-outline-primary">Manage</a>
            </div>
            <div class="card-body">
                <?php if ($perClass): ?>
                    <?php $maxClass = max(1, max(array_column($perClass, 'total'))); ?>
                    <div class="d-grid gap-3">
                        <?php foreach ($perClass as $c): $pct = round(((int)$c['total'] / $maxClass) * 100); ?>
                            <div>
                                <div class="d-flex justify-content-between small mb-1">
                                    <span class="fw-semibold"><?= e($c['class_name']) ?></span>
                                    <span class="badge badge-soft-blue"><?= (int)$c['total'] ?> student(s)</span>
                                </div>
                                <div class="progress" style="height:8px;">
                                    <div class="progress-bar bg-primary" style="width: <?= $pct ?>%"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">No classes configured yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Recent Fee Payments -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-receipt me-2 text-success"></i>Recent Payments</span>
                <a href="fees/payments.php" class="btn btn-sm btn-outline-primary">History</a>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($recentPayments as $p): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold small"><?= e($p['student_name']) ?></div>
                                <div class="text-muted" style="font-size:0.78rem;">
                                    <a href="fees/receipt.php?payment_id=<?= (int)$p['id'] ?>" class="text-decoration-none"><?= e($p['receipt_no'] ?: $p['invoice_no']) ?></a>
                                    &middot; <?= e($p['payment_method']) ?> &middot; <?= e($p['payment_date']) ?>
                                </div>
                            </div>
                            <span class="fw-bold text-success"><?= format_currency($p['amount']) ?></span>
                        </li>
                    <?php endforeach; if (!$recentPayments): ?>
                        <li class="list-group-item text-muted small py-3 text-center">No fee payments recorded yet.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- Active Notices -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-megaphone me-2 text-warning"></i>Active Notices</span>
                <a href="notices/list.php" class="btn btn-sm btn-outline-primary">Manage</a>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($notices as $n): ?>
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between align-items-start gap-2">
                                <div class="fw-semibold small"><?= e($n['title']) ?></div>
                                <?= status_badge($n['priority']) ?>
                            </div>
                            <div class="text-muted small text-truncate mt-1"><?= e($n['content']) ?></div>
                        </li>
                    <?php endforeach; if (!$notices): ?>
                        <li class="list-group-item text-muted small py-3 text-center">No active notices.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>

    <!-- Recent Activity Logs -->
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-clock-history me-2 text-primary"></i>Recent Activity</span>
                <a href="reports/dbms_demo.php" class="btn btn-sm btn-outline-primary">Audit</a>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($recentLogs as $l): ?>
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between">
                                <span class="badge badge-soft-blue"><?= e($l['module']) ?></span>
                                <small class="text-muted"><?= e(date('M d, H:i', strtotime($l['created_at']))) ?></small>
                            </div>
                            <div class="small mt-1"><?= e($l['description']) ?></div>
                        </li>
                    <?php endforeach; if (!$recentLogs): ?>
                        <li class="list-group-item text-muted small py-3 text-center">No activity logged yet.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
