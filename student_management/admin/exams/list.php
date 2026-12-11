<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Examinations';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['exam_name'] ?? '');
        $examDate = trim($_POST['exam_date'] ?? '') ?: null;
        $classId = ($_POST['class_id'] ?? '') !== '' ? (int)$_POST['class_id'] : null;
        $sessionId = ($_POST['session_id'] ?? '') !== '' ? (int)$_POST['session_id'] : null;
        $totalMarks = (float)($_POST['total_marks'] ?? 100);
        $passingPct = (float)($_POST['passing_percentage'] ?? 35);
        $desc = trim($_POST['description'] ?? '') ?: null;
        $autoSubjects = !empty($_POST['auto_import_subjects']);

        if ($name === '') $errors[] = 'Exam name is required.';
        if ($totalMarks <= 0) $errors[] = 'Total marks must be greater than zero.';
        if ($passingPct < 0 || $passingPct > 100) $errors[] = 'Passing percentage must be between 0 and 100.';

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare(
                    "INSERT INTO exams (exam_name, exam_date, class_id, session_id, total_marks, passing_percentage, description)
                     VALUES (?,?,?,?,?,?,?)"
                )->execute([$name, $examDate, $classId, $sessionId, $totalMarks, $passingPct, $desc]);
                $examId = (int)$pdo->lastInsertId();

                if ($autoSubjects && $classId) {
                    $stMap = $pdo->prepare("SELECT subject_id, max_marks, pass_marks FROM class_subjects WHERE class_id = ?");
                    $stMap->execute([$classId]);
                    $mapped = $stMap->fetchAll();
                    if ($mapped) {
                        $stInsSub = $pdo->prepare("INSERT IGNORE INTO exam_subjects (exam_id, subject_id, exam_date, max_marks, pass_marks) VALUES (?,?,?,?,?)");
                        $sumMax = 0;
                        foreach ($mapped as $m) {
                            $stInsSub->execute([$examId, $m['subject_id'], $examDate, $m['max_marks'], $m['pass_marks']]);
                            $sumMax += (float)$m['max_marks'];
                        }
                        if ($sumMax > 0) {
                            $pdo->prepare("UPDATE exams SET total_marks = ? WHERE id = ?")->execute([$sumMax, $examId]);
                        }
                    }
                }

                log_activity($pdo, 'Create', 'Exams', "Created examination '$name'");
                $pdo->commit();
                flash("Examination '$name' created.");
                redirect('/admin/exams/subjects.php?exam_id=' . $examId);
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = $ex->getMessage();
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM exams WHERE id = ?")->execute([$id]);
            log_activity($pdo, 'Delete', 'Exams', "Deleted exam #$id");
            flash('Examination deleted.');
        } catch (PDOException $ex) {
            flash('Cannot delete exam that already has published results.', 'danger');
        }
        redirect('/admin/exams/list.php');
    }
}

$classes = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();
$sessions = $pdo->query("SELECT id, session_name, is_current FROM academic_sessions ORDER BY is_current DESC")->fetchAll();
$exams = $pdo->query(
    "SELECT e.*, cl.class_name, sess.session_name,
            (SELECT COUNT(*) FROM exam_subjects es WHERE es.exam_id = e.id) AS subject_count,
            (SELECT COUNT(*) FROM results r WHERE r.exam_id = e.id) AS result_count
     FROM exams e
     LEFT JOIN classes cl ON cl.id = e.class_id
     LEFT JOIN academic_sessions sess ON sess.id = e.session_id
     ORDER BY e.id DESC"
)->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Examinations &amp; Results</h4>
        <small class="text-muted">Create exams, configure subjects, enter marks, and publish report cards</small>
    </div>
</div>

<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Create Examination</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Exam Name *</label>
                        <input name="exam_name" class="form-control" placeholder="e.g. Mid-Term Exam 2026" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Class (Optional)</label>
                        <select name="class_id" class="form-select">
                            <option value="">-- All Classes --</option>
                            <?php foreach ($classes as $cl): ?>
                                <option value="<?= (int)$cl['id'] ?>"><?= e($cl['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Academic Session</label>
                        <select name="session_id" class="form-select">
                            <?php foreach ($sessions as $ses): ?>
                                <option value="<?= (int)$ses['id'] ?>" <?= $ses['is_current'] ? 'selected' : '' ?>><?= e($ses['session_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Start Date</label>
                            <input type="date" name="exam_date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Passing %</label>
                            <input type="number" step="0.01" min="0" max="100" name="passing_percentage" class="form-control" value="35">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Default Total Marks</label>
                        <input type="number" step="0.01" min="1" name="total_marks" class="form-control" value="200">
                        <div class="form-text">Auto-updates when exam subjects are added.</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Description</label>
                        <input name="description" class="form-control" placeholder="Optional exam notes">
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="auto_import_subjects" id="autoSub" checked>
                        <label class="form-check-label small" for="autoSub">Auto-import class subjects if class is selected</label>
                    </div>
                    <button class="btn btn-navy w-100">Create Exam</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Scheduled Examinations</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Exam</th><th>Class / Session</th><th>Date</th><th>Total Marks</th><th>Subjects</th><th>Results</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($exams as $ex): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($ex['exam_name']) ?></div>
                                <small class="text-muted">Pass: <?= e($ex['passing_percentage']) ?>%</small>
                            </td>
                            <td>
                                <div><?= e($ex['class_name'] ?? 'All Classes') ?></div>
                                <small class="text-muted"><?= e($ex['session_name'] ?? '-') ?></small>
                            </td>
                            <td><?= e($ex['exam_date'] ?: '-') ?></td>
                            <td class="fw-semibold"><?= e($ex['total_marks']) ?></td>
                            <td><span class="badge badge-soft-blue"><?= (int)$ex['subject_count'] ?></span></td>
                            <td><span class="badge bg-light text-dark border"><?= (int)$ex['result_count'] ?></span></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="subjects.php?exam_id=<?= (int)$ex['id'] ?>" class="btn btn-sm btn-outline-primary" title="Subjects"><i class="bi bi-book"></i> Subjects</a>
                                    <a href="marks.php?exam_id=<?= (int)$ex['id'] ?>" class="btn btn-sm btn-primary" title="Enter Marks"><i class="bi bi-pencil-square"></i> Marks</a>
                                    <a href="results.php?exam_id=<?= (int)$ex['id'] ?>" class="btn btn-sm btn-outline-success" title="Results"><i class="bi bi-trophy"></i></a>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this examination?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$ex['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; if (!$exams): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">No examinations created yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
