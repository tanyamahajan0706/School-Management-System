<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Fee Invoices & Assignment';

$categories = fee_categories();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'create_single') {
        $studentId = (int)($_POST['student_id'] ?? 0);
        $structureId = ($_POST['fee_structure_id'] ?? '') !== '' ? (int)$_POST['fee_structure_id'] : null;
        $sessionId = ($_POST['session_id'] ?? '') !== '' ? (int)$_POST['session_id'] : null;
        $feeCategory = trim($_POST['fee_category'] ?? 'Tuition Fee');
        $feeTitle = trim($_POST['title'] ?? '');
        $amount = round((float)($_POST['total_amount'] ?? 0), 2);
        $dueDate = trim($_POST['due_date'] ?? '') ?: null;

        if ($studentId <= 0) $errors[] = 'Please select a student.';
        if (!in_array($feeCategory, $categories, true)) $feeCategory = 'Tuition Fee';
        if ($feeTitle === '') $feeTitle = $feeCategory;
        if ($amount <= 0) $errors[] = 'Total fee amount must be greater than zero.';
        if ($dueDate !== null && !strtotime($dueDate)) $errors[] = 'Invalid due date.';

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $stIns = $pdo->prepare(
                    "INSERT INTO fee_invoices (student_id, fee_structure_id, session_id, title, fee_category, total_amount, paid_amount, due_date, status)
                     VALUES (?, ?, ?, ?, ?, ?, 0.00, ?, 'Pending')"
                );
                $stIns->execute([$studentId, $structureId, $sessionId, $feeTitle, $feeCategory, $amount, $dueDate]);
                $invId = (int)$pdo->lastInsertId();
                $invNo = 'INV-' . date('Y') . '-' . str_pad((string)$invId, 4, '0', STR_PAD_LEFT);
                $pdo->prepare("UPDATE fee_invoices SET invoice_no = ? WHERE id = ?")->execute([$invNo, $invId]);
                log_activity($pdo, 'Create', 'Fees', "Assigned fee invoice $invNo ($feeCategory: " . format_currency($amount) . ") to student #$studentId");
                $pdo->commit();
                flash("Fee invoice $invNo assigned successfully.");
                redirect('/admin/fees/invoices.php');
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = 'Failed to assign fee invoice: ' . $ex->getMessage();
            }
        }
    } elseif ($action === 'create_bulk') {
        $classId = (int)($_POST['class_id'] ?? 0);
        $structureId = (int)($_POST['fee_structure_id'] ?? 0);
        $sessionId = ($_POST['session_id'] ?? '') !== '' ? (int)$_POST['session_id'] : null;
        $feeCategory = trim($_POST['fee_category'] ?? 'Tuition Fee');
        $dueDate = trim($_POST['due_date'] ?? '') ?: null;
        if (!in_array($feeCategory, $categories, true)) $feeCategory = 'Tuition Fee';

        if ($classId <= 0 || $structureId <= 0) {
            $errors[] = 'Class and Fee Structure are required for bulk generation.';
        } else {
            $stFs = $pdo->prepare("SELECT *, (tuition_fee + exam_fee + library_fee + other_fee) AS total_fee FROM fee_structures WHERE id = ?");
            $stFs->execute([$structureId]);
            $fs = $stFs->fetch();
            $stStudents = $pdo->prepare("SELECT id FROM students WHERE class_id = ? AND status = 'Active'");
            $stStudents->execute([$classId]);
            $studs = $stStudents->fetchAll(PDO::FETCH_COLUMN);

            if (!$fs || !$studs) {
                $errors[] = 'No active students found in the selected class or invalid fee structure.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $stIns = $pdo->prepare(
                        "INSERT INTO fee_invoices (student_id, fee_structure_id, session_id, title, fee_category, total_amount, paid_amount, due_date, status)
                         VALUES (?, ?, ?, ?, ?, ?, 0.00, ?, 'Pending')"
                    );
                    $stUpd = $pdo->prepare("UPDATE fee_invoices SET invoice_no = ? WHERE id = ?");
                    foreach ($studs as $sid) {
                        $stIns->execute([(int)$sid, $structureId, $sessionId ?: $fs['session_id'], $fs['structure_name'], $feeCategory, $fs['total_fee'], $dueDate]);
                        $invId = (int)$pdo->lastInsertId();
                        $invNo = 'INV-' . date('Y') . '-' . str_pad((string)$invId, 4, '0', STR_PAD_LEFT);
                        $stUpd->execute([$invNo, $invId]);
                    }
                    log_activity($pdo, 'Create', 'Fees', "Bulk assigned " . count($studs) . " invoice(s) for class #$classId");
                    $pdo->commit();
                    flash("Assigned " . count($studs) . " fee invoice(s) in an atomic transaction.");
                    redirect('/admin/fees/invoices.php');
                } catch (Throwable $ex) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $errors[] = 'Bulk fee assignment rolled back: ' . $ex->getMessage();
                }
            }
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $stDel = $pdo->prepare("DELETE FROM fee_invoices WHERE id = ? AND paid_amount = 0");
            $stDel->execute([$id]);
            if ($stDel->rowCount() > 0) {
                log_activity($pdo, 'Delete', 'Fees', "Deleted unpaid fee invoice #$id");
                flash('Unpaid invoice deleted.');
            } else {
                flash('Cannot delete an invoice that already has payments.', 'danger');
            }
        } catch (PDOException $ex) {
            flash('Cannot delete invoice with payment records.', 'danger');
        }
        redirect('/admin/fees/invoices.php');
    }
}

