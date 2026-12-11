<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$fields = [
    'employee_code', 'first_name', 'last_name', 'email', 'phone', 'gender',
    'qualification', 'specialization', 'joining_date', 'salary', 'address', 'status'
];
$t = array_fill_keys($fields, '');
$t['status'] = 'Active';
$t['salary'] = '0.00';

if ($id) {
    $st = $pdo->prepare("SELECT * FROM teachers WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        flash('Teacher not found.', 'danger');
        redirect('/admin/teachers/list.php');
    }
    foreach ($fields as $f) {
        $t[$f] = $row[$f] ?? '';
    }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($fields as $f) {
        $t[$f] = trim($_POST[$f] ?? '');
    }

    if ($t['employee_code'] === '') $errors[] = 'Employee code is required.';
    if ($t['first_name'] === '') $errors[] = 'First name is required.';
    if ($t['email'] === '' || !filter_var($t['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
    if ($t['phone'] !== '' && !preg_match('/^[0-9+\- ]{7,20}$/', $t['phone'])) $errors[] = 'Invalid phone number.';
    if ($t['salary'] === '') $t['salary'] = '0';
    if (!is_numeric($t['salary']) || (float)$t['salary'] < 0) $errors[] = 'Salary must be a non-negative number.';
    if ($t['joining_date'] !== '' && !strtotime($t['joining_date'])) $errors[] = 'Invalid joining date.';
    if (!in_array($t['status'], ['Active', 'On Leave', 'Inactive'], true)) $t['status'] = 'Active';

    if (!$errors) {
        $v = array_map(fn($x) => $x === '' ? null : $x, $t);
        $params = [
            $v['employee_code'], $v['first_name'], $v['last_name'], $v['email'],
            $v['phone'], $v['gender'], $v['qualification'], $v['specialization'],
            $v['joining_date'], $v['salary'] ?? 0, $v['address'], $v['status'] ?? 'Active'
        ];
        try {
            if ($id) {
                $pdo->prepare(
                    "UPDATE teachers SET employee_code=?, first_name=?, last_name=?, email=?, phone=?, gender=?,
                     qualification=?, specialization=?, joining_date=?, salary=?, address=?, status=? WHERE id=?"
                )->execute([...$params, $id]);
                log_activity($pdo, 'Update', 'Teachers', "Updated teacher {$v['first_name']} ({$v['employee_code']})");
            } else {
                $pdo->prepare(
                    "INSERT INTO teachers (employee_code, first_name, last_name, email, phone, gender, qualification, specialization, joining_date, salary, address, status)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?)"
                )->execute($params);
                log_activity($pdo, 'Create', 'Teachers', "Added teacher {$v['first_name']} ({$v['employee_code']})");
            }
            flash($id ? 'Teacher profile updated.' : 'Teacher added successfully.');
            redirect('/admin/teachers/list.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() == 23000) {
                $errors[] = 'Employee code or email already exists.';
            } else {
                throw $ex;
            }
        }
    }
}

$title = $id ? 'Edit Teacher' : 'Add Teacher';
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="fw-bold mb-0"><?= e($title) ?></h4>
    <a class="btn btn-outline-secondary btn-sm" href="list.php"><i class="bi bi-arrow-left me-1"></i>Back</a>
</div>

<?php foreach ($errors as $er): ?>
    <div class="alert alert-danger py-2"><?= e($er) ?></div>
<?php endforeach; ?>

<form method="post" class="card">
    <div class="card-body">
        <?= csrf_field() ?>
        <div class="row g-3">
            <div class="col-md-3">
                <label class="form-label fw-semibold">Employee Code *</label>
                <input name="employee_code" class="form-control" placeholder="e.g. TCH-104" value="<?= e($t['employee_code']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">First Name *</label>
                <input name="first_name" class="form-control" value="<?= e($t['first_name']) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Last Name</label>
                <input name="last_name" class="form-control" value="<?= e($t['last_name']) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <?php foreach (['Active', 'On Leave', 'Inactive'] as $stOpt): ?>
                        <option <?= $t['status'] === $stOpt ? 'selected' : '' ?>><?= $stOpt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Email *</label>
                <input type="email" name="email" class="form-control" value="<?= e($t['email']) ?>" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Phone</label>
                <input name="phone" class="form-control" value="<?= e($t['phone']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Gender</label>
                <select name="gender" class="form-select">
                    <option value="">-- Select --</option>
                    <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                        <option <?= $t['gender'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Qualification</label>
                <input name="qualification" class="form-control" placeholder="e.g. M.Tech, Ph.D." value="<?= e($t['qualification']) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Specialization</label>
                <input name="specialization" class="form-control" placeholder="e.g. Computer Science" value="<?= e($t['specialization']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Joining Date</label>
                <input type="date" name="joining_date" class="form-control" value="<?= e($t['joining_date']) ?>">
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Salary</label>
                <input type="number" step="0.01" min="0" name="salary" class="form-control" value="<?= e($t['salary']) ?>">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Address</label>
                <textarea name="address" class="form-control" rows="2"><?= e($t['address']) ?></textarea>
            </div>
        </div>
        <div class="mt-3 d-flex gap-2">
            <button class="btn btn-navy"><i class="bi bi-check-lg me-1"></i>Save Teacher</button>
            <a class="btn btn-outline-secondary" href="list.php">Cancel</a>
        </div>
    </div>
</form>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
