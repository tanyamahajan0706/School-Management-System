<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$title = 'Mark Attendance';

$date = trim($_GET['date'] ?? $_POST['attendance_date'] ?? date('Y-m-d'));
if (!strtotime($date)) $date = date('Y-m-d');
$classId = (int)($_GET['class_id'] ?? $_POST['filter_class_id'] ?? 0);
$sectionId = (int)($_GET['section_id'] ?? $_POST['filter_section_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $statuses = $_POST['status'] ?? [];
    $remarks = $_POST['remarks'] ?? [];
    $studentClasses = $_POST['student_class_id'] ?? [];

    if (!empty($statuses)) {
        try {
            $pdo->beginTransaction();
            $stUpsert = $pdo->prepare(
                "INSERT INTO attendance (student_id, attendance_date, status, class_id, remarks, marked_by)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    status = VALUES(status),
                    class_id = VALUES(class_id),
                    remarks = VALUES(remarks),
                    marked_by = VALUES(marked_by)"
            );
            $count = 0;
            foreach ($statuses as $sid => $val) {
                $sid = (int)$sid;
                if ($sid <= 0 || !in_array($val, ['Present', 'Absent', 'Leave'], true)) continue;
                $cls = !empty($studentClasses[$sid]) ? (int)$studentClasses[$sid] : null;
                $rem = trim($remarks[$sid] ?? '') ?: null;
                $stUpsert->execute([$sid, $date, $val, $cls, $rem, (int)$_SESSION['admin_id']]);
                $count++;
            }
            log_activity($pdo, 'Attendance', 'Attendance', "Marked attendance for $count student(s) on $date");
            $pdo->commit();
            flash("Attendance saved for $count student(s) on $date.");
            redirect('/admin/attendance/mark.php?' . http_build_query(['date' => $date, 'class_id' => $classId, 'section_id' => $sectionId]));
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('Failed to save attendance (Transaction rolled back): ' . $ex->getMessage(), 'danger');
        }
    }
}

$classes = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();
$sections = $pdo->query("SELECT id, class_id, section_name FROM sections ORDER BY section_name")->fetchAll();

$conds = ["s.status = 'Active'"];
$params = [$date];
if ($classId > 0) {
    $conds[] = "s.class_id = ?";
    $params[] = $classId;
}
if ($sectionId > 0) {
    $conds[] = "s.section_id = ?";
    $params[] = $sectionId;
}
$where = 'WHERE ' . implode(' AND ', $conds);

$st = $pdo->prepare(
    "SELECT s.id, s.roll_number, s.first_name, s.last_name, s.class_id, cl.class_name, sec.section_name,
            a.status AS current_status, a.remarks AS current_remarks
     FROM students s
     LEFT JOIN classes cl ON cl.id = s.class_id
     LEFT JOIN sections sec ON sec.id = s.section_id
     LEFT JOIN attendance a ON a.student_id = s.id AND a.attendance_date = ?
     $where
     ORDER BY s.roll_number"
);
$st->execute($params);
$students = $st->fetchAll();

include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Daily Attendance</h4>
        <small class="text-muted">Mark Present, Absent, or Leave using transactional upsert</small>
    </div>
    <div class="btn-group">
        <a href="mark.php" class="btn btn-navy btn-sm">Mark Attendance</a>
        <a href="report.php" class="btn btn-outline-primary btn-sm">Attendance Reports &amp; %</a>
    </div>
</div>

<div class="card mb-3">
    <div class="card-body">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Attendance Date</label>
                <input type="date" name="date" class="form-control" value="<?= e($date) ?>" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Class</label>
                <select name="class_id" class="form-select" data-class-select>
                    <option value="">All Classes</option>
                    <?php foreach ($classes as $cl): ?>
                        <option value="<?= (int)$cl['id'] ?>" <?= $classId === (int)$cl['id'] ? 'selected' : '' ?>><?= e($cl['class_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Section</label>
                <select name="section_id" class="form-select" data-section-select data-selected="<?= $sectionId ?>">
                    <option value="">All Sections</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-fill"><i class="bi bi-funnel me-1"></i>Load Students</button>
                <a class="btn btn-outline-secondary" href="mark.php">Today</a>
            </div>
        </form>
    </div>
</div>

<form method="post" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="attendance_date" value="<?= e($date) ?>">
    <input type="hidden" name="filter_class_id" value="<?= $classId ?>">
    <input type="hidden" name="filter_section_id" value="<?= $sectionId ?>">

    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span>Attendance Sheet for <strong><?= e($date) ?></strong> (<?= count($students) ?> students)</span>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-success" data-mark-all="Present">Mark All Present</button>
            <button type="button" class="btn btn-sm btn-outline-danger" data-mark-all="Absent">Mark All Absent</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr><th>Roll No</th><th>Student Name</th><th>Class / Section</th><th>Status</th><th>Remarks</th></tr>
            </thead>
            <tbody>
            <?php foreach ($students as $stRow): $sid = (int)$stRow['id']; $cur = $stRow['current_status'] ?? 'Present'; ?>
                <tr>
                    <td class="fw-semibold"><?= e($stRow['roll_number']) ?></td>
                    <td class="fw-semibold"><?= e($stRow['first_name'] . ' ' . ($stRow['last_name'] ?? '')) ?></td>
                    <td>
                        <?= e($stRow['class_name'] ?? 'Unassigned') ?>
                        <?= $stRow['section_name'] ? ' - ' . e($stRow['section_name']) : '' ?>
                        <input type="hidden" name="student_class_id[<?= $sid ?>]" value="<?= (int)($stRow['class_id'] ?? 0) ?>">
                    </td>
                    <td>
                        <div class="btn-group btn-group-sm" role="group">
                            <?php foreach (['Present' => 'success', 'Absent' => 'danger', 'Leave' => 'warning'] as $opt => $color): ?>
                                <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="att_<?= $sid ?>_<?= $opt ?>" value="<?= $opt ?>" <?= $cur === $opt ? 'checked' : '' ?>>
                                <label class="btn btn-outline-<?= $color ?>" for="att_<?= $sid ?>_<?= $opt ?>"><?= $opt ?></label>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    <td>
                        <input name="remarks[<?= $sid ?>]" class="form-control form-control-sm" placeholder="Optional note" value="<?= e($stRow['current_remarks'] ?? '') ?>">
                    </td>
                </tr>
            <?php endforeach; if (!$students): ?>
                <tr><td colspan="5" class="text-center text-muted py-4">No active students found for this filter.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($students): ?>
    <div class="card-footer bg-white d-flex justify-content-end">
        <button class="btn btn-navy px-4"><i class="bi bi-check2-circle me-1"></i>Save Attendance</button>
    </div>
    <?php endif; ?>
</form>

<script>
window.SMS_SECTIONS = <?= json_encode($sections, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
