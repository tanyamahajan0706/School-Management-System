<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Academic Sessions';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['session_name'] ?? '');
        $start = trim($_POST['start_date'] ?? '');
        $end = trim($_POST['end_date'] ?? '');
        $makeCurrent = !empty($_POST['is_current']);

        if ($name === '') $errors[] = 'Session name is required (e.g. 2027-2028).';
        if (!$start || !$end || strtotime($end) <= strtotime($start)) {
            $errors[] = 'End date must be after start date.';
        }
        if (!$errors) {
            try {
                $pdo->beginTransaction();
                if ($makeCurrent) {
                    $pdo->exec("UPDATE academic_sessions SET is_current = 0");
                }
                $pdo->prepare("INSERT INTO academic_sessions (session_name, start_date, end_date, is_current) VALUES (?,?,?,?)")
                    ->execute([$name, $start, $end, $makeCurrent ? 1 : 0]);
                log_activity($pdo, 'Create', 'Academics', "Added academic session $name");
                $pdo->commit();
                flash("Academic session '$name' created.");
                redirect('/admin/academics/sessions.php');
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = $ex->getCode() == 23000 ? 'Session name already exists.' : $ex->getMessage();
            }
        }
    } elseif ($action === 'set_current') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->beginTransaction();
            $pdo->exec("UPDATE academic_sessions SET is_current = 0");
            $pdo->prepare("UPDATE academic_sessions SET is_current = 1 WHERE id = ?")->execute([$id]);
            log_activity($pdo, 'Update', 'Academics', "Switched active academic session to ID #$id");
            $pdo->commit();
            flash('Active academic session updated.');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('Failed to switch active session: ' . $ex->getMessage(), 'danger');
        }
        redirect('/admin/academics/sessions.php');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM academic_sessions WHERE id = ? AND is_current = 0")->execute([$id]);
            flash('Academic session deleted.');
        } catch (PDOException $ex) {
            flash('Cannot delete session linked to classes, students, or exams.', 'danger');
        }
        redirect('/admin/academics/sessions.php');
    }
}

$sessions = $pdo->query("SELECT s.*,
    (SELECT COUNT(*) FROM classes c WHERE c.session_id = s.id) AS total_classes,
    (SELECT COUNT(*) FROM students st WHERE st.session_id = s.id) AS total_students
    FROM academic_sessions s ORDER BY s.is_current DESC, s.start_date DESC")->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Academic Sessions</h4>
        <small class="text-muted">Manage school years and switch the active academic session</small>
    </div>
</div>

<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Add Academic Session</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Session Name *</label>
                        <input name="session_name" class="form-control" placeholder="e.g. 2027-2028" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Start Date *</label>
                        <input type="date" name="start_date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">End Date *</label>
                        <input type="date" name="end_date" class="form-control" required>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_current" id="makeCurr">
                        <label class="form-check-label" for="makeCurr">Set as Current Active Session</label>
                    </div>
                    <button class="btn btn-navy w-100"><i class="bi bi-plus-lg me-1"></i>Create Session</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">Configured Sessions</div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>Session</th><th>Duration</th><th>Classes</th><th>Students</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($sessions as $ses): ?>
                        <tr>
                            <td class="fw-bold"><?= e($ses['session_name']) ?></td>
                            <td><?= e($ses['start_date']) ?> &rarr; <?= e($ses['end_date']) ?></td>
                            <td><?= (int)$ses['total_classes'] ?></td>
                            <td><?= (int)$ses['total_students'] ?></td>
                            <td>
                                <?php if ($ses['is_current']): ?>
                                    <span class="badge text-bg-success">Current Active</span>
                                <?php else: ?>
                                    <span class="badge text-bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!$ses['is_current']): ?>
                                    <form method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="set_current">
                                        <input type="hidden" name="id" value="<?= (int)$ses['id'] ?>">
                                        <button class="btn btn-sm btn-outline-success">Set Active</button>
                                    </form>
                                    <form method="post" class="d-inline" onsubmit="return confirm('Delete this session?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int)$ses['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">Active</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
