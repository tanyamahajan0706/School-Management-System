<?php
require_once __DIR__ . '/../includes/student_auth_check.php';
$title = 'My Exam Results';
$sid = (int)$currentStudent['id'];

$stRes = $pdo->prepare("SELECT * FROM v_exam_result_summary WHERE student_id = ? ORDER BY exam_date DESC, id DESC");
$stRes->execute([$sid]);
$results = $stRes->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <div class="card-header">Published Examination Results</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Examination</th><th>Date</th><th>Obtained / Total</th><th>Percentage</th><th>Grade</th><th>Status</th><th>Report Card</th></tr></thead>
            <tbody>
            <?php foreach ($results as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['exam_name']) ?></td>
                    <td><?= e($r['exam_date'] ?: '-') ?></td>
                    <td><?= e($r['obtained_marks']) ?> / <?= e($r['total_marks']) ?></td>
                    <td class="fw-semibold"><?= e($r['percentage']) ?>%</td>
                    <td><span class="badge badge-soft-blue fs-6"><?= e($r['grade']) ?></span></td>
                    <td><?= status_badge($r['status'] ?? ($r['grade'] === 'F' ? 'Fail' : 'Pass')) ?></td>
                    <td><a href="report_card.php?exam_id=<?= (int)$r['exam_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-file-earmark-text me-1"></i>View Marksheet</a></td>
                </tr>
            <?php endforeach; if (!$results): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No examination results published for your account yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
