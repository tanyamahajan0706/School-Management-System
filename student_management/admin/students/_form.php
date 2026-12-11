<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$fields = [
    'roll_number', 'admission_no', 'admission_date', 'first_name', 'last_name',
    'email', 'phone', 'gender', 'dob', 'address', 'guardian_name', 'guardian_phone',
    'course_id', 'class_id', 'section_id', 'session_id', 'status'
];
$s = array_fill_keys($fields, '');
$s['status'] = 'Active';
$s['admission_date'] = date('Y-m-d');

$currSess = get_current_session($pdo);
if ($currSess && !$id) {
    $s['session_id'] = (string)$currSess['id'];
}

if ($id) {
    $st = $pdo->prepare("SELECT * FROM students WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash('Student not found.', 'danger');
        redirect('/admin/students/list.php');
    }
    foreach ($fields as $f) {
        $s[$f] = $row[$f] ?? '';
    }
}

$courses = $pdo->query("SELECT id, course_name FROM courses ORDER BY course_name")->fetchAll();
$classes = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();
$sections = $pdo->query("SELECT id, class_id, section_name, room_number FROM sections ORDER BY section_name")->fetchAll();
$sessions = $pdo->query("SELECT id, session_name, is_current FROM academic_sessions ORDER BY is_current DESC, session_name DESC")->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($fields as $f) {
        $s[$f] = trim($_POST[$f] ?? '');
    }
    $portalPass = $_POST['portal_password'] ?? '';

    if ($s['roll_number'] === '' || strlen($s['roll_number']) > 30) $errors[] = 'Roll number is required (max 30 chars).';
    if ($s['first_name'] === '') $errors[] = 'First name is required.';
    if ($s['email'] !== '' && !filter_var($s['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
    if ($s['phone'] !== '' && !preg_match('/^[0-9+\- ]{7,15}$/', $s['phone'])) $errors[] = 'Invalid student phone number.';
    if ($s['guardian_phone'] !== '' && !preg_match('/^[0-9+\- ]{7,20}$/', $s['guardian_phone'])) $errors[] = 'Invalid guardian phone number.';
    if ($s['dob'] !== '' && !strtotime($s['dob'])) $errors[] = 'Invalid date of birth.';
    if ($s['admission_date'] !== '' && !strtotime($s['admission_date'])) $errors[] = 'Invalid admission date.';
    if (!in_array($s['status'], ['Active', 'Inactive', 'Graduated'], true)) $s['status'] = 'Active';
    if ($portalPass !== '' && strlen($portalPass) < 6) $errors[] = 'Portal password must be at least 6 characters.';

    // Verify section belongs to selected class if both chosen
    if ($s['class_id'] !== '' && $s['section_id'] !== '') {
        $chkSec = $pdo->prepare("SELECT COUNT(*) FROM sections WHERE id = ? AND class_id = ?");
        $chkSec->execute([(int)$s['section_id'], (int)$s['class_id']]);
        if ((int)$chkSec->fetchColumn() === 0) {
            $errors[] = 'Selected section does not belong to the selected class.';
        }
    }

    if (!$errors) {
        if ($s['admission_no'] === '') {
            $s['admission_no'] = 'ADM-' . date('Y') . '-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $s['roll_number']), 0, 8));
        }
        $v = array_map(fn($x) => $x === '' ? null : $x, $s);
        $params = [
            $v['roll_number'], $v['admission_no'], $v['admission_date'],
            $v['first_name'], $v['last_name'], $v['email'], $v['phone'],
            $v['gender'], $v['dob'], $v['address'],
            $v['guardian_name'], $v['guardian_phone'],
            $v['course_id'], $v['class_id'], $v['section_id'], $v['session_id'],
            $v['status'] ?? 'Active'
        ];
        try {
            if ($id) {
                $sql = "UPDATE students SET
                    roll_number=?, admission_no=?, admission_date=?, first_name=?, last_name=?,
                    email=?, phone=?, gender=?, dob=?, address=?, guardian_name=?, guardian_phone=?,
                    course_id=?, class_id=?, section_id=?, session_id=?, status=?";
                if ($portalPass !== '') {
                    $sql .= ", password_hash=?";
                    $params[] = password_hash($portalPass, PASSWORD_DEFAULT);
                }
                $sql .= " WHERE id=?";
                $params[] = $id;
                $pdo->prepare($sql)->execute($params);
                log_activity($pdo, 'Update', 'Students', "Updated student {$v['first_name']} ({$v['roll_number']})");
            } else {
                $hash = password_hash($portalPass !== '' ? $portalPass : 'student123', PASSWORD_DEFAULT);
                $params[] = $hash;
                $pdo->prepare(
                    "INSERT INTO students (
                        roll_number, admission_no, admission_date, first_name, last_name,
                        email, phone, gender, dob, address, guardian_name, guardian_phone,
                        course_id, class_id, section_id, session_id, status, password_hash
                    ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)"
                )->execute($params);
                log_activity($pdo, 'Create', 'Students', "Added new student {$v['first_name']} ({$v['roll_number']})");
            }
            flash($id ? 'Student updated successfully.' : 'Student added successfully.');
            redirect('/admin/students/list.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() == 23000) {
                $errors[] = 'Roll number or Admission number already exists.';
            } else {
                throw $ex;
            }
        }
    }
}

$title = $id ? 'Edit Student' : 'Add Student';
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0"><?= e($title) ?></h4>
    <a class="btn btn-outline-secondary btn-sm" href="list.php"><i class="bi bi-arrow-left me-1"></i>Back to Students</a>
</div>

<?php foreach ($errors as $er): ?>
    <div class="alert alert-danger py-2"><?= e($er) ?></div>
<?php endforeach; ?>

<form method="post" class="card">
    <div class="card-body">
        <?= csrf_field() ?>
        <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">Admission &amp; Academic Placement</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label fw-semibold">Roll Number *</label>
                <input name="roll_number" class="form-control" value="<?= e($s['roll_number']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Admission No</label>
                <input name="admission_no" class="form-control" placeholder="Auto if blank" value="<?= e($s['admission_no']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Admission Date</label>
                <input type="date" name="admission_date" class="form-control" value="<?= e($s['admission_date']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <?php foreach (['Active', 'Inactive', 'Graduated'] as $stOpt): ?>
                        <option <?= $s['status'] === $stOpt ? 'selected' : '' ?>><?= $stOpt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Academic Session</label>
                <select name="session_id" class="form-select">
                    <option value="">-- Select --</option>
                    <?php foreach ($sessions as $ses): ?>
                        <option value="<?= (int)$ses['id'] ?>" <?= (string)$s['session_id'] === (string)$ses['id'] ? 'selected' : '' ?>>
                            <?= e($ses['session_name']) ?><?= $ses['is_current'] ? ' (Current)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Course</label>
                <select name="course_id" class="form-select">
                    <option value="">-- Select --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= (string)$s['course_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['course_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Class</label>
                <select name="class_id" class="form-select" data-class-select>
                    <option value="">-- Select Class --</option>
                    <?php foreach ($classes as $cl): ?>
                        <option value="<?= (int)$cl['id'] ?>" <?= (string)$s['class_id'] === (string)$cl['id'] ? 'selected' : '' ?>><?= e($cl['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Section</label>
                <select name="section_id" class="form-select" data-section-select data-selected="<?= e($s['section_id']) ?>">
                    <option value="">-- Select Section --</option>
                    <?php foreach ($sections as $sec): ?>
                        <option value="<?= (int)$sec['id'] ?>" <?= (string)$s['section_id'] === (string)$sec['id'] ? 'selected' : '' ?>><?= e($sec['section_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <h6 class="fw-bold text-primary border-bottom pb-2 mb-3">Personal &amp; Contact Information</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label fw-semibold">First Name *</label>
                <input name="first_name" class="form-control" value="<?= e($s['first_name']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Last Name</label>
                <input name="last_name" class="form-control" value="<?= e($s['last_name']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Gender</label>
                <select name="gender" class="form-select">
                    <option value="">-- Select --</option>
                    <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                        <option <?= $s['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Date of Birth</label>
                <input type="date" name="dob" class="form-control" value="<?= e($s['dob']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($s['email']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Phone</label>
                <input name="phone" class="form-control" value="<?= e($s['phone']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Guardian Name</label>
                <input name="guardian_name" class="form-control" value="<?= e($s['guardian_name']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Guardian Phone</label>
                <input name="guardian_phone" class="form-control" value="<?= e($s['guardian_phone']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Student Portal Password <?= $id ? '<small class="text-muted">(leave blank to keep)</small>' : '<small class="text-muted">(default: student123)</small>' ?></label>
                <input type="password" name="portal_password" class="form-control" placeholder="<?= $id ? 'Enter new password to reset' : 'Optional (min 6 chars)' ?>">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Address</label>
                <textarea name="address" class="form-control" rows="2"><?= e($s['address']) ?></textarea>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button class="btn btn-navy"><i class="bi bi-check-lg me-1"></i>Save Student</button>
            <a class="btn btn-outline-secondary" href="list.php">Cancel</a>
        </div>
    </div>
</form>

<script>
window.SMS_SECTIONS = <?= json_encode($sections, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
