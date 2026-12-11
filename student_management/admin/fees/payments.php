<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Payment History';

$q = trim($_GET['q'] ?? '');
$studentId = (int)($_GET['student_id'] ?? 0);
$method = trim($_GET['method'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$fromDate = trim($_GET['from_date'] ?? '');
$toDate = trim($_GET['to_date'] ?? '');
$invoiceFilter = (int)($_GET['invoice_id'] ?? 0);

$conds = [];
$params = [];
if ($q !== '') {
    $conds[] = "(fp.receipt_no LIKE ? OR fp.reference_no LIKE ? OR v.invoice_no LIKE ? OR v.roll_number LIKE ? OR v.admission_no LIKE ? OR v.student_name LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like, $like, $like);
}
if ($studentId > 0) {
    $conds[] = "v.student_id = ?";
    $params[] = $studentId;
}
if ($method !== '') {
    $conds[] = "fp.payment_method = ?";
    $params[] = $method;
}
if (in_array($statusFilter, ['Paid', 'Partial', 'Pending', 'Overdue'], true)) {
    $conds[] = "v.effective_status = ?";
    $params[] = $statusFilter;
}
if ($fromDate !== '' && strtotime($fromDate)) {
    $conds[] = "fp.payment_date >= ?";
    $params[] = $fromDate;
}
if ($toDate !== '' && strtotime($toDate)) {
    $conds[] = "fp.payment_date <= ?";
    $params[] = $toDate;
}
if ($invoiceFilter > 0) {
    $conds[] = "fp.invoice_id = ?";
    $params[] = $invoiceFilter;
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$st = $pdo->prepare(
    "SELECT fp.*, v.invoice_no, v.title AS invoice_title, v.fee_category, v.student_id,
            v.roll_number, v.admission_no, v.student_name, v.effective_status, v.pending_amount
     FROM fee_payments fp
     JOIN v_fee_invoice_summary v ON v.id = fp.invoice_id
     $where
     ORDER BY fp.payment_date DESC, fp.id DESC"
);
$st->execute($params);
$rows = $st->fetchAll();
$sum = array_sum(array_column($rows, 'amount'));

$students = $pdo->query("SELECT id, admission_no, roll_number, full_name FROM v_student_directory ORDER BY full_name")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Payment Transaction History</h4>
        <small class="text-muted">Search and filter committed fee receipts by student, date, method, and status</small>
    </div>
    <div class="btn-group flex-wrap">
        <a href="invoices.php" class="btn btn-outline-primary btn-sm">Invoices</a>
        <a href="payments.php" class="btn btn-navy btn-sm">Payment History</a>
        <a href="statement.php" class="btn btn-outline-primary btn-sm">Student Statements</a>
        <a href="reports.php" class="btn btn-outline-primary btn-sm">Collection Reports</a>
        <a href="structures.php" class="btn btn-outline-primary btn-sm">Fee Structures</a>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Search</label>
                <input name="q" class="form-control form-control-sm" value="<?= e($q) ?>" placeholder="Receipt, ref no, invoice, name">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Student</label>
                <select name="student_id" class="form-select form-select-sm">
                    <option value="">All Students</option>
                    <?php foreach ($students as $stRow): ?>
                        <option value="<?= (int)$stRow['id'] ?>" <?= $studentId === (int)$stRow['id'] ? 'selected' : '' ?>>
                            <?= e($stRow['full_name']) ?> (<?= e($stRow['roll_number']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Method</label>
                <select name="method" class="form-select form-select-sm">
                    <option value="">All Methods</option>
                    <?php foreach (['Cash', 'UPI', 'Bank Transfer', 'Cheque', 'Card'] as $m): ?>
                        <option <?= $method === $m ? 'selected' : '' ?>><?= $m ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Invoice Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <?php foreach (['Paid', 'Partial', 'Pending', 'Overdue'] as $sOpt): ?>
                        <option <?= $statusFilter === $sOpt ? 'selected' : '' ?>><?= $sOpt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Date Range</label>
                <div class="input-group input-group-sm">
                    <input type="date" name="from_date" class="form-control" value="<?= e($fromDate) ?>">
                    <input type="date" name="to_date" class="form-control" value="<?= e($toDate) ?>">
                </div>
            </div>
            <div class="col-12 d-flex justify-content-end gap-2">
                <button class="btn btn-sm btn-primary"><i class="bi bi-search me-1"></i>Apply Filters</button>
                <a href="payments.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Transactions (<?= count($rows) ?>)</span>
        <span class="fw-bold text-success">Total Filtered Collection: <?= format_currency($sum) ?></span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Receipt No</th><th>Date</th><th>Student</th><th>Invoice &amp; Category</th><th>Method / Ref</th><th>Amount Paid</th><th>Invoice Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><span class="badge badge-soft-blue"><?= e($r['receipt_no'] ?: ('#' . $r['id'])) ?></span></td>
                    <td><?= e($r['payment_date']) ?></td>
                    <td>
                        <a href="statement.php?student_id=<?= (int)$r['student_id'] ?>" class="text-decoration-none fw-semibold"><?= e($r['student_name']) ?></a>
                        <div class="small text-muted">Adm: <?= e($r['admission_no'] ?? '-') ?> &middot; Roll: <?= e($r['roll_number']) ?></div>
                    </td>
                    <td>
                        <div class="small fw-semibold"><?= e($r['invoice_no'] ?: ('#' . $r['invoice_id'])) ?></div>
                        <small class="text-muted"><?= e($r['fee_category'] ?? 'Tuition Fee') ?></small>
                    </td>
                    <td>
                        <div><?= e($r['payment_method']) ?></div>
                        <?php if ($r['reference_no']): ?><small class="text-muted"><?= e($r['reference_no']) ?></small><?php endif; ?>
                    </td>
                    <td class="fw-bold text-success"><?= format_currency($r['amount']) ?></td>
                    <td><?= status_badge($r['effective_status']) ?></td>
                    <td>
                        <a href="receipt.php?payment_id=<?= (int)$r['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-printer me-1"></i>Receipt</a>
                    </td>
                </tr>
            <?php endforeach; if (!$rows): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No fee payments recorded yet matching these filters.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
