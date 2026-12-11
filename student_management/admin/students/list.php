<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Students';

$q = trim($_GET['q'] ?? '');
$classFilter = (int)($_GET['class_id'] ?? 0);
$courseFilter = (int)($_GET['course_id'] ?? 0);
$statusFilter = trim($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$per = 10;

$sorts = [
    'id' => 's.id',
    'roll' => 's.roll_number',
    'admission' => 's.admission_no',
    'name' => 's.first_name',
    'class' => 'cl.class_name',
    'course' => 'c.course_name',
];
$sort = $_GET['sort'] ?? 'id';
if (!isset($sorts[$sort])) $sort = 'id';
$dir = ($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

$conds = [];
$params = [];
if ($q !== '') {
    $like = "%$q%";
    $conds[] = "(s.roll_number LIKE ? OR s.admission_no LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR s.email LIKE ? OR s.phone LIKE ?)";
    array_push($params, $like, $like, $like, $like, $like, $like);
}
if ($classFilter > 0) {
    $conds[] = "s.class_id = ?";
    $params[] = $classFilter;
}
if ($courseFilter > 0) {
    $conds[] = "s.course_id = ?";
    $params[] = $courseFilter;
}
if (in_array($statusFilter, ['Active', 'Inactive', 'Graduated'], true)) {
    $conds[] = "s.status = ?";
    $params[] = $statusFilter;
}

$where = $conds ? ('WHERE ' . implode(' AND ', $conds)) : '';

$st = $pdo->prepare("SELECT COUNT(*) FROM students s LEFT JOIN classes cl ON cl.id = s.class_id LEFT JOIN courses c ON c.id = s.course_id $where");
$st->execute($params);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $per));
$page = min($page, $pages);
$offset = ($page - 1) * $per;

$st = $pdo->prepare(
    "SELECT s.*, c.course_name, cl.class_name, sec.section_name
     FROM students s
     LEFT JOIN courses c ON c.id = s.course_id
     LEFT JOIN classes cl ON cl.id = s.class_id
     LEFT JOIN sections sec ON sec.id = s.section_id
     $where
     ORDER BY {$sorts[$sort]} $dir
     LIMIT $per OFFSET $offset"
);
$st->execute($params);
$rows = $st->fetchAll();

$classes = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();
$courses = $pdo->query("SELECT id, course_name FROM courses ORDER BY course_name")->fetchAll();

function sortlink(string $label, string $key): string {
    global $q, $classFilter, $courseFilter, $statusFilter, $sort, $dir;
    $nd = ($sort === $key && $dir === 'ASC') ? 'desc' : 'asc';
    $qs = http_build_query([
        'q' => $q, 'class_id' => $classFilter, 'course_id' => $courseFilter, 'status' => $statusFilter,
        'sort' => $key, 'dir' => $nd
    ]);
    return '<a class="text-decoration-none text-dark" href="?' . e($qs) . '">' . e($label) . '</a>';
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Student Directory</h4>
        <small class="text-muted">Manage admissions, class &amp; section placements, and student portal credentials</small>
    </div>
    <a class="btn btn-navy" href="add.php"><i class="bi bi-person-plus me-1"></i>Add Student</a>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form class="row g-2 align-items-end" method="get">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Search</label>
                <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Name, roll no, admission no, email, phone">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Class</label>
                <select name="class_id" class="form-select">
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $cl): ?>
                        <option value="<?= (int)$cl['id'] ?>" <?= $classFilter === (int)$cl['id'] ? 'selected' : '' ?>><?= e($cl['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Course</label>
                <select name="course_id" class="form-select">
                    <option value="">All Courses</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $courseFilter === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['course_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="">All Status</option>
                    <?php foreach (['Active', 'Inactive', 'Graduated'] as $stOpt): ?>
                        <option <?= $statusFilter === $stOpt ? 'selected' : '' ?>><?= $stOpt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button class="btn btn-primary flex-fill"><i class="bi bi-search me-1"></i>Filter</button>
                <a class="btn btn-outline-secondary" href="list.php" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th><?= sortlink('Roll No', 'roll') ?></th>
                    <th><?= sortlink('Admission No', 'admission') ?></th>
                    <th><?= sortlink('Name', 'name') ?></th>
                    <th><?= sortlink('Class / Section', 'class') ?></th>
                    <th><?= sortlink('Course', 'course') ?></th>
                    <th>Contact</th>
                    <th>Status</th>
                    <th width="190">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['roll_number']) ?></td>
                    <td><span class="badge badge-soft-blue"><?= e($r['admission_no'] ?? '-') ?></span></td>
                    <td>
                        <div class="fw-semibold"><?= e($r['first_name'] . ' ' . ($r['last_name'] ?? '')) ?></div>
                        <small class="text-muted"><?= e($r['email'] ?? '') ?></small>
                    </td>
                    <td>
                        <?= e($r['class_name'] ?? 'Unassigned') ?>
                        <?= !empty($r['section_name']) ? '<span class="badge bg-light text-dark border ms-1">' . e($r['section_name']) . '</span>' : '' ?>
                    </td>
                    <td><?= e($r['course_name'] ?? '-') ?></td>
                    <td><?= e($r['phone'] ?? '-') ?></td>
                    <td><?= status_badge($r['status'] ?? 'Active') ?></td>
                    <td>
                        <a class="btn btn-sm btn-outline-primary" href="view.php?id=<?= (int)$r['id'] ?>" title="View Profile"><i class="bi bi-eye"></i></a>
                        <a class="btn btn-sm btn-outline-warning" href="edit.php?id=<?= (int)$r['id'] ?>" title="Edit"><i class="bi bi-pencil"></i></a>
                        <form method="post" action="delete.php" class="d-inline" onsubmit="return confirm('Delete this student record?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; if (!$rows): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No students found matching your criteria.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pages > 1): ?>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
        <small class="text-muted">Showing <?= count($rows) ?> of <?= $total ?> student(s)</small>
        <nav>
            <ul class="pagination pagination-sm mb-0">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= e(http_build_query(['q' => $q, 'class_id' => $classFilter, 'course_id' => $courseFilter, 'status' => $statusFilter, 'sort' => $sort, 'dir' => strtolower($dir), 'page' => $i])) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
