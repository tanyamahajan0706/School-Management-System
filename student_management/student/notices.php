<?php
require_once __DIR__ . '/../includes/student_auth_check.php';
$title = 'Notices & Announcements';

$st = $pdo->prepare(
    "SELECT n.*, cl.class_name
     FROM notices n
     LEFT JOIN classes cl ON cl.id = n.class_id
     WHERE n.is_active = 1 AND n.target_audience IN ('All','Students')
       AND (n.class_id IS NULL OR n.class_id = ?)
     ORDER BY FIELD(n.priority,'Urgent','Important','Normal'), n.id DESC"
);
$st->execute([(int)($currentStudent['class_id'] ?? 0)]);
$notices = $st->fetchAll();

include __DIR__ . '/../includes/header.php';
?>

<div class="d-grid gap-3">
    <?php foreach ($notices as $n): ?>
        <div class="card">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h5 class="fw-bold mb-0"><?= e($n['title']) ?></h5>
                    <div class="d-flex gap-2 align-items-center">
                        <?= status_badge($n['priority']) ?>
                        <small class="text-muted"><?= e(date('M d, Y', strtotime($n['created_at']))) ?></small>
                    </div>
                </div>
                <p class="mb-2"><?= nl2br(e($n['content'])) ?></p>
                <small class="text-muted">Audience: <?= e($n['target_audience']) ?><?= $n['class_name'] ? ' &middot; Class: ' . e($n['class_name']) : '' ?></small>
            </div>
        </div>
    <?php endforeach; if (!$notices): ?>
        <div class="card"><div class="card-body text-center text-muted py-4">No active notices right now.</div></div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
