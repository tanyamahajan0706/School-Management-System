<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$paymentId = (int)($_GET['payment_id'] ?? 0);
$st = $pdo->prepare(
    "SELECT fp.*, fi.invoice_no, fi.title AS invoice_title, fi.fee_category, fi.total_amount, fi.paid_amount,
            (fi.total_amount - fi.paid_amount) AS balance_remaining,
            sess.session_name,
            s.id AS student_id, s.roll_number, s.admission_no, s.email, s.phone,
            CONCAT(s.first_name,' ',COALESCE(s.last_name,'')) AS student_name,
            cl.class_name, sec.section_name
     FROM fee_payments fp
     JOIN fee_invoices fi ON fi.id = fp.invoice_id
     JOIN students s ON s.id = fi.student_id
     LEFT JOIN academic_sessions sess ON sess.id = fi.session_id
     LEFT JOIN classes cl ON cl.id = s.class_id
     LEFT JOIN sections sec ON sec.id = s.section_id
     WHERE fp.id = ?"
);
$st->execute([$paymentId]);
$receipt = $st->fetch();

if (!$receipt) {
    flash('Payment receipt not found.', 'danger');
    redirect('/admin/fees/payments.php');
}

$computedStatus = ((float)$receipt['balance_remaining'] <= 0) ? 'Paid' : 'Partial';
$title = 'Fee Receipt ' . ($receipt['receipt_no'] ?: ('#' . $receipt['id']));
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <h4 class="fw-bold mb-0">Official Payment Receipt</h4>
    <div class="d-flex flex-wrap gap-2">
        <button onclick="window.print()" class="btn btn-navy btn-sm"><i class="bi bi-printer me-1"></i>Print Receipt</button>
        <a href="statement.php?student_id=<?= (int)$receipt['student_id'] ?>" class="btn btn-outline-primary btn-sm">Student Statement</a>
        <a href="payments.php" class="btn btn-outline-secondary btn-sm">Payment History</a>
        <a href="invoices.php" class="btn btn-outline-primary btn-sm">Invoices</a>
    </div>
</div>

<?php if (!empty($_GET['committed'])): ?>
<div class="alert alert-success no-print">
    <i class="bi bi-shield-check me-2"></i>
    <strong>ACID Transaction Committed:</strong> <code>REPEATABLE READ</code> &rarr; <code>SELECT ... FOR UPDATE</code> &rarr; <code>INSERT INTO fee_payments</code> &rarr; <code>UPDATE fee_invoices</code> &rarr; <code>COMMIT</code>.
</div>
<?php endif; ?>

<div class="card mx-auto" style="max-width: 780px;">
    <div class="card-body p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <h4 class="fw-bold text-primary mb-0">EduCore School Management System</h4>
                <small class="text-muted">Official Fee Payment Receipt</small>
            </div>
            <div class="text-end">
                <div class="fw-bold fs-5"><?= e($receipt['receipt_no'] ?: ('RCP-' . $receipt['id'])) ?></div>
                <small class="text-muted">Payment Date: <?= e($receipt['payment_date']) ?></small>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-sm-6">
                <div class="small text-muted text-uppercase fw-semibold">Received From</div>
                <div class="fw-bold fs-6"><?= e($receipt['student_name']) ?></div>
                <div class="small">Admission No: <?= e($receipt['admission_no'] ?? '-') ?> &middot; Roll No: <?= e($receipt['roll_number']) ?></div>
                <div class="small">Class: <?= e($receipt['class_name'] ?? '-') ?><?= $receipt['section_name'] ? ' - ' . e($receipt['section_name']) : '' ?></div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div class="small text-muted text-uppercase fw-semibold">Invoice &amp; Payment Details</div>
                <div class="fw-semibold">Invoice: <?= e($receipt['invoice_no'] ?: ('#' . $receipt['invoice_id'])) ?></div>
                <div class="small">Session: <?= e($receipt['session_name'] ?? '-') ?> &middot; Category: <?= e($receipt['fee_category'] ?? 'Tuition Fee') ?></div>
                <div class="small">Method: <?= e($receipt['payment_method']) ?><?= $receipt['reference_no'] ? ' &middot; Ref: ' . e($receipt['reference_no']) : '' ?></div>
            </div>
        </div>

        <table class="table table-bordered mb-4">
            <thead>
                <tr><th>Fee Description</th><th class="text-end">Amount</th></tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= e($receipt['invoice_title']) ?> (<?= e($receipt['fee_category'] ?? 'Tuition Fee') ?>)</div>
                        <?php if ($receipt['remarks']): ?><small class="text-muted"><?= e($receipt['remarks']) ?></small><?php endif; ?>
                    </td>
                    <td class="text-end fw-bold fs-5 text-success"><?= format_currency($receipt['amount']) ?></td>
                </tr>
            </tbody>
            <tfoot>
                <tr><th>Total Assigned Fee</th><th class="text-end"><?= format_currency($receipt['total_amount']) ?></th></tr>
                <tr><th>Total Paid to Date</th><th class="text-end text-success"><?= format_currency($receipt['paid_amount']) ?></th></tr>
                <tr><th>Remaining Balance</th><th class="text-end <?= (float)$receipt['balance_remaining'] > 0 ? 'text-danger' : 'text-success' ?>"><?= format_currency($receipt['balance_remaining']) ?></th></tr>
                <tr><th>Invoice Status</th><th class="text-end"><?= status_badge($computedStatus) ?></th></tr>
            </tfoot>
        </table>

        <div class="d-flex justify-content-between align-items-end pt-3 border-top small text-muted">
            <div>Computer-generated receipt recorded via ACID-compliant InnoDB transaction.</div>
            <div class="text-end">
                <div class="fw-semibold text-dark">Authorized Signatory</div>
                <div>Accounts Office</div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
