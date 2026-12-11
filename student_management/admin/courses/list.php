<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Courses';
$rows = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.course_id=c.id) AS students FROM courses c ORDER BY c.course_name")->fetchAll();
include __DIR__ . '/../../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Courses &amp; Programs</h4>
        <small class="text-muted">Manage academic courses and base tuition structures</small>
    </div>
    <a class="btn btn-navy" href="add.php"><i class="bi bi-plus-lg me-1"></i>Add Course</a>
</div>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Code</th><th>Course Name</th><th>Duration</th><th>Base Fees</th><th>Enrolled Students</th><th width="160">Actions</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><span class="badge badge-soft-blue"><?= e($r['course_code']) ?></span></td>
                    <td class="fw-semibold"><?= e($r['course_name']) ?></td>
                    <td><?= e($r['duration'] ?: '-') ?></td>
                    <td><?= format_currency($r['fees']) ?></td>
                    <td><span class="badge bg-light text-dark border"><?= (int)$r['students'] ?></span></td>
                    <td>
                        <a class="btn btn-sm btn-outline-warning" href="edit.php?id=<?= (int)$r['id'] ?>"><i class="bi bi-pencil"></i> Edit</a>
                        <form method="post" action="delete.php" class="d-inline" onsubmit="return confirm('Delete this course?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; if (!$rows): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">No courses yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
