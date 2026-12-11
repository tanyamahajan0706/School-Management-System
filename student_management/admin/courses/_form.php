<?php
require_once __DIR__ . '/../../includes/auth_check.php';
$fields = ['course_name', 'course_code', 'duration', 'fees'];
$c = array_fill_keys($fields, '');
if ($id) {
    $st = $pdo->prepare("SELECT * FROM courses WHERE id=?"); $st->execute([$id]); $row = $st->fetch();
    if (!$row) { flash('Course not found.', 'danger'); redirect('/admin/courses/list.php'); }
    foreach ($fields as $f) $c[$f] = $row[$f] ?? '';
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($fields as $f) $c[$f] = trim($_POST[$f] ?? '');
    if ($c['course_name'] === '') $errors[] = 'Course name is required.';
    if ($c['course_code'] === '') $errors[] = 'Course code is required.';
    if ($c['fees'] === '') $c['fees'] = '0';
    if (!is_numeric($c['fees']) || $c['fees'] < 0) $errors[] = 'Fees must be a valid number.';
    if (!$errors) {
        $p = [$c['course_name'], $c['course_code'], $c['duration'] ?: null, $c['fees']];
        try {
            if ($id) $pdo->prepare("UPDATE courses SET course_name=?, course_code=?, duration=?, fees=? WHERE id=?")->execute([...$p, $id]);
            else $pdo->prepare("INSERT INTO courses (course_name, course_code, duration, fees) VALUES (?,?,?,?)")->execute($p);
            flash($id ? 'Course updated.' : 'Course added.'); redirect('/admin/courses/list.php');
        } catch (PDOException $ex) {
            if ($ex->getCode() == 23000) $errors[] = 'Course code already exists.'; else throw $ex;
        }
    }
}
$title = $id ? 'Edit Course' : 'Add Course';
include __DIR__ . '/../../includes/header.php';
?>
<h3><?= e($title) ?></h3>
<?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
<form method="post" class="card card-body"><?= csrf_field() ?>
<div class="row g-3">
  <div class="col-md-6"><label class="form-label">Course Name *</label><input name="course_name" class="form-control" value="<?= e($c['course_name']) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Course Code *</label><input name="course_code" class="form-control" value="<?= e($c['course_code']) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Duration</label><input name="duration" class="form-control" placeholder="e.g. 3 Years" value="<?= e($c['duration']) ?>"></div>
  <div class="col-md-6"><label class="form-label">Fees</label><input name="fees" type="number" step="0.01" min="0" class="form-control" value="<?= e($c['fees']) ?>"></div>
</div>
<div class="mt-3"><button class="btn btn-primary">Save</button> <a class="btn btn-outline-secondary" href="list.php">Cancel</a></div>
</form>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
