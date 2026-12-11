<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$examId = (int)($_GET['exam_id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM exams WHERE id = ?");
$st->execute([$examId]);
$exam = $st->fetch();
if (!$exam) {
    flash('Examination not found.', 'danger');
    redirect('/admin/exams/list.php');
}

$stRes = $pdo->prepare("SELECT * FROM v_exam_result_summary WHERE exam_id = ? ORDER BY percentage DESC, student_name ASC");
$stRes->execute([$examId]);
$results = $stRes->fetchAll();

$passCount = count(array_filter($results, fn($r) => ($r['status'] ?? '') === 'Pass'));
$failCount = count($results) - $passCount;
$avgPct = count($results) ? round(array_sum(array_column($results, 'percentage')) / count($results), 2) : 0;

$title = 'Results: ' . $exam['exam_name'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Exam Results &mdash; <?= e($exam['exam_name']) ?></h4>
        <small class="text-muted">View: <code>v_exam_result_summary</code> &middot; Total Marks: <?= e($exam['total_marks']) ?></small>
    </div>
    <div class="d-flex gap-2">
        <a href="marks.php?exam_id=<?= $examId ?>" class="btn btn-primary btn-sm"><i class="bi bi-pencil-square me-1"></i>Update Marks</a>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer me-1"></i>Print</button>
        <a href="list.php" class="btn btn-outline-secondary btn-sm">All Exams</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card kpi-card navy"><div class="card-body py-2"><small class="text-muted">Students Evaluated</small><div class="fs-4 fw-bold"><?= count($results) ?></div></div></div></div>
    <div class="col-md-3"><div class="card kpi-card teal"><div class="card-body py-2"><small class="text-muted">Passed</small><div class="fs-4 fw-bold text-success"><?= $passCount ?></div></div></div></div>
    <div class="col-md-3"><div class="card kpi-card rose"><div class="card-body py-2"><small class="text-muted">Failed</small><div class="fs-4 fw-bold text-danger"><?= $failCount ?></div></div></div></div>
    <div class="col-md-3"><div class="card kpi-card sky"><div class="card-body py-2"><small class="text-muted">Average %</small><div class="fs-4 fw-bold text-primary"><?= $avgPct ?>%</div></div></div></div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Rank</th><th>Roll No</th><th>Student Name</th><th>Obtained / Total</th><th>Percentage</th><th>Grade</th><th>Status</th><th class="no-print">Report Card</th></tr></thead>
            <tbody>
            <?php $rank = 1; foreach ($results as $r): ?>
                <tr>
                    <td class="fw-bold">#<?= $rank++ ?></td>
                    <td><?= e($r['roll_number']) ?></td>
                    <td class="fw-semibold"><?= e($r['student_name']) ?></td>
                    <td><?= e($r['obtained_marks']) ?> / <?= e($r['total_marks']) ?></td>
                    <td class="fw-semibold"><?= e($r['percentage']) ?>%</td>
                    <td><span class="badge badge-soft-blue fs-6"><?= e($r['grade']) ?></span></td>
                    <td><?= status_badge($r['status'] ?? ($r['grade'] === 'F' ? 'Fail' : 'Pass')) ?></td>
                    <td class="no-print">
                        <a href="report_card.php?exam_id=<?= $examId ?>&student_id=<?= (int)$r['student_id'] ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-file-earmark-text me-1"></i>Report Card
                        </a>
                    </td>
                </tr>
            <?php endforeach; if (!$results): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No marks entered yet for this exam.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
