<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$examId = (int)($_GET['exam_id'] ?? $_POST['exam_id'] ?? 0);
$st = $pdo->prepare("SELECT e.*, cl.class_name FROM exams e LEFT JOIN classes cl ON cl.id = e.class_id WHERE e.id = ?");
$st->execute([$examId]);
$exam = $st->fetch();
if (!$exam) {
    flash('Examination not found.', 'danger');
    redirect('/admin/exams/list.php');
}

function sync_exam_total_marks(PDO $pdo, int $examId): void {
    $sum = (float)$pdo->query("SELECT COALESCE(SUM(max_marks), 0) FROM exam_subjects WHERE exam_id = " . (int)$examId)->fetchColumn();
    if ($sum > 0) {
        $pdo->prepare("UPDATE exams SET total_marks = ? WHERE id = ?")->execute([$sum, $examId]);
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_subject') {
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $subDate = trim($_POST['exam_date'] ?? '') ?: null;
        $maxMarks = (float)($_POST['max_marks'] ?? 100);
        $passMarks = (float)($_POST['pass_marks'] ?? 35);

        if ($subjectId <= 0) $errors[] = 'Please select a subject.';
        if ($maxMarks <= 0 || $passMarks < 0 || $passMarks > $maxMarks) {
            $errors[] = 'Invalid max/pass marks.';
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO exam_subjects (exam_id, subject_id, exam_date, max_marks, pass_marks) VALUES (?,?,?,?,?)")
                    ->execute([$examId, $subjectId, $subDate, $maxMarks, $passMarks]);
                sync_exam_total_marks($pdo, $examId);
                $pdo->commit();
                flash('Subject added to examination.');
                redirect('/admin/exams/subjects.php?exam_id=' . $examId);
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = $ex->getCode() == 23000 ? 'This subject is already part of this exam.' : $ex->getMessage();
            }
        }
    } elseif ($action === 'remove_subject') {
        $esId = (int)($_POST['id'] ?? 0);
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM exam_subjects WHERE id = ? AND exam_id = ?")->execute([$esId, $examId]);
        sync_exam_total_marks($pdo, $examId);
        $pdo->commit();
        flash('Subject removed from examination.');
        redirect('/admin/exams/subjects.php?exam_id=' . $examId);
    }
}

$allSubjects = $pdo->query("SELECT * FROM subjects ORDER BY subject_code")->fetchAll();
$stEs = $pdo->prepare(
    "SELECT es.*, s.subject_code, s.subject_name
     FROM exam_subjects es
     JOIN subjects s ON s.id = es.subject_id
     WHERE es.exam_id = ?
     ORDER BY s.subject_code"
);
$stEs->execute([$examId]);
$examSubjects = $stEs->fetchAll();

$title = 'Exam Subjects: ' . $exam['exam_name'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0"><?= e($exam['exam_name']) ?> &mdash; Subjects</h4>
        <small class="text-muted">Class: <?= e($exam['class_name'] ?? 'All Classes') ?> &middot; Total Marks: <?= e($exam['total_marks']) ?></small>
    </div>
    <div class="d-flex gap-2">
        <a href="marks.php?exam_id=<?= $examId ?>" class="btn btn-primary btn-sm"><i class="bi bi-pencil-square me-1"></i>Enter Marks</a>
        <a href="list.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>All Exams</a>
    </div>
</div>

<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Attach Subject to Exam</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_subject">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <select name="subject_id" class="form-select" required>
                            <option value="">-- Select Subject --</option>
                            <?php foreach ($allSubjects as $sub): ?>
                                <option value="<?= (int)$sub['id'] ?>"><?= e($sub['subject_code']) ?> - <?= e($sub['subject_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Exam Date</label>
                        <input type="date" name="exam_date" class="form-control" value="<?= e($exam['exam_date'] ?? date('Y-m-d')) ?>">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Max Marks</label>
                            <input type="number" step="0.01" min="1" name="max_marks" class="form-control" value="100" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Pass Marks</label>
                            <input type="number" step="0.01" min="0" name="pass_marks" class="form-control" value="35" required>
                        </div>
                    </div>
                    <button class="btn btn-navy w-100">Add Subject</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Exam Subjects (<?= count($examSubjects) ?>)</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Code</th><th>Subject Name</th><th>Exam Date</th><th>Max Marks</th><th>Pass Marks</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($examSubjects as $es): ?>
                        <tr>
                            <td><span class="badge badge-soft-blue"><?= e($es['subject_code']) ?></span></td>
                            <td class="fw-semibold"><?= e($es['subject_name']) ?></td>
                            <td><?= e($es['exam_date'] ?: '-') ?></td>
                            <td><?= e($es['max_marks']) ?></td>
                            <td><?= e($es['pass_marks']) ?></td>
                            <td class="text-end">
                                <form method="post" onsubmit="return confirm('Remove this subject from exam?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove_subject">
                                    <input type="hidden" name="id" value="<?= (int)$es['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; if (!$examSubjects): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">No subjects attached yet. Add subjects on the left before entering marks.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