$statusFilter = trim($_GET['status'] ?? '');
$studentFilter = (int)($_GET['student_id'] ?? 0);
$sessionFilter = (int)($_GET['session_id'] ?? 0);
$catFilter = trim($_GET['category'] ?? '');
$q = trim($_GET['q'] ?? '');

$conds = [];
$params = [];
if (in_array($statusFilter, ['Paid', 'Partial', 'Pending', 'Overdue'], true)) {
    $conds[] = "effective_status = ?";
    $params[] = $statusFilter;
}
if ($studentFilter > 0) {
    $conds[] = "student_id = ?";
    $params[] = $studentFilter;
}
if ($sessionFilter > 0) {
    $conds[] = "session_id = ?";
    $params[] = $sessionFilter;
}
if ($catFilter !== '') {
    $conds[] = "fee_category = ?";
    $params[] = $catFilter;
}
if ($q !== '') {
    $conds[] = "(invoice_no LIKE ? OR roll_number LIKE ? OR admission_no LIKE ? OR student_name LIKE ? OR title LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like, $like);
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$stInv = $pdo->prepare("SELECT * FROM v_fee_invoice_summary $where ORDER BY FIELD(effective_status,'Overdue','Pending','Partial','Paid'), id DESC");
$stInv->execute($params);
$invoices = $stInv->fetchAll();

// Exact live totals
$assignedTotal = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM fee_invoices")->fetchColumn();
$collectedTotal = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM fee_payments")->fetchColumn();
$pendingTotal = max(0.0, round($assignedTotal - $collectedTotal, 2));
$overdueCount = (int)$pdo->query("SELECT COUNT(*) FROM v_fee_invoice_summary WHERE effective_status = 'Overdue'")->fetchColumn();

$students = $pdo->query("SELECT id, roll_number, admission_no, full_name, class_name FROM v_student_directory WHERE status='Active' ORDER BY full_name")->fetchAll();
$classes = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();
$sessions = $pdo->query("SELECT id, session_name, is_current FROM academic_sessions ORDER BY is_current DESC, session_name DESC")->fetchAll();
$structures = $pdo->query("SELECT id, structure_name, (tuition_fee + exam_fee + library_fee + other_fee) AS total_fee FROM fee_structures ORDER BY id DESC")->fetchAll();
$currSess = get_current_session($pdo);

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Fee Management &amp; Invoices</h4>
        <small class="text-muted">Assign student fees, track automatic statuses (Paid / Partial / Pending / Overdue), and collect payments</small>
    </div>
    <div class="btn-group flex-wrap">
        <a href="invoices.php" class="btn btn-navy btn-sm">Invoices</a>
        <a href="payments.php" class="btn btn-outline-primary btn-sm">Payment History</a>
        <a href="statement.php" class="btn btn-outline-primary btn-sm">Student Statements</a>
        <a href="reports.php" class="btn btn-outline-primary btn-sm">Collection Reports</a>
        <a href="structures.php" class="btn btn-outline-primary btn-sm">Fee Structures</a>
    </div>
</div>

<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>

<!-- Summary Strip -->
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-lg-3"><div class="card kpi-card navy"><div class="card-body py-2"><small class="text-muted fw-semibold">Total Assigned Fees</small><div class="fs-4 fw-bold"><?= format_currency($assignedTotal) ?></div></div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card kpi-card teal"><div class="card-body py-2"><small class="text-muted fw-semibold">Total Payments Collected</small><div class="fs-4 fw-bold text-success"><?= format_currency($collectedTotal) ?></div></div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card kpi-card amber"><div class="card-body py-2"><small class="text-muted fw-semibold">Remaining Balance</small><div class="fs-4 fw-bold text-danger"><?= format_currency($pendingTotal) ?></div></div></div></div>
    <div class="col-sm-6 col-lg-3"><div class="card kpi-card rose"><div class="card-body py-2"><small class="text-muted fw-semibold">Overdue Invoices</small><div class="fs-4 fw-bold text-danger"><?= $overdueCount ?></div></div></div></div>
</div>

<div class="row g-3 mb-4">
    <!-- Assign Individual Fee Form -->
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-plus-circle me-2 text-primary"></i>Assign Fee to Individual Student</div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create_single">
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Quick Filter Student</label>
                        <input type="text" id="studentQuickSearch" class="form-control form-control-sm" placeholder="Type name, roll, or ADM no...">
                    </div>
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Select Student (Name / Admission No) *</label>
                        <select name="student_id" id="assignStudentSelect" class="form-select form-select-sm" required>
                            <option value="">-- Select Student --</option>
                            <?php foreach ($students as $st): ?>
                                <option value="<?= (int)$st['id'] ?>" <?= $studentFilter === (int)$st['id'] ? 'selected' : '' ?>>
                                    <?= e(($st['admission_no'] ?? 'NO-ADM') . ' — ' . $st['full_name'] . ' (Roll: ' . $st['roll_number'] . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Academic Session *</label>
                        <select name="session_id" class="form-select form-select-sm" required>
                            <?php foreach ($sessions as $ses): ?>
                                <option value="<?= (int)$ses['id'] ?>" <?= ($currSess && (int)$currSess['id'] === (int)$ses['id']) ? 'selected' : '' ?>>
                                    <?= e($ses['session_name']) ?><?= $ses['is_current'] ? ' (Current)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Fee Category *</label>
                        <select name="fee_category" id="singleCatSelect" class="form-select form-select-sm" required>
                            <?php foreach ($categories as $cat): ?>
                                <option><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Fee Structure Template</label>
                        <select name="fee_structure_id" id="singleFsSelect" class="form-select form-select-sm">
                            <option value="">-- Custom Amount --</option>
                            <?php foreach ($structures as $fs): ?>
                                <option value="<?= (int)$fs['id'] ?>" data-amount="<?= e($fs['total_fee']) ?>" data-title="<?= e($fs['structure_name']) ?>">
                                    <?= e($fs['structure_name']) ?> (<?= format_currency($fs['total_fee']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Fee Description / Title *</label>
                        <input name="title" id="singleInvTitle" class="form-control form-control-sm" value="Tuition Fee" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Total Fee Amount (₹) *</label>
                        <input type="number" step="0.01" min="1" name="total_amount" id="singleInvAmount" class="form-control form-control-sm" placeholder="20000.00" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Due Date *</label>
                        <input type="date" name="due_date" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+15 days')) ?>" required>
                    </div>
                    <div class="col-12 mt-2">
                        <button class="btn btn-navy btn-sm"><i class="bi bi-check-lg me-1"></i>Assign Fee Invoice</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bulk Class Invoice Form -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><i class="bi bi-layers me-2 text-primary"></i>Bulk Assign Fee by Class</div>
            <div class="card-body">
                <form method="post" class="row g-2">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="create_bulk">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Class *</label>
                        <select name="class_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Class --</option>
                            <?php foreach ($classes as $cl): ?>
                                <option value="<?= (int)$cl['id'] ?>"><?= e($cl['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Session</label>
                        <select name="session_id" class="form-select form-select-sm">
                            <?php foreach ($sessions as $ses): ?>
                                <option value="<?= (int)$ses['id'] ?>" <?= $ses['is_current'] ? 'selected' : '' ?>><?= e($ses['session_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Fee Structure *</label>
                        <select name="fee_structure_id" class="form-select form-select-sm" required>
                            <option value="">-- Select Structure --</option>
                            <?php foreach ($structures as $fs): ?>
                                <option value="<?= (int)$fs['id'] ?>"><?= e($fs['structure_name']) ?> (<?= format_currency($fs['total_fee']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="fee_category" class="form-select form-select-sm">
                            <?php foreach ($categories as $cat): ?>
                                <option><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Due Date</label>
                        <input type="date" name="due_date" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+15 days')) ?>">
                    </div>
                    <div class="col-md-6 d-flex align-items-end">
                        <button class="btn btn-primary btn-sm w-100"><i class="bi bi-layers me-1"></i>Assign to Class</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Filter & Assigned Fees Table -->
<div class="card">
    <div class="card-header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <span>All Assigned Fee Records (<?= count($invoices) ?>)</span>
            <div class="d-flex gap-1">
                <a href="invoices.php?status=Overdue" class="btn btn-sm btn-outline-danger">Overdue Only</a>
                <a href="invoices.php?status=Pending" class="btn btn-sm btn-outline-warning">Pending Only</a>
            </div>
        </div>
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <input name="q" class="form-control form-control-sm" value="<?= e($q) ?>" placeholder="Invoice, admission no, roll, student">
            </div>
            <div class="col-md-2">
                <select name="session_id" class="form-select form-select-sm">
                    <option value="">All Sessions</option>
                    <?php foreach ($sessions as $ses): ?>
                        <option value="<?= (int)$ses['id'] ?>" <?= $sessionFilter === (int)$ses['id'] ? 'selected' : '' ?>><?= e($ses['session_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="category" class="form-select form-select-sm">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option <?= $catFilter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <?php foreach (['Pending', 'Partial', 'Paid', 'Overdue'] as $stOpt): ?>
                        <option <?= $statusFilter === $stOpt ? 'selected' : '' ?>><?= $stOpt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-sm btn-primary flex-fill">Filter</button>
                <a href="invoices.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Student</th>
                    <th>Category &amp; Session</th>
                    <th>Total Fee</th>
                    <th>Paid</th>
                    <th>Balance</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td><span class="badge badge-soft-blue"><?= e($inv['invoice_no'] ?: ('#' . $inv['id'])) ?></span></td>
                    <td>
                        <div class="fw-semibold"><?= e($inv['student_name']) ?></div>
                        <small class="text-muted">Adm: <?= e($inv['admission_no'] ?? '-') ?> &middot; Roll: <?= e($inv['roll_number']) ?></small>
                    </td>
                    <td>
                        <div class="fw-semibold small"><?= e($inv['fee_category'] ?? 'Tuition Fee') ?></div>
                        <small class="text-muted"><?= e($inv['title']) ?> <?= $inv['session_name'] ? '&middot; ' . e($inv['session_name']) : '' ?></small>
                    </td>
                    <td class="fw-semibold"><?= format_currency($inv['total_amount']) ?></td>
                    <td class="text-success fw-semibold"><?= format_currency($inv['paid_amount']) ?></td>
                    <td class="text-danger fw-bold"><?= format_currency($inv['pending_amount']) ?></td>
                    <td><?= e($inv['due_date'] ?: '-') ?></td>
                    <td><?= status_badge($inv['effective_status']) ?></td>
                    <td>
                        <div class="d-flex gap-1">
                            <?php if ((float)$inv['pending_amount'] > 0): ?>
                                <a href="pay.php?invoice_id=<?= (int)$inv['id'] ?>" class="btn btn-sm btn-primary"><i class="bi bi-credit-card me-1"></i>Pay</a>
                            <?php else: ?>
                                <a href="payments.php?invoice_id=<?= (int)$inv['id'] ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-receipt me-1"></i>Receipts</a>
                            <?php endif; ?>
                            <a href="statement.php?student_id=<?= (int)$inv['student_id'] ?>" class="btn btn-sm btn-outline-secondary" title="Student Statement"><i class="bi bi-file-text"></i></a>
                            <?php if ((float)$inv['paid_amount'] == 0): ?>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this pending invoice?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$inv['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; if (!$invoices): ?>
                <tr><td colspan="9" class="text-center text-muted py-4">No fee records yet. Use the form above to assign fees to a student.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.getElementById('singleFsSelect')?.addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    if (opt && opt.dataset.amount) {
        document.getElementById('singleInvAmount').value = opt.dataset.amount;
        document.getElementById('singleInvTitle').value = opt.dataset.title;
    }
});
document.getElementById('singleCatSelect')?.addEventListener('change', function() {
    const fsSel = document.getElementById('singleFsSelect');
    if (!fsSel || !fsSel.value) {
        document.getElementById('singleInvTitle').value = this.value;
    }
});
document.getElementById('studentQuickSearch')?.addEventListener('input', function() {
    const q = this.value.trim().toLowerCase();
    const sel = document.getElementById('assignStudentSelect');
    if (!sel) return;
    Array.from(sel.options).forEach((opt, idx) => {
        if (idx === 0) return;
        opt.hidden = q !== '' && !opt.textContent.toLowerCase().includes(q);
    });
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
