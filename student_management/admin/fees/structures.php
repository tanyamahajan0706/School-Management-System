<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Fee Structures';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $name = trim($_POST['structure_name'] ?? '');
        $classId = ($_POST['class_id'] ?? '') !== '' ? (int)$_POST['class_id'] : null;
        $courseId = ($_POST['course_id'] ?? '') !== '' ? (int)$_POST['course_id'] : null;
        $sessionId = ($_POST['session_id'] ?? '') !== '' ? (int)$_POST['session_id'] : null;
        $tuition = (float)($_POST['tuition_fee'] ?? 0);
        $exam = (float)($_POST['exam_fee'] ?? 0);
        $library = (float)($_POST['library_fee'] ?? 0);
        $other = (float)($_POST['other_fee'] ?? 0);

        if ($name === '') $errors[] = 'Structure name is required.';
        if ($tuition < 0 || $exam < 0 || $library < 0 || $other < 0) $errors[] = 'Fee amounts cannot be negative.';
        if (($tuition + $exam + $library + $other) <= 0) $errors[] = 'Total fee must be greater than zero.';

        if (!$errors) {
            $pdo->prepare(
                "INSERT INTO fee_structures (structure_name, class_id, course_id, session_id, tuition_fee, exam_fee, library_fee, other_fee)
                 VALUES (?,?,?,?,?,?,?,?)"
            )->execute([$name, $classId, $courseId, $sessionId, $tuition, $exam, $library, $other]);
            log_activity($pdo, 'Create', 'Fees', "Created fee structure '$name'");
            flash("Fee structure '$name' created.");
            redirect('/admin/fees/structures.php');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM fee_structures WHERE id = ?")->execute([$id]);
        flash('Fee structure deleted.');
        redirect('/admin/fees/structures.php');
    }
}

$classes = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();
$courses = $pdo->query("SELECT id, course_name FROM courses ORDER BY course_name")->fetchAll();
$sessions = $pdo->query("SELECT id, session_name, is_current FROM academic_sessions ORDER BY is_current DESC")->fetchAll();
$rows = $pdo->query(
    "SELECT fs.*, (fs.tuition_fee + fs.exam_fee + fs.library_fee + fs.other_fee) AS total_fee,
            cl.class_name, c.course_name, sess.session_name
     FROM fee_structures fs
     LEFT JOIN classes cl ON cl.id = fs.class_id
     LEFT JOIN courses c ON c.id = fs.course_id
     LEFT JOIN academic_sessions sess ON sess.id = fs.session_id
     ORDER BY fs.id DESC"
)->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Fee Structures</h4>
        <small class="text-muted">Define standardized tuition, exam, library, and other fee components</small>
    </div>
    <div class="btn-group">
        <a href="invoices.php" class="btn btn-outline-primary btn-sm">Invoices</a>
        <a href="structures.php" class="btn btn-navy btn-sm">Fee Structures</a>
        <a href="payments.php" class="btn btn-outline-primary btn-sm">Payment History</a>
    </div>
</div>

<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Create Fee Structure</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Structure Title *</label>
                        <input name="structure_name" class="form-control" placeholder="e.g. BCA Annual Fee 2026-27" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Class</label>
                        <select name="class_id" class="form-select">
                            <option value="">-- Optional --</option>
                            <?php foreach ($classes as $cl): ?>
                                <option value="<?= (int)$cl['id'] ?>"><?= e($cl['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Course</label>
                        <select name="course_id" class="form-select">
                            <option value="">-- Optional --</option>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= e($c['course_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Session</label>
                        <select name="session_id" class="form-select">
                            <?php foreach ($sessions as $ses): ?>
                                <option value="<?= (int)$ses['id'] ?>" <?= $ses['is_current'] ? 'selected' : '' ?>><?= e($ses['session_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Tuition Fee</label>
                            <input type="number" step="0.01" min="0" name="tuition_fee" class="form-control" value="50000" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Exam Fee</label>
                            <input type="number" step="0.01" min="0" name="exam_fee" class="form-control" value="2000" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Library Fee</label>
                            <input type="number" step="0.01" min="0" name="library_fee" class="form-control" value="1500" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Other Fee</label>
                            <input type="number" step="0.01" min="0" name="other_fee" class="form-control" value="1500" required>
                        </div>
                    </div>
                    <button class="btn btn-navy w-100">Save Fee Structure</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Configured Fee Structures</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Title</th><th>Class / Course</th><th>Breakdown</th><th>Total</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($r['structure_name']) ?></div>
                                <small class="text-muted"><?= e($r['session_name'] ?? '-') ?></small>
                            </td>
                            <td>
                                <div><?= e($r['class_name'] ?? '-') ?></div>
                                <small class="text-muted"><?= e($r['course_name'] ?? '') ?></small>
                            </td>
                            <td class="small">
                                Tuition: <?= format_currency($r['tuition_fee']) ?><br>
                                Exam: <?= format_currency($r['exam_fee']) ?> &middot; Lib: <?= format_currency($r['library_fee']) ?> &middot; Other: <?= format_currency($r['other_fee']) ?>
                            </td>
                            <td class="fw-bold text-primary"><?= format_currency($r['total_fee']) ?></td>
                            <td>
                                <form method="post" onsubmit="return confirm('Delete this fee structure?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; if (!$rows): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">No fee structures created yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
