<?php
require_once __DIR__ . '/../../includes/auth_check.php';

$examId = (int)($_GET['exam_id'] ?? $_POST['exam_id'] ?? 0);
$st = $pdo->prepare("SELECT e.*, cl.class_name FROM exams e LEFT JOIN classes cl ON cl.id = e.class_id WHERE e.id = ?");
$st->execute([$examId]);
$exam = $st->fetch();
if (!$exam) {
    flash('Examination not found.', 'danger');
    redirect('/admin/exams/list.php');
}

$stEs = $pdo->prepare(
    "SELECT es.*, s.subject_code, s.subject_name
     FROM exam_subjects es
     JOIN subjects s ON s.id = es.subject_id
     WHERE es.exam_id = ?
     ORDER BY s.subject_code"
);
$stEs->execute([$examId]);
$examSubjects = $stEs->fetchAll();

// Fetch eligible students (class-scoped if exam has class_id, else all active students)
if (!empty($exam['class_id'])) {
    $stStuds = $pdo->prepare("SELECT id, roll_number, full_name, class_name, section_name FROM v_student_directory WHERE status='Active' AND class_id = ? ORDER BY roll_number");
    $stStuds->execute([(int)$exam['class_id']]);
} else {
    $stStuds = $pdo->query("SELECT id, roll_number, full_name, class_name, section_name FROM v_student_directory WHERE status='Active' ORDER BY roll_number");
}
$students = $stStuds->fetchAll();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $examSubjects) {
    csrf_check();
    $marksInput = $_POST['marks'] ?? [];

    try {
        $pdo->beginTransaction();
        $stUpsertMark = $pdo->prepare(
            "INSERT INTO exam_marks (exam_id, student_id, subject_id, obtained_marks)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE obtained_marks = VALUES(obtained_marks)"
        );
        $stUpsertResult = $pdo->prepare(
            "INSERT INTO results (student_id, exam_id, obtained_marks, percentage, grade, status)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                obtained_marks = VALUES(obtained_marks),
                percentage = VALUES(percentage),
                grade = VALUES(grade),
                status = VALUES(status)"
        );

        $savedStudents = 0;
        $totalMax = array_sum(array_map(fn($x) => (float)$x['max_marks'], $examSubjects));
        if ($totalMax <= 0) $totalMax = (float)$exam['total_marks'];

        foreach ($marksInput as $sid => $subMap) {
            $sid = (int)$sid;
            if ($sid <= 0 || !is_array($subMap)) continue;

            $anyEntered = false;
            $obtainedTotal = 0.0;
            $allSubjectsPassed = true;

            foreach ($examSubjects as $es) {
                $subId = (int)$es['subject_id'];
                $raw = trim($subMap[$subId] ?? '');
                if ($raw === '') continue;
                $anyEntered = true;
                $score = round((float)$raw, 2);
                if ($score < 0 || $score > (float)$es['max_marks']) {
                    throw new RuntimeException("Invalid mark ($score) for student #$sid in {$es['subject_name']} (Max: {$es['max_marks']}).");
                }
                if ($score < (float)$es['pass_marks']) {
                    $allSubjectsPassed = false;
                }
                $obtainedTotal += $score;
                $stUpsertMark->execute([$examId, $sid, $subId, $score]);
            }

            if ($anyEntered) {
                $pct = round(($obtainedTotal * 100.0) / $totalMax, 2);
                $calc = calculate_grade($pct, (float)$exam['passing_percentage'], $allSubjectsPassed);
                $stUpsertResult->execute([$sid, $examId, $obtainedTotal, $pct, $calc['grade'], $calc['status']]);
                $savedStudents++;
            }
        }

        log_activity($pdo, 'Marks', 'Exams', "Updated marks & results for $savedStudents student(s) in '{$exam['exam_name']}'");
        $pdo->commit();
        flash("Saved marks & calculated results for $savedStudents student(s) atomically!");
        redirect('/admin/exams/results.php?exam_id=' . $examId);
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errors[] = 'Marks save rolled back: ' . $ex->getMessage();
    }
}

// Existing marks map [student_id][subject_id] => obtained_marks
$existingMarks = [];
$stEm = $pdo->prepare("SELECT student_id, subject_id, obtained_marks FROM exam_marks WHERE exam_id = ?");
$stEm->execute([$examId]);
foreach ($stEm->fetchAll() as $m) {
    $existingMarks[(int)$m['student_id']][(int)$m['subject_id']] = $m['obtained_marks'];
}

$title = 'Enter Marks: ' . $exam['exam_name'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0">Enter Marks &mdash; <?= e($exam['exam_name']) ?></h4>
        <small class="text-muted">Class: <?= e($exam['class_name'] ?? 'All Classes') ?> &middot; Total Marks: <?= e($exam['total_marks']) ?> &middot; Passing: <?= e($exam['passing_percentage']) ?>%</small>
    </div>
    <div class="d-flex gap-2">
        <a href="subjects.php?exam_id=<?= $examId ?>" class="btn btn-outline-primary btn-sm">Configure Subjects</a>
        <a href="results.php?exam_id=<?= $examId ?>" class="btn btn-outline-success btn-sm">View Results</a>
        <a href="list.php" class="btn btn-outline-secondary btn-sm">All Exams</a>
    </div>
</div>

<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>

<?php if (!$examSubjects): ?>
    <div class="alert alert-warning">
        No subjects are configured for this exam yet. <a href="subjects.php?exam_id=<?= $examId ?>" class="fw-bold">Add exam subjects first</a>.
    </div>
<?php elseif (!$students): ?>
    <div class="alert alert-warning">No active students found for this exam's class.</div>
<?php else: ?>
<form method="post" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="exam_id" value="<?= $examId ?>">
    <div class="card-header">Subject-wise Marks Entry (Updates <code>exam_marks</code> &amp; <code>results</code> in one ACID Transaction)</div>
    <div class="table-responsive">
        <table class="table table-bordered table-hover mb-0">
            <thead>
                <tr>
                    <th>Roll No</th>
                    <th>Student Name</th>
                    <?php foreach ($examSubjects as $es): ?>
                        <th>
                            <?= e($es['subject_name']) ?>
                            <div class="small fw-normal text-muted">Max: <?= e($es['max_marks']) ?> (Pass: <?= e($es['pass_marks']) ?>)</div>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($students as $stRow): $sid = (int)$stRow['id']; ?>
                <tr>
                    <td class="fw-semibold"><?= e($stRow['roll_number']) ?></td>
                    <td class="fw-semibold"><?= e($stRow['full_name']) ?></td>
                    <?php foreach ($examSubjects as $es): $subId = (int)$es['subject_id']; ?>
                        <td>
                            <input type="number"
                                   step="0.01"
                                   min="0"
                                   max="<?= e($es['max_marks']) ?>"
                                   name="marks[<?= $sid ?>][<?= $subId ?>]"
                                   class="form-control form-control-sm"
                                   value="<?= e($existingMarks[$sid][$subId] ?? '') ?>"
                                   placeholder="0 - <?= e($es['max_marks']) ?>">
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end">
        <button class="btn btn-navy px-4"><i class="bi bi-calculator me-1"></i>Save Marks &amp; Calculate Results</button>
    </div>
</form>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
