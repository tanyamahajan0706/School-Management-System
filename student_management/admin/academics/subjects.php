<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Subjects & Class Mapping';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_subject') {
        $code = strtoupper(trim($_POST['subject_code'] ?? ''));
        $name = trim($_POST['subject_name'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        if ($code === '' || $name === '') $errors[] = 'Subject code and name are required.';
        if (!$errors) {
            try {
                $pdo->prepare("INSERT INTO subjects (subject_code, subject_name, description) VALUES (?,?,?)")
                    ->execute([$code, $name, $desc ?: null]);
                log_activity($pdo, 'Create', 'Academics', "Added subject $name ($code)");
                flash("Subject '$name' added.");
                redirect('/admin/academics/subjects.php');
            } catch (PDOException $ex) {
                $errors[] = $ex->getCode() == 23000 ? 'Subject code already exists.' : $ex->getMessage();
            }
        }
    } elseif ($action === 'delete_subject') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM subjects WHERE id = ?")->execute([$id]);
            flash('Subject deleted.');
        } catch (PDOException $ex) {
            flash('Cannot delete subject assigned to classes or exams.', 'danger');
        }
        redirect('/admin/academics/subjects.php');
    } elseif ($action === 'assign_subject') {
        $classId = (int)($_POST['class_id'] ?? 0);
        $subjectId = (int)($_POST['subject_id'] ?? 0);
        $teacherId = ($_POST['teacher_id'] ?? '') !== '' ? (int)$_POST['teacher_id'] : null;
        $sessionId = ($_POST['session_id'] ?? '') !== '' ? (int)$_POST['session_id'] : null;
        $maxMarks = (float)($_POST['max_marks'] ?? 100);
        $passMarks = (float)($_POST['pass_marks'] ?? 35);

        if ($classId <= 0 || $subjectId <= 0) $errors[] = 'Class and Subject are required.';
        if ($maxMarks <= 0 || $passMarks < 0 || $passMarks > $maxMarks) {
            $errors[] = 'Pass marks must be between 0 and max marks.';
        }

        if (!$errors) {
            try {
                $pdo->prepare("INSERT INTO class_subjects (class_id, subject_id, teacher_id, session_id, max_marks, pass_marks) VALUES (?,?,?,?,?,?)")
                    ->execute([$classId, $subjectId, $teacherId, $sessionId, $maxMarks, $passMarks]);
                log_activity($pdo, 'Create', 'Academics', "Assigned subject #$subjectId to class #$classId");
                flash('Subject assigned to class successfully.');
                redirect('/admin/academics/subjects.php');
            } catch (PDOException $ex) {
                $errors[] = $ex->getCode() == 23000 ? 'This subject is already assigned to this class in the selected session.' : $ex->getMessage();
            }
        }
    } elseif ($action === 'remove_mapping') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM class_subjects WHERE id = ?")->execute([$id]);
        flash('Subject assignment removed.');
        redirect('/admin/academics/subjects.php');
    }
}

$subjects = $pdo->query("SELECT * FROM subjects ORDER BY subject_code")->fetchAll();
$classes = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();
$teachers = $pdo->query("SELECT id, employee_code, first_name, last_name FROM teachers WHERE status='Active' ORDER BY first_name")->fetchAll();
$sessions = $pdo->query("SELECT id, session_name, is_current FROM academic_sessions ORDER BY is_current DESC")->fetchAll();
$mappings = $pdo->query("SELECT * FROM v_class_subject_details ORDER BY class_name, subject_name")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Subjects &amp; Class Assignments</h4>
        <small class="text-muted">Maintain the subject catalog and map subjects &amp; teachers to classes (3NF)</small>
    </div>
</div>

<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header">Add Subject to Catalog</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_subject">
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Code *</label>
                            <input name="subject_code" class="form-control" placeholder="CS-301" required>
                        </div>
                        <div class="col-8">
                            <label class="form-label small fw-semibold">Subject Name *</label>
                            <input name="subject_name" class="form-control" placeholder="Software Engineering" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Description</label>
                        <input name="description" class="form-control" placeholder="Brief syllabus overview">
                    </div>
                    <button class="btn btn-navy w-100">Add Subject</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Subject Catalog</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Code</th><th>Subject</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($subjects as $sub): ?>
                        <tr>
                            <td><span class="badge badge-soft-blue"><?= e($sub['subject_code']) ?></span></td>
                            <td>
                                <div class="fw-semibold"><?= e($sub['subject_name']) ?></div>
                                <small class="text-muted"><?= e($sub['description'] ?: '') ?></small>
                            </td>
                            <td class="text-end">
                                <form method="post" onsubmit="return confirm('Delete subject?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_subject">
                                    <input type="hidden" name="id" value="<?= (int)$sub['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Assign Subject &amp; Teacher to Class</div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="assign_subject">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Class *</label>
                        <select name="class_id" class="form-select" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $cl): ?>
                                <option value="<?= (int)$cl['id'] ?>"><?= e($cl['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Subject *</label>
                        <select name="subject_id" class="form-select" required>
                            <option value="">-- Select Subject --</option>
                            <?php foreach ($subjects as $sub): ?>
                                <option value="<?= (int)$sub['id'] ?>"><?= e($sub['subject_code']) ?> - <?= e($sub['subject_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Teacher</label>
                        <select name="teacher_id" class="form-select">
                            <option value="">-- Optional --</option>
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?= (int)$t['id'] ?>"><?= e($t['first_name'] . ' ' . ($t['last_name'] ?? '')) ?> (<?= e($t['employee_code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Academic Session</label>
                        <select name="session_id" class="form-select">
                            <?php foreach ($sessions as $ses): ?>
                                <option value="<?= (int)$ses['id'] ?>" <?= $ses['is_current'] ? 'selected' : '' ?>><?= e($ses['session_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Max Marks</label>
                        <input type="number" step="0.01" name="max_marks" class="form-control" value="100" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Pass Marks</label>
                        <input type="number" step="0.01" name="pass_marks" class="form-control" value="35" required>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <button class="btn btn-primary w-100">Assign Subject</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Class-Subject-Teacher Matrix</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Class</th><th>Subject</th><th>Teacher</th><th>Marks</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($mappings as $m): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($m['class_name']) ?></td>
                            <td>
                                <div><?= e($m['subject_name']) ?></div>
                                <small class="text-muted"><?= e($m['subject_code']) ?> &middot; <?= e($m['session_name'] ?? '-') ?></small>
                            </td>
                            <td><?= e($m['teacher_name'] ?: 'Unassigned') ?></td>
                            <td><?= e($m['max_marks']) ?> / <?= e($m['pass_marks']) ?></td>
                            <td class="text-end">
                                <form method="post" onsubmit="return confirm('Remove this mapping?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="remove_mapping">
                                    <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; if (!$mappings): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No subject mappings yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
