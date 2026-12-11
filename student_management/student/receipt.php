<?php
require_once __DIR__ . '/../includes/student_auth_check.php';
$sid = (int)$currentStudent['id'];
$paymentId = (int)($_GET['payment_id'] ?? 0);

// Strictly enforce ownership: student can only access their own receipt
$st = $pdo->prepare(
    "SELECT fp.*, fi.invoice_no, fi.title AS invoice_title, fi.fee_category, fi.total_amount, fi.paid_amount,
            (fi.total_amount - fi.paid_amount) AS balance_remaining, sess.session_name
     FROM fee_payments fp
     JOIN fee_invoices fi ON fi.id = fp.invoice_id
     LEFT JOIN academic_sessions sess ON sess.id = fi.session_id
     WHERE fp.id = ? AND fi.student_id = ?"
);
$st->execute([$paymentId, $sid]);
$receipt = $st->fetch();

if (!$receipt) {
    flash('Receipt not found or access denied.', 'danger');
    redirect('/student/fees.php');
}

$computedStatus = ((float)$receipt['balance_remaining'] <= 0) ? 'Paid' : 'Partial';
$title = 'Fee Receipt ' . ($receipt['receipt_no'] ?: ('#' . $receipt['id']));
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3 no-print">
    <h4 class="fw-bold mb-0">My Official Fee Receipt</h4>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-navy btn-sm"><i class="bi bi-printer me-1"></i>Print / Save PDF</button>
        <a href="fees.php" class="btn btn-outline-secondary btn-sm">Back to My Fees</a>
    </div>
</div>

<div class="card mx-auto" style="max-width: 780px;">
    <div class="card-body p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
            <div>
                <h4 class="fw-bold text-primary mb-0">EduCore School Management System</h4>
                <small class="text-muted">Official Student Fee Receipt</small>
            </div>
            <div class="text-end">
                <div class="fw-bold fs-5"><?= e($receipt['receipt_no'] ?: ('RCP-' . $receipt['id'])) ?></div>
                <small class="text-muted">Payment Date: <?= e($receipt['payment_date']) ?></small>
            </div>
        </div>
        <div class="row g-3 mb-4 small">
            <div class="col-sm-6">
                <div><strong>Student:</strong> <?= e($currentStudent['full_name']) ?></div>
                <div><strong>Admission No:</strong> <?= e($currentStudent['admission_no'] ?? '-') ?> &middot; <strong>Roll:</strong> <?= e($currentStudent['roll_number']) ?></div>
                <div><strong>Class:</strong> <?= e($currentStudent['class_name'] ?? '-') ?></div>
            </div>
            <div class="col-sm-6 text-sm-end">
                <div><strong>Invoice:</strong> <?= e($receipt['invoice_no'] ?: ('#' . $receipt['invoice_id'])) ?></div>
                <div><strong>Session:</strong> <?= e($receipt['session_name'] ?? '-') ?> &middot; <strong>Category:</strong> <?= e($receipt['fee_category'] ?? 'Tuition Fee') ?></div>
                <div><strong>Method:</strong> <?= e($receipt['payment_method']) ?><?= $receipt['reference_no'] ? ' &middot; Ref: ' . e($receipt['reference_no']) : '' ?></div>
            </div>
        </div>
        <table class="table table-bordered mb-4">
            <thead><tr><th>Fee Description</th><th class="text-end">Amount</th></tr></thead>
            <tbody>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= e($receipt['invoice_title']) ?></div>
                        <?php if ($receipt['remarks']): ?><small class="text-muted"><?= e($receipt['remarks']) ?></small><?php endif; ?>
                    </td>
                    <td class="text-end fw-bold fs-5 text-success"><?= format_currency($receipt['amount']) ?></td>
                </tr>
            </tbody>
            <tfoot>
                <tr><th>Total Assigned Fee</th><td class="text-end"><?= format_currency($receipt['total_amount']) ?></td></tr>
                <tr><th>Total Paid to Date</th><td class="text-end text-success fw-semibold"><?= format_currency($receipt['paid_amount']) ?></td></tr>
                <tr><th>Remaining Balance</th><td class="text-end <?= (float)$receipt['balance_remaining'] > 0 ? 'text-danger' : 'text-success' ?> fw-bold"><?= format_currency($receipt['balance_remaining']) ?></td></tr>
                <tr><th>Invoice Status</th><td class="text-end"><?= status_badge($computedStatus) ?></td></tr>
            </tfoot>
        </table>
        <div class="small text-muted border-top pt-3 d-flex justify-content-between">
            <span>Computer-generated receipt</span>
            <span>Accounts Office</span>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
