<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Collect Fee Payment (ACID)';

$invoiceId = (int)($_GET['invoice_id'] ?? $_POST['invoice_id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM v_fee_invoice_summary WHERE id = ?");
$st->execute([$invoiceId]);
$invoice = $st->fetch();

if (!$invoice) {
    flash('Fee invoice not found.', 'danger');
    redirect('/admin/fees/invoices.php');
}

$errors = [];
$txTrace = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $amount = round((float)($_POST['amount'] ?? 0), 2);
    $payDate = trim($_POST['payment_date'] ?? date('Y-m-d'));
    $method = trim($_POST['payment_method'] ?? 'Cash');
    $refNo = trim($_POST['reference_no'] ?? '') ?: null;
    $remarks = trim($_POST['remarks'] ?? '') ?: null;
    $submissionToken = trim($_POST['submission_token'] ?? '') ?: null;
    $simulateRollback = !empty($_POST['simulate_rollback']);

    if ($amount <= 0) $errors[] = 'Payment amount must be greater than zero.';
    if (!strtotime($payDate)) $errors[] = 'Valid payment date is required.';
    if (!in_array($method, ['Cash', 'UPI', 'Bank Transfer', 'Cheque', 'Card'], true)) {
        $errors[] = 'Invalid payment method selected.';
    }
    if (in_array($method, ['UPI', 'Bank Transfer', 'Cheque'], true) && $refNo === null) {
        $errors[] = "Transaction / Reference number is required for $method payments.";
    }

    if (!$errors) {
        try {
            $pdo->exec("SET TRANSACTION ISOLATION LEVEL REPEATABLE READ");
            $txTrace[] = "SET TRANSACTION ISOLATION LEVEL REPEATABLE READ";

            $pdo->beginTransaction();
            $txTrace[] = "START TRANSACTION (InnoDB ACID block initiated)";

            // Prevent duplicate submission via idempotency token
            if ($submissionToken !== null) {
                $stDupTok = $pdo->prepare("SELECT id, receipt_no FROM fee_payments WHERE submission_token = ? LIMIT 1");
                $stDupTok->execute([$submissionToken]);
                if ($dup = $stDupTok->fetch()) {
                    throw new RuntimeException("Duplicate payment submission blocked! Already recorded under receipt {$dup['receipt_no']}.");
                }
            }

            // Prevent duplicate transaction/reference number
            if ($refNo !== null) {
                $stDupRef = $pdo->prepare("SELECT id, receipt_no FROM fee_payments WHERE reference_no = ? LIMIT 1");
                $stDupRef->execute([$refNo]);
                if ($dupRef = $stDupRef->fetch()) {
                    throw new RuntimeException("Duplicate reference number '$refNo' rejected! Already used in receipt {$dupRef['receipt_no']}.");
                }
            }

            // Exclusive row lock prevents concurrent lost updates / double payments
            $stLock = $pdo->prepare("SELECT id, invoice_no, total_amount, paid_amount, due_date, status FROM fee_invoices WHERE id = ? FOR UPDATE");
            $stLock->execute([$invoiceId]);
            $lockedInv = $stLock->fetch();
            $txTrace[] = "SELECT id, total_amount, paid_amount FROM fee_invoices WHERE id = $invoiceId FOR UPDATE (Row Lock Acquired)";

            if (!$lockedInv) {
                throw new RuntimeException('Invoice record not found inside transaction.');
            }

            $sumBefore = (float)$pdo->query("SELECT COALESCE(SUM(amount), 0) FROM fee_payments WHERE invoice_id = " . (int)$invoiceId)->fetchColumn();
            $remaining = round((float)$lockedInv['total_amount'] - $sumBefore, 2);

            if ($remaining <= 0) {
                throw new RuntimeException('This invoice is already fully Paid. Rolling back duplicate payment.');
            }
            if ($amount > $remaining) {
                throw new RuntimeException("Invalid payment: " . format_currency($amount) . " exceeds remaining balance " . format_currency($remaining) . ".");
            }

            $stPay = $pdo->prepare(
                "INSERT INTO fee_payments (invoice_id, amount, payment_date, payment_method, reference_no, submission_token, remarks, recorded_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stPay->execute([$invoiceId, $amount, $payDate, $method, $refNo, $submissionToken, $remarks, (int)$_SESSION['admin_id']]);
            $paymentId = (int)$pdo->lastInsertId();
            $receiptNo = 'RCP-' . date('Y') . '-' . str_pad((string)$paymentId, 4, '0', STR_PAD_LEFT);
            $pdo->prepare("UPDATE fee_payments SET receipt_no = ? WHERE id = ?")->execute([$receiptNo, $paymentId]);
            $txTrace[] = "INSERT INTO fee_payments (id=$paymentId, receipt_no=$receiptNo, amount=$amount, method=$method)";

            // Recompute exact paid_amount from fee_payments for strict consistency
            $newPaid = round($sumBefore + $amount, 2);
            $isOverdue = (!empty($lockedInv['due_date']) && $lockedInv['due_date'] < date('Y-m-d'));
            if ($newPaid >= (float)$lockedInv['total_amount']) {
                $newStatus = 'Paid';
            } elseif ($newPaid > 0) {
                $newStatus = 'Partial';
            } elseif ($isOverdue) {
                $newStatus = 'Overdue';
            } else {
                $newStatus = 'Pending';
            }

            $pdo->prepare("UPDATE fee_invoices SET paid_amount = ?, status = ? WHERE id = ?")
                ->execute([$newPaid, $newStatus, $invoiceId]);
            $txTrace[] = "UPDATE fee_invoices SET paid_amount = $newPaid, status = '$newStatus' WHERE id = $invoiceId";

            if ($simulateRollback) {
                throw new RuntimeException('Simulated Rollback triggered for ACID testing. Inserted payment and updated balance have been undone.');
            }

            log_activity($pdo, 'Payment', 'Fees', "Committed payment $receiptNo of " . format_currency($amount) . " ($method) for {$lockedInv['invoice_no']}; status -> $newStatus");
            $pdo->commit();
            $txTrace[] = "COMMIT (Payment & updated balance saved atomically)";

            flash("Payment $receiptNo recorded! Invoice status updated to $newStatus.");
            redirect('/admin/fees/receipt.php?payment_id=' . $paymentId . '&committed=1');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
                $txTrace[] = "ROLLBACK EXECUTED -> Database restored to pre-transaction state (Atomicity & Consistency preserved)";
            }
            $errors[] = $ex->getMessage();
            log_activity($pdo, 'Rollback', 'Fees', "Transaction rolled back on invoice #$invoiceId: " . $ex->getMessage());
        }
    }
}

// Fresh submission token on each GET/render
$formToken = bin2hex(random_bytes(16));

// Refresh invoice & existing payments
$st->execute([$invoiceId]);
$invoice = $st->fetch();
$stPays = $pdo->prepare("SELECT * FROM fee_payments WHERE invoice_id = ? ORDER BY id DESC");
$stPays->execute([$invoiceId]);
$prevPayments = $stPays->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Collect Fee Payment (ACID Transaction)</h4>
        <small class="text-muted">
            Invoice: <?= e($invoice['invoice_no'] ?: ('#' . $invoice['id'])) ?> &middot;
            Student: <?= e($invoice['student_name']) ?> (Adm: <?= e($invoice['admission_no'] ?? '-') ?>)
        </small>
    </div>
    <div class="d-flex gap-2">
        <a href="statement.php?student_id=<?= (int)$invoice['student_id'] ?>" class="btn btn-outline-primary btn-sm">Student Statement</a>
        <a href="invoices.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Back to Invoices</a>
    </div>
</div>

<?php foreach ($errors as $er): ?>
    <div class="alert alert-danger"><i class="bi bi-shield-exclamation me-2"></i><?= e($er) ?></div>
<?php endforeach; ?>

<?php if ($txTrace): ?>
<div class="card border-danger mb-3">
    <div class="card-header bg-danger-subtle text-danger fw-bold">
        <i class="bi bi-arrow-counterclockwise me-1"></i>InnoDB Transaction Execution Trace (ROLLBACK)
    </div>
    <div class="card-body">
        <ol class="mb-0 small font-monospace">
            <?php foreach ($txTrace as $step): ?>
                <li><?= e($step) ?></li>
            <?php endforeach; ?>
        </ol>
    </div>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card mb-3">
            <div class="card-header">Invoice &amp; Balance Details</div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr><th class="text-muted">Invoice No</th><td class="fw-bold"><?= e($invoice['invoice_no'] ?: ('#' . $invoice['id'])) ?></td></tr>
                    <tr><th class="text-muted">Student</th><td><?= e($invoice['student_name']) ?> (Roll: <?= e($invoice['roll_number']) ?>)</td></tr>
                    <tr><th class="text-muted">Admission No</th><td><?= e($invoice['admission_no'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Session / Category</th><td><?= e($invoice['session_name'] ?? '-') ?> &middot; <?= e($invoice['fee_category'] ?? 'Tuition Fee') ?></td></tr>
                    <tr><th class="text-muted">Description</th><td><?= e($invoice['title']) ?></td></tr>
                    <tr><th class="text-muted">Total Fee</th><td class="fw-semibold"><?= format_currency($invoice['total_amount']) ?></td></tr>
                    <tr><th class="text-muted">Amount Paid</th><td class="text-success fw-semibold"><?= format_currency($invoice['paid_amount']) ?></td></tr>
                    <tr><th class="text-muted">Remaining Balance</th><td class="text-danger fw-bold fs-5"><?= format_currency($invoice['pending_amount']) ?></td></tr>
                    <tr><th class="text-muted">Due Date</th><td><?= e($invoice['due_date'] ?: '-') ?></td></tr>
                    <tr><th class="text-muted">Current Status</th><td><?= status_badge($invoice['effective_status']) ?></td></tr>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Previous Payments on This Invoice</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Receipt</th><th>Date</th><th>Method</th><th>Amount</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($prevPayments as $pp): ?>
                        <tr>
                            <td><?= e($pp['receipt_no'] ?: ('#' . $pp['id'])) ?></td>
                            <td><?= e($pp['payment_date']) ?></td>
                            <td><?= e($pp['payment_method']) ?></td>
                            <td class="text-success fw-semibold"><?= format_currency($pp['amount']) ?></td>
                            <td><a href="receipt.php?payment_id=<?= (int)$pp['id'] ?>" class="btn btn-sm btn-outline-primary">Receipt</a></td>
                        </tr>
                    <?php endforeach; if (!$prevPayments): ?>
                        <tr><td colspan="5" class="text-center text-muted py-2">No payments recorded yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card">
            <div class="card-header"><i class="bi bi-lock-fill text-primary me-1"></i>Record Full or Partial Payment</div>
            <div class="card-body">
                <?php if ((float)$invoice['pending_amount'] <= 0): ?>
                    <div class="alert alert-success mb-0">This invoice is completely Paid. No remaining balance!</div>
                <?php else: ?>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="invoice_id" value="<?= (int)$invoice['id'] ?>">
                    <input type="hidden" name="submission_token" value="<?= e($formToken) ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Payment Amount (₹) *</label>
                            <div class="input-group">
                                <span class="input-group-text">₹</span>
                                <input type="number" step="0.01" min="0.01" max="<?= e(number_format((float)$invoice['pending_amount'], 2, '.', '')) ?>" name="amount" id="payAmountInput" class="form-control" value="<?= e(number_format((float)$invoice['pending_amount'], 2, '.', '')) ?>" required>
                            </div>
                            <div class="form-text">Max payable: <?= format_currency($invoice['pending_amount']) ?></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Payment Date *</label>
                            <input type="date" name="payment_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Payment Method *</label>
                            <select name="payment_method" id="payMethodSelect" class="form-select">
                                <?php foreach (['Cash', 'UPI', 'Bank Transfer', 'Cheque', 'Card'] as $m): ?>
                                    <option><?= $m ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Transaction / Reference No <span id="refReqTag" class="text-muted small">(Optional for Cash)</span></label>
                            <input name="reference_no" id="payRefInput" class="form-control" placeholder="e.g. UPI-8492019 / CHQ-0012">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Remarks</label>
                            <input name="remarks" class="form-control" placeholder="Optional note (e.g. 1st Installment)">
                        </div>
                    </div>

                    <!-- Live Balance Preview -->
                    <div class="p-3 rounded-3 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2" style="background: var(--sms-sky-100); border: 1px solid var(--sms-border);">
                        <div>
                            <div class="small text-muted">Remaining Balance After Payment</div>
                            <div class="fw-bold fs-5 text-dark" id="afterBalancePreview">₹0.00</div>
                        </div>
                        <div class="text-end">
                            <div class="small text-muted">Resulting Automatic Status</div>
                            <span id="afterStatusPreview" class="badge text-bg-success fs-6">Paid</span>
                        </div>
                    </div>

                    <div class="p-3 rounded-3 mb-3" style="background: var(--sms-sky-50); border: 1px dashed var(--sms-blue-500);">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="simulate_rollback" id="simRollback">
                            <label class="form-check-label fw-semibold text-primary" for="simRollback">
                                Simulate Transaction ROLLBACK (ACID Atomicity Test)
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">
                            Executes <code>INSERT INTO fee_payments</code> and <code>UPDATE fee_invoices</code> inside an InnoDB transaction, then calls <code>ROLLBACK</code> so zero partial data is saved.
                        </small>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <button class="btn btn-navy px-4"><i class="bi bi-check-circle me-1"></i>Record Payment (COMMIT)</button>
                        <button type="button" class="btn btn-outline-primary" onclick="setPayAmount(<?= round((float)$invoice['pending_amount'] / 2, 2) ?>)">50% Partial</button>
                        <button type="button" class="btn btn-outline-secondary" onclick="setPayAmount(<?= round((float)$invoice['pending_amount'], 2) ?>)">Full Balance</button>
                    </div>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
const pendingMax = <?= json_encode((float)$invoice['pending_amount']) ?>;
const payInput = document.getElementById('payAmountInput');
const balPrev = document.getElementById('afterBalancePreview');
const statusPrev = document.getElementById('afterStatusPreview');
const methodSel = document.getElementById('payMethodSelect');
const refInput = document.getElementById('payRefInput');
const refTag = document.getElementById('refReqTag');

function updatePreview() {
    if (!payInput || !balPrev || !statusPrev) return;
    const val = parseFloat(payInput.value) || 0;
    const rem = Math.max(0, pendingMax - val);
    balPrev.textContent = '₹' + rem.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    if (val <= 0) {
        statusPrev.textContent = 'Invalid Amount';
        statusPrev.className = 'badge text-bg-danger fs-6';
    } else if (rem <= 0.001) {
        statusPrev.textContent = 'Paid';
        statusPrev.className = 'badge text-bg-success fs-6';
    } else {
        statusPrev.textContent = 'Partial';
        statusPrev.className = 'badge text-bg-info fs-6';
    }
}
function setPayAmount(v) {
    if (payInput) { payInput.value = v.toFixed(2); updatePreview(); }
}
function syncRefRequirement() {
    if (!methodSel || !refInput || !refTag) return;
    const needsRef = ['UPI', 'Bank Transfer', 'Cheque'].includes(methodSel.value);
    refInput.required = needsRef;
    refTag.textContent = needsRef ? '(Required)' : '(Optional)';
    refTag.className = needsRef ? 'text-danger small fw-semibold' : 'text-muted small';
}
payInput?.addEventListener('input', updatePreview);
methodSel?.addEventListener('change', syncRefRequirement);
updatePreview();
syncRefRequirement();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
