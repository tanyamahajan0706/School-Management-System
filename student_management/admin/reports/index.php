<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$tab = $_GET['tab'] ?? 'students';
if (!in_array($tab, ['students', 'attendance', 'fees', 'exams'], true)) $tab = 'students';
$classId = (int)($_GET['class_id'] ?? 0);

// Handle CSV export cleanly before any HTML output
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="sms_report_' . $tab . '_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');

    if ($tab === 'students') {
        fputcsv($out, ['Roll No', 'Admission No', 'Full Name', 'Class', 'Section', 'Course', 'Email', 'Phone', 'Status']);
        $sql = "SELECT roll_number, admission_no, full_name, class_name, section_name, course_name, email, phone, status FROM v_student_directory" . ($classId ? " WHERE class_id = $classId" : "") . " ORDER BY roll_number";
        foreach ($pdo->query($sql)->fetchAll() as $r) fputcsv($out, $r);
    } elseif ($tab === 'attendance') {
        fputcsv($out, ['Roll No', 'Student', 'Class', 'Total Days', 'Present', 'Absent', 'Leave', 'Attendance %']);
        $sql = "SELECT roll_number, full_name, class_name, total_days, present_days, absent_days, leave_days, attendance_percentage FROM v_student_attendance_summary" . ($classId ? " WHERE class_id = $classId" : "") . " ORDER BY attendance_percentage DESC";
        foreach ($pdo->query($sql)->fetchAll() as $r) fputcsv($out, $r);
    } elseif ($tab === 'fees') {
        fputcsv($out, ['Invoice No', 'Roll No', 'Student', 'Class', 'Title', 'Total', 'Paid', 'Pending', 'Due Date', 'Status']);
        foreach ($pdo->query("SELECT invoice_no, roll_number, student_name, class_name, title, total_amount, paid_amount, pending_amount, due_date, effective_status FROM v_fee_invoice_summary ORDER BY id DESC")->fetchAll() as $r) fputcsv($out, $r);
    } else {
        fputcsv($out, ['Exam', 'Date', 'Roll No', 'Student', 'Class', 'Obtained', 'Total', 'Percentage', 'Grade', 'Status']);
        foreach ($pdo->query("SELECT exam_name, exam_date, roll_number, student_name, class_name, obtained_marks, total_marks, percentage, grade, status FROM v_exam_result_summary ORDER BY exam_date DESC, percentage DESC")->fetchAll() as $r) fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

$classes = $pdo->query("SELECT id, class_name FROM classes ORDER BY class_name")->fetchAll();

// Queries using SQL Views, Joins, Subqueries & Aggregations
$studentReport = $pdo->query(
    "SELECT d.*,
     (SELECT COALESCE(a.attendance_percentage, 0) FROM v_student_attendance_summary a WHERE a.student_id = d.id) AS att_pct,
     (SELECT COALESCE(SUM(f.pending_amount), 0) FROM v_fee_invoice_summary f WHERE f.student_id = d.id) AS pending_fee
     FROM v_student_directory d" . ($classId ? " WHERE d.class_id = $classId" : "") . " ORDER BY d.roll_number"
)->fetchAll();

$attendanceReport = $pdo->query(
    "SELECT * FROM v_student_attendance_summary" . ($classId ? " WHERE class_id = $classId" : "") . " ORDER BY attendance_percentage DESC, roll_number"
)->fetchAll();

$feeReport = $pdo->query("SELECT * FROM v_fee_invoice_summary ORDER BY FIELD(effective_status,'Overdue','Pending','Partial','Paid'), id DESC")->fetchAll();
$feeClassAgg = $pdo->query(
    "SELECT COALESCE(cl.class_name, 'Unassigned') AS class_name,
            COUNT(fi.id) AS invoices,
            COALESCE(SUM(fi.total_amount),0) AS billed,
            COALESCE(SUM(fi.paid_amount),0) AS collected,
            COALESCE(SUM(fi.total_amount - fi.paid_amount),0) AS pending
     FROM fee_invoices fi
     JOIN students s ON s.id = fi.student_id
     LEFT JOIN classes cl ON cl.id = s.class_id
     GROUP BY cl.class_name"
)->fetchAll();

$examReport = $pdo->query("SELECT * FROM v_exam_result_summary ORDER BY exam_date DESC, percentage DESC")->fetchAll();

$title = 'Reports Center';
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <div>
        <h4 class="fw-bold mb-0">Reports &amp; Analytics Center</h4>
        <small class="text-muted">SQL Views, Multi-table Joins, Subqueries, and Aggregate Reports</small>
    </div>
    <div class="d-flex gap-2">
        <a href="?tab=<?= e($tab) ?>&class_id=<?= $classId ?>&export=csv" class="btn btn-outline-success btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV</a>
        <button onclick="window.print()" class="btn btn-navy btn-sm"><i class="bi bi-printer me-1"></i>Print Report</button>
    </div>
</div>

<ul class="nav nav-pills gap-2 mb-3 no-print">
    <li class="nav-item"><a class="nav-link <?= $tab === 'students' ? 'active' : 'bg-white border' ?>" href="?tab=students&class_id=<?= $classId ?>">Student Report</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'attendance' ? 'active' : 'bg-white border' ?>" href="?tab=attendance&class_id=<?= $classId ?>">Attendance Report</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'fees' ? 'active' : 'bg-white border' ?>" href="?tab=fees">Fee &amp; Overdue Report</a></li>
    <li class="nav-item"><a class="nav-link <?= $tab === 'exams' ? 'active' : 'bg-white border' ?>" href="?tab=exams">Examination Report</a></li>
</ul>

<?php if ($tab === 'students' || $tab === 'attendance'): ?>
<div class="card mb-3 no-print">
    <div class="card-body py-2">
        <form method="get" class="d-flex align-items-center gap-2">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <label class="small fw-semibold">Filter by Class:</label>
            <select name="class_id" class="form-select form-select-sm" style="width:220px;" onchange="this.form.submit()">
                <option value="">All Classes</option>
                <?php foreach ($classes as $cl): ?>
                    <option value="<?= (int)$cl['id'] ?>" <?= $classId === (int)$cl['id'] ? 'selected' : '' ?>><?= e($cl['class_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>
</div>
<?php endif; ?>

<?php if ($tab === 'students'): ?>
<div class="card">
    <div class="card-header">Comprehensive Student Report (View + Correlated Subqueries)</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Roll</th><th>Admission</th><th>Name</th><th>Class / Sec</th><th>Course</th><th>Attendance %</th><th>Pending Fee</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($studentReport as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['roll_number']) ?></td>
                    <td><?= e($r['admission_no'] ?? '-') ?></td>
                    <td class="fw-semibold"><?= e($r['full_name']) ?></td>
                    <td><?= e($r['class_name'] ?? '-') ?><?= $r['section_name'] ? ' - ' . e($r['section_name']) : '' ?></td>
                    <td><?= e($r['course_name'] ?? '-') ?></td>
                    <td><?= number_format((float)$r['att_pct'], 1) ?>%</td>
                    <td class="<?= (float)$r['pending_fee'] > 0 ? 'text-danger fw-semibold' : 'text-success' ?>"><?= format_currency($r['pending_fee']) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($tab === 'attendance'): ?>
<div class="card">
    <div class="card-header">Attendance Percentage Report (<code>v_student_attendance_summary</code>)</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Roll</th><th>Student</th><th>Class</th><th>Total Days</th><th>Present</th><th>Absent</th><th>Leave</th><th>Percentage</th></tr></thead>
            <tbody>
            <?php foreach ($attendanceReport as $r): ?>
                <tr>
                    <td><?= e($r['roll_number']) ?></td>
                    <td class="fw-semibold"><?= e($r['full_name']) ?></td>
                    <td><?= e($r['class_name'] ?? '-') ?></td>
                    <td><?= (int)$r['total_days'] ?></td>
                    <td class="text-success"><?= (int)$r['present_days'] ?></td>
                    <td class="text-danger"><?= (int)$r['absent_days'] ?></td>
                    <td class="text-warning"><?= (int)$r['leave_days'] ?></td>
                    <td class="fw-bold"><?= number_format((float)$r['attendance_percentage'], 1) ?>%</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php elseif ($tab === 'fees'): ?>
<div class="card mb-3">
    <div class="card-header">Class-wise Fee Collection Summary (SQL <code>GROUP BY</code> + Aggregate Functions)</div>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Class</th><th>Invoices</th><th>Total Billed</th><th>Collected</th><th>Pending</th></tr></thead>
            <tbody>
            <?php foreach ($feeClassAgg as $fc): ?>
                <tr>
                    <td class="fw-semibold"><?= e($fc['class_name']) ?></td>
                    <td><?= (int)$fc['invoices'] ?></td>
                    <td><?= format_currency($fc['billed']) ?></td>
                    <td class="text-success fw-semibold"><?= format_currency($fc['collected']) ?></td>
                    <td class="text-danger fw-semibold"><?= format_currency($fc['pending']) ?></td>
                </tr>
            <?php endforeach; if (!$feeClassAgg): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No fee invoices generated yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header">Detailed Fee &amp; Defaulters Report</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Invoice</th><th>Student</th><th>Title</th><th>Total</th><th>Paid</th><th>Pending</th><th>Due Date</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($feeReport as $fr): ?>
                <tr>
                    <td><?= e($fr['invoice_no'] ?: ('#' . $fr['id'])) ?></td>
                    <td class="fw-semibold"><?= e($fr['student_name']) ?> (<?= e($fr['roll_number']) ?>)</td>
                    <td><?= e($fr['title']) ?></td>
                    <td><?= format_currency($fr['total_amount']) ?></td>
                    <td class="text-success"><?= format_currency($fr['paid_amount']) ?></td>
                    <td class="text-danger fw-semibold"><?= format_currency($fr['pending_amount']) ?></td>
                    <td><?= e($fr['due_date'] ?: '-') ?></td>
                    <td><?= status_badge($fr['effective_status']) ?></td>
                </tr>
            <?php endforeach; if (!$feeReport): ?>
                <tr><td colspan="8" class="text-center text-muted py-3">No fee records available.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php else: ?>
<div class="card">
    <div class="card-header">Examination Results Report (<code>v_exam_result_summary</code>)</div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Exam</th><th>Date</th><th>Roll</th><th>Student</th><th>Class</th><th>Marks</th><th>%</th><th>Grade</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($examReport as $er): ?>
                <tr>
                    <td class="fw-semibold"><?= e($er['exam_name']) ?></td>
                    <td><?= e($er['exam_date'] ?: '-') ?></td>
                    <td><?= e($er['roll_number']) ?></td>
                    <td><?= e($er['student_name']) ?></td>
                    <td><?= e($er['class_name'] ?? '-') ?></td>
                    <td><?= e($er['obtained_marks']) ?> / <?= e($er['total_marks']) ?></td>
                    <td class="fw-semibold"><?= e($er['percentage']) ?>%</td>
                    <td><span class="badge badge-soft-blue"><?= e($er['grade']) ?></span></td>
                    <td><?= status_badge($er['status'] ?? ($er['grade'] === 'F' ? 'Fail' : 'Pass')) ?></td>
                </tr>
            <?php endforeach; if (!$examReport): ?>
                <tr><td colspan="9" class="text-center text-muted py-3">No exam results recorded yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
