<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Student Fee Statements';

$studentId = (int)($_GET['student_id'] ?? 0);
$students = $pdo->query("SELECT * FROM v_student_fee_summary ORDER BY student_name")->fetchAll();

if ($studentId <= 0 && $students) {
    $studentId = (int)$students[0]['student_id'];
}

$statement = null;
$invoices = [];
$payments = [];
if ($studentId > 0) {
    $stSum = $pdo->prepare("SELECT * FROM v_student_fee_summary WHERE student_id = ?");
    $stSum->execute([$studentId]);
    $statement = $stSum->fetch();

    if ($statement) {
        $stInv = $pdo->prepare("SELECT * FROM v_fee_invoice_summary WHERE student_id = ? ORDER BY id DESC");
        $stInv->execute([$studentId]);
        $invoices = $stInv->fetchAll();

        $stPay = $pdo->prepare(
            "SELECT fp.*, fi.invoice_no, fi.title, fi.fee_category
             FROM fee_payments fp
             JOIN fee_invoices fi ON fi.id = fp.invoice_id
             WHERE fi.student_id = ?
             ORDER BY fp.payment_date DESC, fp.id DESC"
        );
        $stPay->execute([$studentId]);
        $payments = $stPay->fetchAll();
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <h4 class="fw-bold mb-0">Student-Wise Fee Statements</h4>
        <small class="text-muted">Complete fee ledger, remaining balance, and payment receipts per student</small>
    </div>
    <div class="btn-group flex-wrap">
        <a href="invoices.php" class="btn btn-outline-primary btn-sm">Invoices</a>
        <a href="payments.php" class="btn btn-outline-primary btn-sm">Payment History</a>
        <a href="statement.php" class="btn btn-navy btn-sm">Student Statements</a>
        <a href="reports.php" class="btn btn-outline-primary btn-sm">Collection Reports</a>
        <a href="structures.php" class="btn btn-outline-primary btn-sm">Fee Structures</a>
    </div>
</div>

<div class="card mb-3 no-print">
    <div class="card-body py-2">
        <form method="get" class="d-flex flex-wrap align-items-center gap-2">
            <label class="small fw-semibold">Select Student:</label>
            <select name="student_id" class="form-select form-select-sm" style="max-width: 380px;" onchange="this.form.submit()">
                <?php foreach ($students as $s): ?>
                    <option value="<?= (int)$s['student_id'] ?>" <?= $studentId === (int)$s['student_id'] ? 'selected' : '' ?>>
                        <?= e(($s['admission_no'] ?? '-') . ' — ' . $s['student_name'] . ' (Balance: ' . format_currency($s['remaining_balance']) . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-navy ms-auto"><i class="bi bi-printer me-1"></i>Print Statement</button>
        </form>
    </div>
</div>

<?php if ($statement): ?>
<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-start border-bottom pb-3 mb-3">
            <div>
                <h5 class="fw-bold mb-1"><?= e($statement['student_name']) ?></h5>
                <div class="small text-muted">
                    Admission No: <strong><?= e($statement['admission_no'] ?? '-') ?></strong> &middot;
                    Roll No: <strong><?= e($statement['roll_number']) ?></strong> &middot;
                    Class: <strong><?= e($statement['class_name'] ?? 'Unassigned') ?></strong>
                </div>
            </div>
            <div class="text-end small text-muted">Generated on <?= date('Y-m-d') ?></div>
        </div>
        <div class="row g-3">
            <div class="col-md-3"><div class="p-3 rounded bg-light border"><small class="text-muted">Total Assigned Fees</small><div class="fs-5 fw-bold"><?= format_currency($statement['total_assigned_fees']) ?></div></div></div>
            <div class="col-md-3"><div class="p-3 rounded bg-light border"><small class="text-muted">Total Paid</small><div class="fs-5 fw-bold text-success"><?= format_currency($statement['total_paid_fees']) ?></div></div></div>
            <div class="col-md-3"><div class="p-3 rounded bg-light border"><small class="text-muted">Remaining Balance</small><div class="fs-5 fw-bold text-danger"><?= format_currency($statement['remaining_balance']) ?></div></div></div>
            <div class="col-md-3"><div class="p-3 rounded bg-light border"><small class="text-muted">Next Due Date</small><div class="fs-6 fw-bold"><?= e($statement['next_due_date'] ?: 'All Settled') ?></div></div></div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">Assigned Fee Invoices</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Invoice</th><th>Session</th><th>Category &amp; Title</th><th>Total</th><th>Paid</th><th>Balance</th><th>Due Date</th><th>Status</th><th class="no-print">Action</th></tr></thead>
            <tbody>
            <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td><span class="badge badge-soft-blue"><?= e($inv['invoice_no'] ?: ('#' . $inv['id'])) ?></span></td>
                    <td><?= e($inv['session_name'] ?? '-') ?></td>
                    <td><strong><?= e($inv['fee_category'] ?? 'Tuition Fee') ?></strong><div class="small text-muted"><?= e($inv['title']) ?></div></td>
                    <td><?= format_currency($inv['total_amount']) ?></td>
                    <td class="text-success fw-semibold"><?= format_currency($inv['paid_amount']) ?></td>
                    <td class="text-danger fw-semibold"><?= format_currency($inv['pending_amount']) ?></td>
                    <td><?= e($inv['due_date'] ?: '-') ?></td>
                    <td><?= status_badge($inv['effective_status']) ?></td>
                    <td class="no-print">
                        <?php if ((float)$inv['pending_amount'] > 0): ?>
                            <a href="pay.php?invoice_id=<?= (int)$inv['id'] ?>" class="btn btn-sm btn-primary">Collect</a>
                        <?php else: ?>
                            <span class="text-success small fw-semibold">Settled</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; if (!$invoices): ?>
                <tr><td colspan="9" class="text-center text-muted py-3">No fee invoices assigned to this student yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">Payment History</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Receipt No</th><th>Payment Date</th><th>Invoice</th><th>Method</th><th>Reference</th><th>Amount</th><th class="no-print">Receipt</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td><span class="badge badge-soft-blue"><?= e($p['receipt_no'] ?: ('#' . $p['id'])) ?></span></td>
                    <td><?= e($p['payment_date']) ?></td>
                    <td><?= e($p['invoice_no']) ?> (<?= e($p['fee_category'] ?? 'Fee') ?>)</td>
                    <td><?= e($p['payment_method']) ?></td>
                    <td><?= e($p['reference_no'] ?: '-') ?></td>
                    <td class="text-success fw-bold"><?= format_currency($p['amount']) ?></td>
                    <td class="no-print"><a href="receipt.php?payment_id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary">Print</a></td>
                </tr>
            <?php endforeach; if (!$payments): ?>
                <tr><td colspan="7" class="text-center text-muted py-3">No payments recorded for this student yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
