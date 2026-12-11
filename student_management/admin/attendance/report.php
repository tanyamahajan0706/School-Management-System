<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Attendance Reports';

$viewMode = ($_GET['mode'] ?? 'summary') === 'datewise' ? 'datewise' : 'summary';
$classId = (int)($_GET['class_id'] ?? 0);
$dateFilter = trim($_GET['date'] ?? date('Y-m-d'));
$q = trim($_GET['q'] ?? '');

$classes = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();

// Student-wise summary from SQL view
$sumConds = [];
$sumParams = [];
if ($classId > 0) {
    $sumConds[] = "class_id = ?";
    $sumParams[] = $classId;
}
if ($q !== '') {
    $sumConds[] = "(roll_number LIKE ? OR full_name LIKE ?)";
    $sumParams[] = "%$q%";
    $sumParams[] = "%$q%";
}
$sumWhere = $sumConds ? 'WHERE ' . implode(' AND ', $sumConds) : '';
$stSum = $pdo->prepare("SELECT * FROM v_student_attendance_summary $sumWhere ORDER BY roll_number");
$stSum->execute($sumParams);
$summaryRows = $stSum->fetchAll();

// Date-wise records
$dateConds = ["a.attendance_date = ?"];
$dateParams = [$dateFilter];
if ($classId > 0) {
    $dateConds[] = "s.class_id = ?";
    $dateParams[] = $classId;
}
$stDate = $pdo->prepare(
    "SELECT a.*, s.roll_number, CONCAT(s.first_name,' ',COALESCE(s.last_name,'')) AS student_name, cl.class_name, sec.section_name
     FROM attendance a
     JOIN students s ON s.id = a.student_id
     LEFT JOIN classes cl ON cl.id = s.class_id
     LEFT JOIN sections sec ON sec.id = s.section_id
     WHERE " . implode(' AND ', $dateConds) . "
     ORDER BY s.roll_number"
);
$stDate->execute($dateParams);
$dateRows = $stDate->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Attendance Reports &amp; Analytics</h4>
        <small class="text-muted">Student-wise attendance percentages and date-wise register</small>
    </div>
    <div class="btn-group">
        <a href="mark.php" class="btn btn-outline-primary btn-sm">Mark Attendance</a>
        <a href="report.php" class="btn btn-navy btn-sm">Attendance Reports &amp; %</a>
    </div>
</div>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?= $viewMode === 'summary' ? 'active fw-semibold' : '' ?>" href="?mode=summary&class_id=<?= $classId ?>">Student-wise Summary (%)</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $viewMode === 'datewise' ? 'active fw-semibold' : '' ?>" href="?mode=datewise&class_id=<?= $classId ?>&date=<?= e($dateFilter) ?>">Date-wise Register</a>
    </li>
</ul>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <input type="hidden" name="mode" value="<?= e($viewMode) ?>">
            <?php if ($viewMode === 'summary'): ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Search Student</label>
                    <input name="q" class="form-control" value="<?= e($q) ?>" placeholder="Roll no or student name">
                </div>
            <?php else: ?>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Date</label>
                    <input type="date" name="date" class="form-control" value="<?= e($dateFilter) ?>">
                </div>
            <?php endif; ?>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Class</label>
                <select name="class_id" class="form-select">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $cl): ?>
                        <option value="<?= (int)$cl['id'] ?>" <?= $classId === (int)$cl['id'] ? 'selected' : '' ?>><?= e($cl['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-primary flex-fill">Apply Filter</button>
                <button type="button" onclick="window.print()" class="btn btn-outline-secondary"><i class="bi bi-printer"></i></button>
            </div>
        </form>
    </div>
</div>

<?php if ($viewMode === 'summary'): ?>
<div class="card">
    <div class="card-header">Student-wise Attendance Percentage (SQL View: <code>v_student_attendance_summary</code>)</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Roll No</th><th>Student</th><th>Class</th><th>Total Days</th><th>Present</th><th>Absent</th><th>Leave</th><th width="220">Attendance %</th></tr>
            </thead>
            <tbody>
            <?php foreach ($summaryRows as $r):
                $pct = (float)$r['attendance_percentage'];
                $bar = $pct >= 75 ? 'bg-success' : ($pct >= 60 ? 'bg-warning' : 'bg-danger');
            ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['roll_number']) ?></td>
                    <td><a href="../students/view.php?id=<?= (int)$r['student_id'] ?>" class="text-decoration-none fw-semibold"><?= e($r['full_name']) ?></a></td>
                    <td><?= e($r['class_name'] ?? '-') ?><?= $r['section_name'] ? ' - ' . e($r['section_name']) : '' ?></td>
                    <td><?= (int)$r['total_days'] ?></td>
                    <td class="text-success fw-semibold"><?= (int)$r['present_days'] ?></td>
                    <td class="text-danger fw-semibold"><?= (int)$r['absent_days'] ?></td>
                    <td class="text-warning fw-semibold"><?= (int)$r['leave_days'] ?></td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-fill" style="height:8px;">
                                <div class="progress-bar <?= $bar ?>" style="width: <?= min(100, $pct) ?>%"></div>
                            </div>
                            <span class="fw-bold small"><?= number_format($pct, 1) ?>%</span>
                        </div>
                    </td>
                </tr>
            <?php endforeach; if (!$summaryRows): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No student attendance records yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php else: ?>
<div class="card">
    <div class="card-header">Attendance Register for <?= e($dateFilter) ?></div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Roll No</th><th>Student</th><th>Class / Section</th><th>Status</th><th>Remarks</th></tr></thead>
            <tbody>
            <?php foreach ($dateRows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['roll_number']) ?></td>
                    <td class="fw-semibold"><?= e($r['student_name']) ?></td>
                    <td><?= e($r['class_name'] ?? '-') ?><?= $r['section_name'] ? ' - ' . e($r['section_name']) : '' ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td><?= e($r['remarks'] ?: '-') ?></td>
                </tr>
            <?php endforeach; if (!$dateRows): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No attendance marked on <?= e($dateFilter) ?>.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
