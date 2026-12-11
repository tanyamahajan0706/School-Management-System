<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Fee Collection Reports';

$fromDate = trim($_GET['from_date'] ?? date('Y-m-01'));
$toDate = trim($_GET['to_date'] ?? date('Y-m-d'));
if (!strtotime($fromDate)) $fromDate = date('Y-m-01');
if (!strtotime($toDate)) $toDate = date('Y-m-d');

// Daily collection report
$stDaily = $pdo->prepare(
    "SELECT payment_date, COUNT(*) AS tx_count, COALESCE(SUM(amount), 0) AS total_amount
     FROM fee_payments
     WHERE payment_date BETWEEN ? AND ?
     GROUP BY payment_date
     ORDER BY payment_date DESC"
);
$stDaily->execute([$fromDate, $toDate]);
$dailyRows = $stDaily->fetchAll();

// Monthly collection report
$monthlyRows = $pdo->query(
    "SELECT DATE_FORMAT(payment_date, '%Y-%m') AS pay_month,
            DATE_FORMAT(payment_date, '%M %Y') AS month_label,
            COUNT(*) AS tx_count,
            COALESCE(SUM(amount), 0) AS total_amount
     FROM fee_payments
     GROUP BY pay_month, month_label
     ORDER BY pay_month DESC"
)->fetchAll();

// Payment method breakdown
$stMethod = $pdo->prepare(
    "SELECT COALESCE(payment_method, 'Cash') AS method, COUNT(*) AS tx_count, COALESCE(SUM(amount), 0) AS total_amount
     FROM fee_payments
     WHERE payment_date BETWEEN ? AND ?
     GROUP BY payment_method
     ORDER BY total_amount DESC"
);
$stMethod->execute([$fromDate, $toDate]);
$methodRows = $stMethod->fetchAll();

// Overdue & Pending balances
$dueRows = $pdo->query(
    "SELECT * FROM v_fee_invoice_summary
     WHERE effective_status IN ('Overdue', 'Pending', 'Partial')
     ORDER BY FIELD(effective_status, 'Overdue', 'Pending', 'Partial'), due_date ASC"
)->fetchAll();

$periodTotal = array_sum(array_column($dailyRows, 'total_amount'));

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <h4 class="fw-bold mb-0">Daily &amp; Monthly Fee Collection Reports</h4>
        <small class="text-muted">Aggregate collection summaries, payment method totals, and pending/overdue balances</small>
    </div>
    <div class="btn-group flex-wrap">
        <a href="invoices.php" class="btn btn-outline-primary btn-sm">Invoices</a>
        <a href="payments.php" class="btn btn-outline-primary btn-sm">Payment History</a>
        <a href="statement.php" class="btn btn-outline-primary btn-sm">Student Statements</a>
        <a href="reports.php" class="btn btn-navy btn-sm">Collection Reports</a>
        <a href="structures.php" class="btn btn-outline-primary btn-sm">Fee Structures</a>
    </div>
</div>

<div class="card mb-3 no-print">
    <div class="card-body py-2">
        <form method="get" class="d-flex flex-wrap align-items-center gap-2">
            <label class="small fw-semibold">Daily Report Range:</label>
            <input type="date" name="from_date" class="form-control form-control-sm" style="width:155px;" value="<?= e($fromDate) ?>">
            <span>to</span>
            <input type="date" name="to_date" class="form-control form-control-sm" style="width:155px;" value="<?= e($toDate) ?>">
            <button class="btn btn-sm btn-primary">Apply</button>
            <button type="button" onclick="window.print()" class="btn btn-sm btn-navy ms-auto"><i class="bi bi-printer me-1"></i>Print Report</button>
        </form>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between">
                <span>Daily Collection (<?= e($fromDate) ?> &rarr; <?= e($toDate) ?>)</span>
                <strong class="text-success"><?= format_currency($periodTotal) ?></strong>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Date</th><th>Transactions</th><th class="text-end">Collected</th></tr></thead>
                    <tbody>
                    <?php foreach ($dailyRows as $d): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($d['payment_date']) ?></td>
                            <td><?= (int)$d['tx_count'] ?></td>
                            <td class="text-end text-success fw-bold"><?= format_currency($d['total_amount']) ?></td>
                        </tr>
                    <?php endforeach; if (!$dailyRows): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No payments in selected date range.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header">Monthly Collection Summary</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Month</th><th>Payments</th><th class="text-end">Collected</th></tr></thead>
                    <tbody>
                    <?php foreach ($monthlyRows as $m): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($m['month_label']) ?></td>
                            <td><?= (int)$m['tx_count'] ?></td>
                            <td class="text-end text-primary fw-bold"><?= format_currency($m['total_amount']) ?></td>
                        </tr>
                    <?php endforeach; if (!$monthlyRows): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No monthly payments yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-3">
        <div class="card h-100">
            <div class="card-header">By Payment Method</div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Method</th><th>Count</th><th class="text-end">Amount</th></tr></thead>
                    <tbody>
                    <?php foreach ($methodRows as $mr): ?>
                        <tr>
                            <td class="fw-semibold"><?= e($mr['method']) ?></td>
                            <td><?= (int)$mr['tx_count'] ?></td>
                            <td class="text-end fw-semibold"><?= format_currency($mr['total_amount']) ?></td>
                        </tr>
                    <?php endforeach; if (!$methodRows): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No records yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Overdue, Pending &amp; Partial Balances (<?= count($dueRows) ?>)</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Invoice</th><th>Student</th><th>Category</th><th>Total</th><th>Paid</th><th>Balance</th><th>Due Date</th><th>Status</th><th class="no-print">Action</th></tr></thead>
            <tbody>
            <?php foreach ($dueRows as $dr): ?>
                <tr>
                    <td><span class="badge badge-soft-blue"><?= e($dr['invoice_no'] ?: ('#' . $dr['id'])) ?></span></td>
                    <td><a href="statement.php?student_id=<?= (int)$dr['student_id'] ?>" class="text-decoration-none fw-semibold"><?= e($dr['student_name']) ?></a> <small class="text-muted">(<?= e($dr['admission_no'] ?? $dr['roll_number']) ?>)</small></td>
                    <td><?= e($dr['fee_category'] ?? 'Tuition Fee') ?></td>
                    <td><?= format_currency($dr['total_amount']) ?></td>
                    <td class="text-success"><?= format_currency($dr['paid_amount']) ?></td>
                    <td class="text-danger fw-bold"><?= format_currency($dr['pending_amount']) ?></td>
                    <td><?= e($dr['due_date'] ?: '-') ?></td>
                    <td><?= status_badge($dr['effective_status']) ?></td>
                    <td class="no-print"><a href="pay.php?invoice_id=<?= (int)$dr['id'] ?>" class="btn btn-sm btn-primary">Collect</a></td>
                </tr>
            <?php endforeach; if (!$dueRows): ?>
                <tr><td colspan="9" class="text-center text-muted py-3">No pending or overdue fees.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
