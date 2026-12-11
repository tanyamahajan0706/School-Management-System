<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$examId = (int)($_GET['exam_id'] ?? 0);
$studentId = (int)($_GET['student_id'] ?? 0);

$stSummary = $pdo->prepare("SELECT * FROM v_exam_result_summary WHERE exam_id = ? AND student_id = ?");
$stSummary->execute([$examId, $studentId]);
$summary = $stSummary->fetch();

$stStudent = $pdo->prepare("SELECT * FROM v_student_directory WHERE id = ?");
$stStudent->execute([$studentId]);
$student = $stStudent->fetch();

if (!$summary || !$student) {
    flash('Report card not found.', 'danger');
    redirect('/admin/exams/list.php');
}

$stSubjects = $pdo->prepare(
    "SELECT s.subject_code, s.subject_name, es.max_marks, es.pass_marks, em.obtained_marks
     FROM exam_subjects es
     JOIN subjects s ON s.id = es.subject_id
     LEFT JOIN exam_marks em ON em.exam_id = es.exam_id AND em.subject_id = es.subject_id AND em.student_id = ?
     WHERE es.exam_id = ?
     ORDER BY s.subject_code"
);
$stSubjects->execute([$studentId, $examId]);
$subjectRows = $stSubjects->fetchAll();

$title = 'Report Card - ' . $student['full_name'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h4 class="fw-bold mb-0">Official Student Report Card</h4>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-navy btn-sm"><i class="bi bi-printer me-1"></i>Print Report Card</button>
        <a href="results.php?exam_id=<?= $examId ?>" class="btn btn-outline-secondary btn-sm">Back to Results</a>
    </div>
</div>

<div class="card mx-auto" style="max-width: 820px;">
    <div class="card-body p-4 p-md-5">
        <div class="text-center border-bottom pb-3 mb-4">
            <h4 class="fw-bold text-primary mb-1">EduCore School Management System</h4>
            <div class="fw-semibold text-uppercase small text-muted">Statement of Marks &amp; Academic Performance</div>
            <div class="badge badge-soft-blue mt-2 px-3 py-2"><?= e($summary['exam_name']) ?></div>
        </div>

        <div class="row g-3 mb-4 small">
            <div class="col-md-6">
                <div><strong>Student Name:</strong> <?= e($student['full_name']) ?></div>
                <div><strong>Roll Number:</strong> <?= e($student['roll_number']) ?></div>
                <div><strong>Admission No:</strong> <?= e($student['admission_no'] ?? '-') ?></div>
            </div>
            <div class="col-md-6 text-md-end">
                <div><strong>Class / Section:</strong> <?= e($student['class_name'] ?? '-') ?><?= $student['section_name'] ? ' - ' . e($student['section_name']) : '' ?></div>
                <div><strong>Course:</strong> <?= e($student['course_name'] ?? '-') ?></div>
                <div><strong>Exam Date:</strong> <?= e($summary['exam_date'] ?: '-') ?></div>
            </div>
        </div>

        <table class="table table-bordered mb-4">
            <thead>
                <tr><th>Code</th><th>Subject</th><th class="text-center">Max Marks</th><th class="text-center">Pass Marks</th><th class="text-center">Obtained</th><th class="text-center">Result</th></tr>
            </thead>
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
                <tr class="table-light">
                    <th colspan="2">Grand Total</th>
                    <th class="text-center"><?= e($summary['total_marks']) ?></th>
                    <th></th>
                    <th class="text-center text-primary fs-6"><?= e($summary['obtained_marks']) ?></th>
                    <th class="text-center"><?= status_badge($summary['status'] ?? ($summary['grade'] === 'F' ? 'Fail' : 'Pass')) ?></th>
                </tr>
            </tfoot>
        </table>

        <div class="row g-3 text-center p-3 rounded-3 mb-4" style="background: var(--sms-sky-50); border: 1px solid var(--sms-border);">
            <div class="col-4">
                <div class="small text-muted">Percentage</div>
                <div class="fs-4 fw-bold text-primary"><?= e($summary['percentage']) ?>%</div>
            </div>
            <div class="col-4">
                <div class="small text-muted">Grade</div>
                <div class="fs-4 fw-bold text-dark"><?= e($summary['grade']) ?></div>
            </div>
            <div class="col-4">
                <div class="small text-muted">Final Status</div>
                <div class="fs-5 mt-1"><?= status_badge($summary['status'] ?? ($summary['grade'] === 'F' ? 'Fail' : 'Pass')) ?></div>
            </div>
        </div>

        <div class="d-flex justify-content-between pt-3 border-top small text-muted">
            <span>Generated on <?= date('Y-m-d') ?></span>
            <span>Principal / Controller of Examinations</span>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
