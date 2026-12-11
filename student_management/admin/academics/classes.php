<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Classes & Sections';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_class') {
        $name = trim($_POST['class_name'] ?? '');
        $code = strtoupper(trim($_POST['class_code'] ?? ''));
        $courseId = ($_POST['course_id'] ?? '') !== '' ? (int)$_POST['course_id'] : null;
        $sessionId = ($_POST['session_id'] ?? '') !== '' ? (int)$_POST['session_id'] : null;
        $capacity = (int)($_POST['capacity'] ?? 60);

        if ($name === '' || $code === '') $errors[] = 'Class name and code are required.';
        if ($capacity < 1) $errors[] = 'Capacity must be at least 1.';

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO classes (class_name, class_code, course_id, session_id, capacity) VALUES (?,?,?,?,?)")
                    ->execute([$name, $code, $courseId, $sessionId, $capacity]);
                $newClassId = (int)$pdo->lastInsertId();
                // Automatically create default Section A if requested
                if (!empty($_POST['create_default_section'])) {
                    $pdo->prepare("INSERT INTO sections (class_id, section_name, room_number) VALUES (?, 'A', ?)")
                        ->execute([$newClassId, 'R-' . (100 + $newClassId)]);
                }
                log_activity($pdo, 'Create', 'Academics', "Added class $name ($code)");
                $pdo->commit();
                flash("Class '$name' added.");
                redirect('/admin/academics/classes.php');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = $ex->getCode() == 23000 ? 'Class code already exists.' : $ex->getMessage();
            }
        }
    } elseif ($action === 'delete_class') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM classes WHERE id = ?")->execute([$id]);
            log_activity($pdo, 'Delete', 'Academics', "Deleted class ID #$id");
            flash('Class deleted.');
        } catch (PDOException $ex) {
            flash('Cannot delete class that still has sections, subjects, or students.', 'danger');
        }
        redirect('/admin/academics/classes.php');
    } elseif ($action === 'add_section') {
        $classId = (int)($_POST['class_id'] ?? 0);
        $secName = strtoupper(trim($_POST['section_name'] ?? ''));
        $room = trim($_POST['room_number'] ?? '');
        if ($classId <= 0 || $secName === '') {
            $errors[] = 'Class and section name are required.';
        } else {
            try {
                $pdo->prepare("INSERT INTO sections (class_id, section_name, room_number) VALUES (?,?,?)")
                    ->execute([$classId, $secName, $room ?: null]);
                log_activity($pdo, 'Create', 'Academics', "Added section $secName to class #$classId");
                flash("Section '$secName' added.");
                redirect('/admin/academics/classes.php');
            } catch (PDOException $ex) {
                $errors[] = $ex->getCode() == 23000 ? 'This section already exists for the selected class.' : $ex->getMessage();
            }
        }
    } elseif ($action === 'delete_section') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM sections WHERE id = ?")->execute([$id]);
            flash('Section deleted.');
        } catch (PDOException $ex) {
            flash('Cannot delete section assigned to students.', 'danger');
        }
        redirect('/admin/academics/classes.php');
    } elseif ($action === 'assign_student') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $classId = (int)($_POST['class_id'] ?? 0);
        $sectionId = ($_POST['section_id'] ?? '') !== '' ? (int)$_POST['section_id'] : null;
        if ($studentId > 0 && $classId > 0) {
            $pdo->prepare("UPDATE students SET class_id = ?, section_id = ? WHERE id = ?")
                ->execute([$classId, $sectionId, $studentId]);
            log_activity($pdo, 'Update', 'Academics', "Assigned student #$studentId to class #$classId");
            flash('Student class assignment updated.');
        }
        redirect('/admin/academics/classes.php');
    }
}

$courses = $pdo->query("SELECT id, course_name FROM courses ORDER BY course_name")->fetchAll();
$sessions = $pdo->query("SELECT id, session_name, is_current FROM academic_sessions ORDER BY is_current DESC, session_name DESC")->fetchAll();
$classes = $pdo->query(
    "SELECT cl.*, c.course_name, sess.session_name,
     (SELECT COUNT(*) FROM sections sec WHERE sec.class_id = cl.id) AS section_count,
     (SELECT COUNT(*) FROM students s WHERE s.class_id = cl.id) AS student_count,
     (SELECT COUNT(*) FROM class_subjects cs WHERE cs.class_id = cl.id) AS subject_count
     FROM classes cl
     LEFT JOIN courses c ON c.id = cl.course_id
     LEFT JOIN academic_sessions sess ON sess.id = cl.session_id
     ORDER BY cl.class_name"
)->fetchAll();
$sections = $pdo->query(
    "SELECT sec.*, cl.class_name,
     (SELECT COUNT(*) FROM students s WHERE s.section_id = sec.id) AS student_count
     FROM sections sec
     JOIN classes cl ON cl.id = sec.class_id
     ORDER BY cl.class_name, sec.section_name"
)->fetchAll();
$studentsList = $pdo->query("SELECT id, roll_number, full_name, class_name, section_name FROM v_student_directory ORDER BY roll_number")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Classes, Sections &amp; Student Placement</h4>
        <small class="text-muted">Organize classes, classroom sections, and assign students</small>
    </div>
