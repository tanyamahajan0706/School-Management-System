<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'DBMS & ACID Inspector';

$demoOutput = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $mode = $_POST['demo_mode'] ?? 'rollback';
    $trace = [];
    $beforeCount = (int)$pdo->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn();

    try {
        $pdo->exec("SET TRANSACTION ISOLATION LEVEL SERIALIZABLE");
        $trace[] = "SET TRANSACTION ISOLATION LEVEL SERIALIZABLE";
        $pdo->beginTransaction();
        $trace[] = "START TRANSACTION (autocommit disabled)";

        $pdo->prepare("INSERT INTO activity_logs (actor_type, actor_id, actor_name, action, module, description) VALUES ('System', ?, ?, ?, 'DBMS Demo', ?)")
            ->execute([(int)$_SESSION['admin_id'], $_SESSION['admin_name'], strtoupper($mode), "ACID test entry ($mode)"]);
        $insertedId = (int)$pdo->lastInsertId();
        $trace[] = "INSERT INTO activity_logs (id=$insertedId) -> executed inside transaction";

        if ($mode === 'rollback') {
            $pdo->rollBack();
            $trace[] = "ROLLBACK -> Transaction aborted; inserted row #$insertedId discarded";
        } else {
            $pdo->commit();
            $trace[] = "COMMIT -> Transaction persisted permanently (Durability)";
        }
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $trace[] = "Exception caught & rolled back: " . $ex->getMessage();
    }

    $afterCount = (int)$pdo->query("SELECT COUNT(*) FROM activity_logs")->fetchColumn();
    $demoOutput = [
        'mode' => $mode,
        'before' => $beforeCount,
        'after' => $afterCount,
        'trace' => $trace,
    ];
}

$tables = $pdo->query(
    "SELECT TABLE_NAME, ENGINE, TABLE_ROWS, TABLE_TYPE
     FROM information_schema.TABLES
     WHERE TABLE_SCHEMA = DATABASE()
     ORDER BY TABLE_TYPE, TABLE_NAME"
)->fetchAll();

$constraints = $pdo->query(
    "SELECT tc.TABLE_NAME, tc.CONSTRAINT_NAME, tc.CONSTRAINT_TYPE
     FROM information_schema.TABLE_CONSTRAINTS tc
     WHERE tc.TABLE_SCHEMA = DATABASE()
     ORDER BY tc.TABLE_NAME, tc.CONSTRAINT_TYPE"
)->fetchAll();

$logs = $pdo->query("SELECT * FROM activity_logs ORDER BY id DESC LIMIT 15")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">DBMS Architecture, 3NF &amp; ACID Inspector</h4>
        <small class="text-muted">Live metadata from <code>information_schema</code> and interactive COMMIT / ROLLBACK verification</small>
    </div>
</div>

<!-- Live ACID Demo -->
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-shield-check text-primary me-2"></i>Interactive ACID Transaction Tester (COMMIT vs ROLLBACK)</span>
        <span class="badge badge-soft-blue">Engine: InnoDB</span>
    </div>
    <div class="card-body">
        <p class="small text-muted">
            Click either button below to run a live InnoDB transaction with <code>SET TRANSACTION ISOLATION LEVEL SERIALIZABLE</code> and inspect row counts before &amp; after execution.
            For fee payment rollback tests, you can also use the <strong>Simulate Transaction ROLLBACK</strong> checkbox on any invoice's <a href="../fees/invoices.php">Collect Payment</a> screen.
        </p>
        <form method="post" class="d-flex flex-wrap gap-2 mb-3">
            <?= csrf_field() ?>
            <button name="demo_mode" value="rollback" class="btn btn-outline-danger btn-sm"><i class="bi bi-arrow-counterclockwise me-1"></i>Run ROLLBACK Test</button>
            <button name="demo_mode" value="commit" class="btn btn-outline-success btn-sm"><i class="bi bi-check2-circle me-1"></i>Run COMMIT Test</button>
        </form>

        <?php if ($demoOutput): ?>
        <div class="p-3 rounded-3 border <?= $demoOutput['mode'] === 'rollback' ? 'border-danger bg-danger-subtle' : 'border-success bg-success-subtle' ?>">
            <div class="fw-bold mb-2">
                Result: <?= strtoupper(e($demoOutput['mode'])) ?> &middot;
                Row Count Before: <code><?= $demoOutput['before'] ?></code> &rarr;
                Row Count After: <code><?= $demoOutput['after'] ?></code>
            </div>
            <ol class="mb-0 small font-monospace">
                <?php foreach ($demoOutput['trace'] as $line): ?>
                    <li><?= e($line) ?></li>
                <?php endforeach; ?>
            </ol>
        </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Tables &amp; SQL Views (InnoDB)</div>
            <div class="table-responsive" style="max-height: 380px;">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Name</th><th>Type</th><th>Engine</th><th>Approx Rows</th></tr></thead>
                    <tbody>
                    <?php foreach ($tables as $tb): ?>
                        <tr>
                            <td class="font-monospace small fw-semibold"><?= e($tb['TABLE_NAME']) ?></td>
                            <td><span class="badge bg-<?= $tb['TABLE_TYPE'] === 'VIEW' ? 'info' : 'light text-dark border' ?>"><?= e($tb['TABLE_TYPE']) ?></span></td>
                            <td><?= e($tb['ENGINE'] ?: '-') ?></td>
                            <td><?= $tb['TABLE_TYPE'] === 'VIEW' ? '-' : (int)$tb['TABLE_ROWS'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Enforced Constraints (PK, FK, UNIQUE, CHECK)</div>
            <div class="table-responsive" style="max-height: 380px;">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Table</th><th>Constraint</th><th>Type</th></tr></thead>
                    <tbody>
                    <?php foreach ($constraints as $c): ?>
                        <tr>
                            <td class="font-monospace small"><?= e($c['TABLE_NAME']) ?></td>
                            <td class="font-monospace small"><?= e($c['CONSTRAINT_NAME']) ?></td>
                            <td><span class="badge badge-soft-blue"><?= e($c['CONSTRAINT_TYPE']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Recent Transaction &amp; System Audit Logs</div>
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead><tr><th>Time</th><th>Actor</th><th>Module</th><th>Action</th><th>Description</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td class="small text-muted"><?= e($l['created_at']) ?></td>
                    <td class="small"><?= e($l['actor_type']) ?>: <?= e($l['actor_name'] ?? '-') ?></td>
                    <td><span class="badge badge-soft-blue"><?= e($l['module']) ?></span></td>
                    <td><?= status_badge($l['action'] === 'Rollback' ? 'Absent' : 'Present') ?> <span class="small ms-1"><?= e($l['action']) ?></span></td>
                    <td class="small"><?= e($l['description']) ?></td>
                </tr>
            <?php endforeach; if (!$logs): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No logs yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
