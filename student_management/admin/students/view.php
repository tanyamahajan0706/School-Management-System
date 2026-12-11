<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM v_student_directory WHERE id = ?");
$st->execute([$id]);
$student = $st->fetch();
if (!$student) {
    flash('Student not found.', 'danger');
    redirect('/admin/students/list.php');
}

$stAtt = $pdo->prepare("SELECT * FROM v_student_attendance_summary WHERE student_id = ?");
$stAtt->execute([$id]);
$att = $stAtt->fetch();

$stInv = $pdo->prepare("SELECT * FROM v_fee_invoice_summary WHERE student_id = ? ORDER BY id DESC");
$stInv->execute([$id]);
$invoices = $stInv->fetchAll();

$stRes = $pdo->prepare("SELECT * FROM v_exam_result_summary WHERE student_id = ? ORDER BY exam_date DESC, id DESC");
$stRes->execute([$id]);
$results = $stRes->fetchAll();

$title = 'Student Profile: ' . $student['full_name'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0"><?= e($student['full_name']) ?></h4>
        <small class="text-muted">Roll: <?= e($student['roll_number']) ?> &middot; Admission: <?= e($student['admission_no'] ?? '-') ?></small>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-warning btn-sm" href="edit.php?id=<?= (int)$student['id'] ?>"><i class="bi bi-pencil me-1"></i>Edit</a>
        <a class="btn btn-outline-secondary btn-sm" href="list.php"><i class="bi bi-arrow-left me-1"></i>Back</a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Personal &amp; Admission Details</div>
            <div class="card-body">
                <table class="table table-sm table-borderless mb-0">
                    <tr><th class="text-muted" width="40%">Status</th><td><?= status_badge($student['status'] ?? 'Active') ?></td></tr>
                    <tr><th class="text-muted">Roll Number</th><td class="fw-semibold"><?= e($student['roll_number']) ?></td></tr>
                    <tr><th class="text-muted">Admission No</th><td><?= e($student['admission_no'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Admission Date</th><td><?= e($student['admission_date'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Session</th><td><?= e($student['session_name'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Course</th><td><?= e($student['course_name'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Class / Section</th><td><?= e($student['class_name'] ?? '-') ?><?= $student['section_name'] ? ' - Sec ' . e($student['section_name']) : '' ?></td></tr>
                    <tr><th class="text-muted">Gender / DOB</th><td><?= e($student['gender'] ?? '-') ?> &middot; <?= e($student['dob'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Email</th><td><?= e($student['email'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Phone</th><td><?= e($student['phone'] ?? '-') ?></td></tr>
                    <tr><th class="text-muted">Guardian</th><td><?= e($student['guardian_name'] ?? '-') ?> <?= $student['guardian_phone'] ? '(' . e($student['guardian_phone']) . ')' : '' ?></td></tr>
                    <tr><th class="text-muted">Address</th><td><?= e($student['address'] ?? '-') ?></td></tr>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="card kpi-card navy">
                    <div class="card-body">
                        <div class="small text-muted fw-semibold">Attendance</div>
                        <div class="fs-3 fw-bold"><?= number_format((float)($att['attendance_percentage'] ?? 0), 1) ?>%</div>
                        <small class="text-muted"><?= (int)($att['present_days'] ?? 0) ?> / <?= (int)($att['total_days'] ?? 0) ?> days</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card kpi-card teal">
                    <div class="card-body">
                        <div class="small text-muted fw-semibold">Invoices</div>
                        <div class="fs-3 fw-bold"><?= count($invoices) ?></div>
                        <small class="text-muted">Total Fee Records</small>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card kpi-card sky">
                    <div class="card-body">
                        <div class="small text-muted fw-semibold">Exams Taken</div>
                        <div class="fs-3 fw-bold"><?= count($results) ?></div>
                        <small class="text-muted">Published Results</small>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Fee Invoices</span>
                <a href="<?= BASE_URL ?>/admin/fees/invoices.php?student_id=<?= (int)$student['id'] ?>" class="btn btn-sm btn-outline-primary">Manage Fees</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Invoice</th><th>Total</th><th>Paid</th><th>Pending</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($invoices as $inv): ?>
                        <tr>
                            <td><?= e($inv['invoice_no'] ?: ('#' . $inv['id'])) ?></td>
                            <td><?= format_currency($inv['total_amount']) ?></td>
                            <td class="text-success"><?= format_currency($inv['paid_amount']) ?></td>
                            <td class="text-danger"><?= format_currency($inv['pending_amount']) ?></td>
                            <td><?= status_badge($inv['effective_status']) ?></td>
                            <td>
                                <?php if ((float)$inv['pending_amount'] > 0): ?>
                                    <a href="<?= BASE_URL ?>/admin/fees/pay.php?invoice_id=<?= (int)$inv['id'] ?>" class="btn btn-xs btn-sm btn-primary">Pay</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; if (!$invoices): ?>
                        <tr><td colspan="6" class="text-center text-muted py-2">No fee invoices found.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Examination Results</div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Exam</th><th>Marks</th><th>%</th><th>Grade</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($results as $res): ?>
                        <tr>
                            <td><?= e($res['exam_name']) ?></td>
                            <td><?= e($res['obtained_marks']) ?> / <?= e($res['total_marks']) ?></td>
                            <td><?= e($res['percentage']) ?>%</td>
                            <td class="fw-bold"><?= e($res['grade']) ?></td>
                            <td><?= status_badge($res['status'] ?? ($res['grade'] === 'F' ? 'Fail' : 'Pass')) ?></td>
                            <td><a href="<?= BASE_URL ?>/admin/exams/report_card.php?exam_id=<?= (int)$res['exam_id'] ?>&student_id=<?= (int)$student['id'] ?>" class="btn btn-sm btn-outline-primary">Card</a></td>
                        </tr>
                    <?php endforeach; if (!$results): ?>
                        <tr><td colspan="6" class="text-center text-muted py-2">No exam results yet.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
