<?php
require_once __DIR__ . '/../includes/student_auth_check.php';
$title = 'My Attendance';
$sid = (int)$currentStudent['id'];

$stSum = $pdo->prepare("SELECT * FROM v_student_attendance_summary WHERE student_id = ?");
$stSum->execute([$sid]);
$summary = $stSum->fetch();

$stLogs = $pdo->prepare("SELECT attendance_date, status, remarks FROM attendance WHERE student_id = ? ORDER BY attendance_date DESC");
$stLogs->execute([$sid]);
$logs = $stLogs->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card kpi-card navy"><div class="card-body py-2"><small class="text-muted">Total Days</small><div class="fs-3 fw-bold"><?= (int)($summary['total_days'] ?? 0) ?></div></div></div></div>
    <div class="col-md-3"><div class="card kpi-card teal"><div class="card-body py-2"><small class="text-muted">Present</small><div class="fs-3 fw-bold text-success"><?= (int)($summary['present_days'] ?? 0) ?></div></div></div></div>
    <div class="col-md-3"><div class="card kpi-card rose"><div class="card-body py-2"><small class="text-muted">Absent / Leave</small><div class="fs-3 fw-bold text-danger"><?= (int)($summary['absent_days'] ?? 0) ?> <span class="fs-6 text-warning">/ <?= (int)($summary['leave_days'] ?? 0) ?>L</span></div></div></div></div>
    <div class="col-md-3"><div class="card kpi-card sky"><div class="card-body py-2"><small class="text-muted">Attendance %</small><div class="fs-3 fw-bold text-primary"><?= number_format((float)($summary['attendance_percentage'] ?? 0), 1) ?>%</div></div></div></div>
</div>

<div class="card">
    <div class="card-header">Date-wise Attendance Record</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Date</th><th>Day</th><th>Status</th><th>Remarks</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td class="fw-semibold"><?= e($l['attendance_date']) ?></td>
                    <td><?= e(date('l', strtotime($l['attendance_date']))) ?></td>
                    <td><?= status_badge($l['status']) ?></td>
                    <td><?= e($l['remarks'] ?: '-') ?></td>
                </tr>
            <?php endforeach; if (!$logs): ?>
                <tr><td colspan="4" class="text-center text-muted py-4">No attendance records marked yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
