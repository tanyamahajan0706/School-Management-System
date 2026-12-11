<?php
require_once __DIR__ . '/../includes/student_auth_check.php';
$title = 'My Fees & Payment History';
$sid = (int)$currentStudent['id'];

$stSum = $pdo->prepare("SELECT * FROM v_student_fee_summary WHERE student_id = ?");
$stSum->execute([$sid]);
$summary = $stSum->fetch();

$stInv = $pdo->prepare("SELECT * FROM v_fee_invoice_summary WHERE student_id = ? ORDER BY FIELD(effective_status,'Overdue','Pending','Partial','Paid'), id DESC");
$stInv->execute([$sid]);
$invoices = $stInv->fetchAll();

$stPays = $pdo->prepare(
    "SELECT fp.*, fi.invoice_no, fi.title, fi.fee_category
     FROM fee_payments fp
     JOIN fee_invoices fi ON fi.id = fp.invoice_id
     WHERE fi.student_id = ?
     ORDER BY fp.payment_date DESC, fp.id DESC"
);
$stPays->execute([$sid]);
$payments = $stPays->fetchAll();

$hasInvoices = !empty($invoices);

include __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card kpi-card navy h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">Total Assigned Fees</div>
                <div class="fs-4 fw-bold"><?= $hasInvoices ? format_currency($summary['total_assigned_fees']) : 'No records yet' ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card kpi-card teal h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">Amount Paid</div>
                <div class="fs-4 fw-bold text-success"><?= $hasInvoices ? format_currency($summary['total_paid_fees']) : 'No records yet' ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card kpi-card rose h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">Remaining Balance</div>
                <div class="fs-4 fw-bold <?= ((float)($summary['remaining_balance'] ?? 0) > 0) ? 'text-danger' : 'text-success' ?>">
                    <?= $hasInvoices ? format_currency($summary['remaining_balance']) : 'No records yet' ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card kpi-card amber h-100">
            <div class="card-body py-3">
                <div class="small text-muted fw-semibold">Upcoming Due Date</div>
                <div class="fs-5 fw-bold text-dark">
                    <?= !$hasInvoices ? 'No records yet' : ($summary['next_due_date'] ? e($summary['next_due_date']) : 'All Settled') ?>
                </div>
                <?php if ((int)($summary['overdue_invoices'] ?? 0) > 0): ?>
                    <small class="text-danger fw-semibold"><?= (int)$summary['overdue_invoices'] ?> Overdue Invoice(s)</small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card mb-4">
    <div class="card-header">My Assigned Fee Invoices</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Invoice No</th><th>Session</th><th>Category &amp; Description</th><th>Total Fee</th><th>Paid</th><th>Remaining</th><th>Due Date</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($invoices as $inv): ?>
                <tr>
                    <td><span class="badge badge-soft-blue"><?= e($inv['invoice_no'] ?: ('#' . $inv['id'])) ?></span></td>
                    <td><?= e($inv['session_name'] ?? '-') ?></td>
                    <td>
                        <div class="fw-semibold"><?= e($inv['fee_category'] ?? 'Tuition Fee') ?></div>
                        <small class="text-muted"><?= e($inv['title']) ?></small>
                    </td>
                    <td class="fw-semibold"><?= format_currency($inv['total_amount']) ?></td>
                    <td class="text-success fw-semibold"><?= format_currency($inv['paid_amount']) ?></td>
                    <td class="text-danger fw-bold"><?= format_currency($inv['pending_amount']) ?></td>
                    <td><?= e($inv['due_date'] ?: '-') ?></td>
                    <td><?= status_badge($inv['effective_status']) ?></td>
                </tr>
            <?php endforeach; if (!$invoices): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No fee invoices assigned yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">My Payment History &amp; Receipts</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Receipt No</th><th>Payment Date</th><th>Invoice &amp; Category</th><th>Method / Reference</th><th>Amount Paid</th><th>Receipt</th></tr></thead>
            <tbody>
            <?php foreach ($payments as $p): ?>
                <tr>
                    <td><span class="badge badge-soft-blue"><?= e($p['receipt_no'] ?: ('#' . $p['id'])) ?></span></td>
                    <td><?= e($p['payment_date']) ?></td>
                    <td>
                        <div><?= e($p['invoice_no'] ?: ('#' . $p['invoice_id'])) ?></div>
                        <small class="text-muted"><?= e($p['fee_category'] ?? 'Tuition Fee') ?> &middot; <?= e($p['title']) ?></small>
                    </td>
                    <td><?= e($p['payment_method']) ?><?= $p['reference_no'] ? '<div class="small text-muted">' . e($p['reference_no']) . '</div>' : '' ?></td>
                    <td class="text-success fw-bold"><?= format_currency($p['amount']) ?></td>
                    <td><a href="receipt.php?payment_id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-printer me-1"></i>Print / Download</a></td>
                </tr>
            <?php endforeach; if (!$payments): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No fee payments recorded yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
