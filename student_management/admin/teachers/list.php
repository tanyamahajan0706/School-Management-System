<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Teachers';

$q = trim($_GET['q'] ?? '');
$statusFilter = trim($_GET['status'] ?? '');
$conds = [];
$params = [];

if ($q !== '') {
    $like = "%$q%";
    $conds[] = "(t.employee_code LIKE ? OR t.first_name LIKE ? OR t.last_name LIKE ? OR t.email LIKE ? OR t.specialization LIKE ?)";
    array_push($params, $like, $like, $like, $like, $like);
}
if (in_array($statusFilter, ['Active', 'On Leave', 'Inactive'], true)) {
    $conds[] = "t.status = ?";
    $params[] = $statusFilter;
}
$where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';

$st = $pdo->prepare(
    "SELECT t.*,
     (SELECT COUNT(*) FROM class_subjects cs WHERE cs.teacher_id = t.id) AS assigned_subjects
     FROM teachers t
     $where
     ORDER BY t.id DESC"
);
$st->execute($params);
$rows = $st->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Teacher Management</h4>
        <small class="text-muted">Manage faculty profiles, qualifications, specializations, and subject assignments</small>
    </div>
    <a class="btn btn-navy" href="add.php"><i class="bi bi-person-plus me-1"></i>Add Teacher</a>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form class="row g-2 align-items-end" method="get">
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Search</label>
                <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Employee code, name, email, or specialization">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <?php foreach (['Active', 'On Leave', 'Inactive'] as $stOpt): ?>
                        <option <?= $statusFilter === $stOpt ? 'selected' : '' ?>><?= $stOpt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-fill"><i class="bi bi-search me-1"></i>Filter</button>
                <a class="btn btn-outline-secondary" href="list.php"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Emp Code</th>
                    <th>Teacher Name</th>
                    <th>Qualification &amp; Specialization</th>
                    <th>Contact</th>
                    <th>Subjects</th>
                    <th>Status</th>
                    <th width="180">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><span class="badge badge-soft-blue"><?= e($r['employee_code']) ?></span></td>
                    <td>
                        <div class="fw-semibold"><?= e($r['first_name'] . ' ' . ($r['last_name'] ?? '')) ?></div>
                        <small class="text-muted"><?= e($r['email']) ?></small>
                    </td>
                    <td>
                        <div><?= e($r['qualification'] ?: '-') ?></div>
                        <small class="text-muted"><?= e($r['specialization'] ?: '') ?></small>
                    </td>
                    <td><?= e($r['phone'] ?: '-') ?></td>
                    <td><span class="badge bg-light text-dark border"><?= (int)$r['assigned_subjects'] ?> assigned</span></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td>
                        <a class="btn btn-sm btn-outline-primary" href="view.php?id=<?= (int)$r['id'] ?>" title="View"><i class="bi bi-eye"></i></a>
                        <a class="btn btn-sm btn-outline-warning" href="edit.php?id=<?= (int)$r['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form method="post" action="delete.php" class="d-inline" onsubmit="return confirm('Delete this teacher profile?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; if (!$rows): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">No teachers found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
