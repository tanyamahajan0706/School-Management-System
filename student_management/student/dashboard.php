<?php
require_once __DIR__ . '/../includes/student_auth_check.php';
$title = 'Student Dashboard';
$sid = (int)$currentStudent['id'];

$stAtt = $pdo->prepare("SELECT * FROM v_student_attendance_summary WHERE student_id = ?");
$stAtt->execute([$sid]);
$att = $stAtt->fetch();
$attTotal = (int)($att['total_days'] ?? 0);

$stFee = $pdo->prepare("SELECT * FROM v_student_fee_summary WHERE student_id = ?");
$stFee->execute([$sid]);
$fee = $stFee->fetch();
$hasFees = ((int)($fee['total_invoices'] ?? 0) > 0);

$stDue = $pdo->prepare(
    "SELECT invoice_no, title, fee_category, pending_amount, due_date, effective_status
     FROM v_fee_invoice_summary
     WHERE student_id = ? AND pending_amount > 0
     ORDER BY FIELD(effective_status, 'Overdue', 'Pending', 'Partial'), due_date ASC
     LIMIT 3"
);
$stDue->execute([$sid]);
$upcomingDues = $stDue->fetchAll();

$stLatestRes = $pdo->prepare("SELECT * FROM v_exam_result_summary WHERE student_id = ? ORDER BY exam_date DESC, id DESC LIMIT 1");
$stLatestRes->execute([$sid]);
$latestRes = $stLatestRes->fetch();

$stNotices = $pdo->prepare(
    "SELECT * FROM notices
     WHERE is_active = 1 AND target_audience IN ('All','Students')
       AND (class_id IS NULL OR class_id = ?)
     ORDER BY FIELD(priority,'Urgent','Important','Normal'), id DESC LIMIT 4"
);
$stNotices->execute([(int)($currentStudent['class_id'] ?? 0)]);
$notices = $stNotices->fetchAll();

$stRecentAtt = $pdo->prepare("SELECT attendance_date, status, remarks FROM attendance WHERE student_id = ? ORDER BY attendance_date DESC LIMIT 5");
$stRecentAtt->execute([$sid]);
$recentAtt = $stRecentAtt->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card mb-4 border-0 text-white" style="background: linear-gradient(120deg, var(--sms-navy-900), var(--sms-blue-600));">
    <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h4 class="fw-bold mb-1">Welcome, <?= e($currentStudent['full_name']) ?></h4>
            <div class="text-white-75 small">
                Roll No: <strong><?= e($currentStudent['roll_number']) ?></strong> &middot;
                Admission No: <strong><?= e($currentStudent['admission_no'] ?? '-') ?></strong> &middot;
                Class: <strong><?= e($currentStudent['class_name'] ?? 'Unassigned') ?><?= $currentStudent['section_name'] ? ' - ' . e($currentStudent['section_name']) : '' ?></strong>
            </div>
        </div>
        <a href="profile.php" class="btn btn-light btn-sm fw-semibold">View My Profile</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card navy h-100">
            <div class="card-body">
                <div class="small text-muted fw-semibold text-uppercase">Attendance</div>
                <?php if ($attTotal > 0): ?>
                    <div class="fs-2 fw-bold"><?= number_format((float)$att['attendance_percentage'], 1) ?>%</div>
                    <small class="text-muted"><?= (int)$att['present_days'] ?> / <?= $attTotal ?> days present</small>
                <?php else: ?>
                    <div class="fs-5 fw-bold text-muted mt-1">No records yet</div>
                    <small class="text-muted">Attendance not marked yet</small>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card teal h-100">
            <div class="card-body">
                <div class="small text-muted fw-semibold text-uppercase">Fees Paid</div>
                <?php if ($hasFees): ?>
                    <div class="fs-2 fw-bold text-success"><?= format_currency($fee['total_paid_fees']) ?></div>
                    <small class="text-muted">of <?= format_currency($fee['total_assigned_fees']) ?> assigned</small>
                <?php else: ?>
                    <div class="fs-5 fw-bold text-muted mt-1">No records yet</div>
                    <small class="text-muted">No fees assigned yet</small>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card rose h-100">
            <div class="card-body">
                <div class="small text-muted fw-semibold text-uppercase">Remaining Balance</div>
                <?php if ($hasFees): ?>
                    <div class="fs-2 fw-bold <?= (float)$fee['remaining_balance'] > 0 ? 'text-danger' : 'text-success' ?>"><?= format_currency($fee['remaining_balance']) ?></div>
                    <small>
                        <?= $fee['next_due_date'] ? ('Next due: ' . e($fee['next_due_date'])) : 'All fees settled' ?>
                        &middot; <a href="fees.php" class="text-decoration-none">Details &rarr;</a>
                    </small>
                <?php else: ?>
                    <div class="fs-5 fw-bold text-muted mt-1">No records yet</div>
                    <small class="text-muted">No pending balance</small>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card sky h-100">
            <div class="card-body">
                <div class="small text-muted fw-semibold text-uppercase">Latest Exam</div>
                <?php if ($latestRes): ?>
                    <div class="fs-2 fw-bold text-primary"><?= e($latestRes['percentage']) ?>% <span class="fs-6">(<?= e($latestRes['grade']) ?>)</span></div>
                    <small class="text-muted"><?= e($latestRes['exam_name']) ?></small>
                <?php else: ?>
                    <div class="fs-5 fw-bold text-muted mt-1">No records yet</div>
                    <small class="text-muted">Not published yet</small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($upcomingDues): ?>
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-calendar-event me-2 text-danger"></i>Upcoming &amp; Pending Fee Due Dates</span>
        <a href="fees.php" class="btn btn-sm btn-outline-primary">View All Fees &amp; Receipts</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead><tr><th>Invoice</th><th>Category &amp; Description</th><th>Remaining</th><th>Due Date</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($upcomingDues as $du): ?>
                <tr>
                    <td><span class="badge badge-soft-blue"><?= e($du['invoice_no']) ?></span></td>
                    <td><?= e($du['fee_category']) ?> &middot; <small class="text-muted"><?= e($du['title']) ?></small></td>
                    <td class="text-danger fw-bold"><?= format_currency($du['pending_amount']) ?></td>
                    <td><?= e($du['due_date'] ?: '-') ?></td>
                    <td><?= status_badge($du['effective_status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-calendar-check me-2 text-primary"></i>Recent Attendance</span>
                <a href="attendance.php" class="btn btn-sm btn-outline-primary">Full History</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Date</th><th>Status</th><th>Remarks</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentAtt as $ra): ?>
                        <tr>
                            <td><?= e($ra['attendance_date']) ?></td>
                            <td><?= status_badge($ra['status']) ?></td>
                            <td><?= e($ra['remarks'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; if (!$recentAtt): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No attendance records yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-megaphone me-2 text-warning"></i>Notices &amp; Announcements</span>
                <a href="notices.php" class="btn btn-sm btn-outline-primary">All Notices</a>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($notices as $n): ?>
                        <li class="list-group-item">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="small"><?= e($n['title']) ?></strong>
                                <?= status_badge($n['priority']) ?>
                            </div>
                            <div class="small text-muted mt-1"><?= e($n['content']) ?></div>
                        </li>
                    <?php endforeach; if (!$notices): ?>
                        <li class="list-group-item text-center text-muted py-3">No notices available.</li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
