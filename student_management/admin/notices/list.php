<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Notices & Announcements';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $nTitle = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $audience = $_POST['target_audience'] ?? 'All';
        $priority = $_POST['priority'] ?? 'Normal';
        $classId = ($_POST['class_id'] ?? '') !== '' ? (int)$_POST['class_id'] : null;

        if ($nTitle === '' || $content === '') $errors[] = 'Title and content are required.';
        if (!in_array($audience, ['All', 'Students', 'Teachers'], true)) $audience = 'All';
        if (!in_array($priority, ['Normal', 'Important', 'Urgent'], true)) $priority = 'Normal';

        if (!$errors) {
            $pdo->prepare(
                "INSERT INTO notices (title, content, target_audience, class_id, priority, is_active, published_by)
                 VALUES (?, ?, ?, ?, ?, 1, ?)"
            )->execute([$nTitle, $content, $audience, $classId, $priority, (int)$_SESSION['admin_id']]);
            log_activity($pdo, 'Create', 'Notices', "Published notice '$nTitle'");
            flash('Notice published successfully.');
            redirect('/admin/notices/list.php');
        }
    } elseif ($action === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("UPDATE notices SET is_active = 1 - is_active WHERE id = ?")->execute([$id]);
        flash('Notice status updated.');
        redirect('/admin/notices/list.php');
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare("DELETE FROM notices WHERE id = ?")->execute([$id]);
        log_activity($pdo, 'Delete', 'Notices', "Deleted notice #$id");
        flash('Notice deleted.');
        redirect('/admin/notices/list.php');
    }
}

$classes = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();
$notices = $pdo->query(
    "SELECT n.*, cl.class_name, a.name AS author_name
     FROM notices n
     LEFT JOIN classes cl ON cl.id = n.class_id
     LEFT JOIN admins a ON a.id = n.published_by
     ORDER BY n.id DESC"
)->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Notices &amp; Announcements</h4>
        <small class="text-muted">Publish school-wide or class-specific announcements visible in the Student Portal</small>
    </div>
</div>

<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Publish New Notice</div>
            <div class="card-body">
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Title *</label>
                        <input name="title" class="form-control" placeholder="e.g. Exam Schedule Released" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Audience</label>
                            <select name="target_audience" class="form-select">
                                <option>All</option>
                                <option>Students</option>
                                <option>Teachers</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Priority</label>
                            <select name="priority" class="form-select">
                                <option>Normal</option>
                                <option>Important</option>
                                <option>Urgent</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Specific Class (Optional)</label>
                        <select name="class_id" class="form-select">
                            <option value="">All Classes</option>
                            <?php foreach ($classes as $cl): ?>
                                <option value="<?= (int)$cl['id'] ?>"><?= e($cl['class_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Message *</label>
                        <textarea name="content" class="form-control" rows="4" required></textarea>
                    </div>
                    <button class="btn btn-navy w-100"><i class="bi bi-megaphone me-1"></i>Publish Notice</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="d-grid gap-3">
            <?php foreach ($notices as $n): ?>
                <div class="card <?= !$n['is_active'] ? 'opacity-75' : '' ?>">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                            <div>
                                <h6 class="fw-bold mb-0"><?= e($n['title']) ?></h6>
                                <small class="text-muted">
                                    By <?= e($n['author_name'] ?? 'Admin') ?> &middot; <?= e(date('M d, Y H:i', strtotime($n['created_at']))) ?>
                                    &middot; Audience: <?= e($n['target_audience']) ?>
                                    <?= $n['class_name'] ? ' (' . e($n['class_name']) . ')' : '' ?>
                                </small>
                            </div>
                            <div class="d-flex gap-1 align-items-center">
                                <?= status_badge($n['priority']) ?>
                                <span class="badge text-bg-<?= $n['is_active'] ? 'success' : 'secondary' ?>"><?= $n['is_active'] ? 'Active' : 'Archived' ?></span>
                            </div>
                        </div>
                        <p class="small mb-3"><?= nl2br(e($n['content'])) ?></p>
                        <div class="d-flex gap-2">
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                <button class="btn btn-sm btn-outline-primary"><?= $n['is_active'] ? 'Archive' : 'Activate' ?></button>
                            </form>
                            <form method="post" onsubmit="return confirm('Delete this notice?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; if (!$notices): ?>
                <div class="card"><div class="card-body text-center text-muted py-4">No notices published yet.</div></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
