<?php
require_once __DIR__ . '/../includes/student_auth_check.php';
$sid = (int)$currentStudent['id'];
$examId = (int)($_GET['exam_id'] ?? 0);

$stSum = $pdo->prepare("SELECT * FROM v_exam_result_summary WHERE exam_id = ? AND student_id = ?");
$stSum->execute([$examId, $sid]);
$summary = $stSum->fetch();

if (!$summary) {
    flash('Report card not found.', 'danger');
    redirect('/student/results.php');
}

$stSub = $pdo->prepare(
    "SELECT s.subject_code, s.subject_name, es.max_marks, es.pass_marks, em.obtained_marks
     FROM exam_subjects es
     JOIN subjects s ON s.id = es.subject_id
     LEFT JOIN exam_marks em ON em.exam_id = es.exam_id AND em.subject_id = es.subject_id AND em.student_id = ?
     WHERE es.exam_id = ?
     ORDER BY s.subject_code"
);
$stSub->execute([$sid, $examId]);
$subjectRows = $stSub->fetchAll();

$title = 'My Report Card';
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h4 class="fw-bold mb-0">My Marksheet</h4>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-navy btn-sm"><i class="bi bi-printer me-1"></i>Print</button>
        <a href="results.php" class="btn btn-outline-secondary btn-sm">Back to Results</a>
    </div>
</div>

<div class="card mx-auto" style="max-width: 820px;">
    <div class="card-body p-4 p-md-5">
        <div class="text-center border-bottom pb-3 mb-4">
            <h4 class="fw-bold text-primary mb-1">EduCore School Management System</h4>
            <div class="small text-muted">Statement of Marks</div>
            <div class="badge badge-soft-blue mt-2 px-3 py-2"><?= e($summary['exam_name']) ?></div>
        </div>
        <div class="row mb-3 small">
            <div class="col-sm-6">
                <div><strong>Name:</strong> <?= e($currentStudent['full_name']) ?></div>
                <div><strong>Roll No:</strong> <?= e($currentStudent['roll_number']) ?></div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div><strong>Class:</strong> <?= e($currentStudent['class_name'] ?? '-') ?></div>
                <div><strong>Course:</strong> <?= e($currentStudent['course_name'] ?? '-') ?></div>
            </div>
        </div>
        <table class="table table-bordered mb-3">
            <thead><tr><th>Code</th><th>Subject</th><th class="text-center">Max</th><th class="text-center">Pass</th><th class="text-center">Obtained</th><th class="text-center">Status</th></tr></thead>
            <tbody>
            <?php foreach ($subjectRows as $sr):
                $obt = $sr['obtained_marks'];
                $subPass = $obt !== null && (float)$obt >= (float)$sr['pass_marks'];
            ?>
                <tr>
                    <td><?= e($sr['subject_code']) ?></td>
                    <td class="fw-semibold"><?= e($sr['subject_name']) ?></td>
                    <td class="text-center"><?= e($sr['max_marks']) ?></td>
                    <td class="text-center"><?= e($sr['pass_marks']) ?></td>
                    <td class="text-center fw-bold"><?= $obt !== null ? e($obt) : '-' ?></td>
                    <td class="text-center"><?= $obt !== null ? status_badge($subPass ? 'Pass' : 'Fail') : '-' ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2">Total</th>
                    <th class="text-center"><?= e($summary['total_marks']) ?></th>
                    <th></th>
                    <th class="text-center text-primary"><?= e($summary['obtained_marks']) ?> (<?= e($summary['percentage']) ?>%)</th>
                    <th class="text-center">Grade <?= e($summary['grade']) ?> &middot; <?= status_badge($summary['status'] ?? 'Pass') ?></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