</div>

<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>

<div class="row g-3 mb-4">
    <!-- Add Class -->
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Add New Class</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_class">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Class Name *</label>
                        <input name="class_name" class="form-control" placeholder="e.g. Grade 10 or BCA - Year 2" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Class Code *</label>
                            <input name="class_code" class="form-control" placeholder="e.g. BCA-Y2" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Capacity</label>
                            <input type="number" name="capacity" class="form-control" value="60" min="1">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Linked Course</label>
                        <select name="course_id" class="form-select">
                            <option value="">-- Optional --</option>
                            <?php foreach ($courses as $c): ?>
                                <option value="<?= (int)$c['id'] ?>"><?= e($c['course_name']) ?></option>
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
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="create_default_section" id="defSec" checked>
                        <label class="form-check-label small" for="defSec">Auto-create Section A</label>
                    </div>
                    <button class="btn btn-navy w-100">Add Class</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Quick Assign Student to Class</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="assign_student">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Student *</label>
                        <select name="student_id" class="form-select" required>
                            <option value="">-- Select Student --</option>
                            <?php foreach ($studentsList as $st): ?>
                                <option value="<?= (int)$st['id'] ?>">
                                    <?= e($st['roll_number']) ?> - <?= e($st['full_name']) ?> (<?= e($st['class_name'] ?? 'None') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Class *</label>
                        <select name="class_id" class="form-select" data-class-select required>
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $cl): ?>
                                <option value="<?= (int)$cl['id'] ?>"><?= e($cl['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Section</label>
                        <select name="section_id" class="form-select" data-section-select>
                            <option value="">-- Select Section --</option>
                        </select>
                    </div>
                    <button class="btn btn-primary w-100">Assign Student</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Classes Table & Sections -->
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header">All Classes</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Code</th><th>Class Name</th><th>Course / Session</th><th>Sections</th><th>Students</th><th>Subjects</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($classes as $cl): ?>
                        <tr>
                            <td><span class="badge badge-soft-blue"><?= e($cl['class_code']) ?></span></td>
                            <td class="fw-semibold"><?= e($cl['class_name']) ?></td>
                            <td>
                                <div class="small"><?= e($cl['course_name'] ?: '-') ?></div>
                                <small class="text-muted"><?= e($cl['session_name'] ?: '') ?></small>
                            </td>
                            <td><?= (int)$cl['section_count'] ?></td>
                            <td><?= (int)$cl['student_count'] ?> / <?= (int)$cl['capacity'] ?></td>
                            <td><?= (int)$cl['subject_count'] ?></td>
                            <td>
                                <form method="post" onsubmit="return confirm('Delete this class?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_class">
                                    <input type="hidden" name="id" value="<?= (int)$cl['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Sections</span>
            </div>
            <div class="card-body border-bottom bg-light">
                <form method="post" class="row g-2 align-items-end">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_section">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Class *</label>
                        <select name="class_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $cl): ?>
                                <option value="<?= (int)$cl['id'] ?>"><?= e($cl['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Section Name *</label>
                        <input name="section_name" class="form-control form-control-sm" placeholder="e.g. A, B" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label small fw-semibold">Room No</label>
                        <input name="room_number" class="form-control form-control-sm" placeholder="R-102">
                    </div>
                    <div class="col-md-2">
                        <button class="btn btn-sm btn-navy w-100">Add Section</button>
                    </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Class</th><th>Section</th><th>Room</th><th>Students</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($sections as $sec): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($sec['class_name']) ?></td>
                            <td><span class="badge bg-primary-subtle text-primary">Section <?= e($sec['section_name']) ?></span></td>
                            <td><?= e($sec['room_number'] ?: '-') ?></td>
                            <td><?= (int)$sec['student_count'] ?></td>
                            <td class="text-end">
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this section?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_section">
                                    <input type="hidden" name="id" value="<?= (int)$sec['id'] ?>">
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
</div>

<script>
window.SMS_SECTIONS = <?= json_encode($sections, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
