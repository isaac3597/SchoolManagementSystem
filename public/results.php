<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_permission('results.view');
$pageTitle = 'Student Results';
$user = current_user();
$canManage = has_permission('results.manage');
$errors = [];
$success = '';

function result_percentage(float $marks, float $maximum): string {
    return $maximum > 0 ? number_format(($marks / $maximum) * 100, 1) . '%' : '—';
}

function calculate_letter_grade(float $marks, float $maximum): string {
    if ($maximum <= 0) return '—';
    $percentage = ($marks / $maximum) * 100;
    if ($percentage >= 80) return 'A';
    if ($percentage >= 70) return 'B';
    if ($percentage >= 60) return 'C';
    if ($percentage >= 50) return 'D';
    if ($percentage >= 40) return 'E';
    return 'F';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManage) {
        http_response_code(403);
        exit('You do not have permission to manage student results.');
    }
    verify_csrf_token();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $stmt = $pdo->prepare('DELETE FROM student_results WHERE id = ?');
            $stmt->execute([$id]);
            $_SESSION['result_flash'] = 'Result record deleted.';
        }
        redirect('results.php');
    }

    if ($action === 'save') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: null;
        $studentId = filter_input(INPUT_POST, 'student_id', FILTER_VALIDATE_INT);
        $year = trim($_POST['academic_year'] ?? '');
        $term = trim($_POST['term'] ?? '');
        $examType = trim($_POST['exam_type'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $marks = filter_var($_POST['marks'] ?? null, FILTER_VALIDATE_FLOAT);
        $maximum = filter_var($_POST['max_marks'] ?? null, FILTER_VALIDATE_FLOAT);
        $grade = ($marks !== false && $maximum !== false && $maximum > 0 && $marks >= 0 && $marks <= $maximum)
            ? calculate_letter_grade((float)$marks, (float)$maximum) : '';
        $remarks = trim($_POST['remarks'] ?? '');

        if (!$studentId) $errors[] = 'Select a student.';
        if (!preg_match('/^\d{4}$/', $year)) $errors[] = 'Enter a valid four-digit academic year.';
        if (!in_array($term, ['Term 1','Term 2','Term 3'], true)) $errors[] = 'Select a valid term.';
        if ($examType === '' || strlen($examType) > 80) $errors[] = 'Enter an assessment or examination name (maximum 80 characters).';
        if ($subject === '' || strlen($subject) > 100) $errors[] = 'Enter a subject (maximum 100 characters).';
        if ($marks === false || $maximum === false || $marks < 0 || $maximum <= 0 || $marks > $maximum) $errors[] = 'Marks must be between zero and the maximum marks.';
        if (strlen($remarks) > 255) $errors[] = 'Remarks are too long.';

        if (!$errors) {
            $studentCheck = $pdo->prepare('SELECT COUNT(*) FROM students WHERE id = ?');
            $studentCheck->execute([$studentId]);
            if (!$studentCheck->fetchColumn()) $errors[] = 'The selected student does not exist.';
        }
        if (!$errors) {
            try {
                if ($id) {
                    $stmt = $pdo->prepare('UPDATE student_results SET student_id=?, academic_year=?, term=?, exam_type=?, subject=?, marks=?, max_marks=?, grade=?, remarks=? WHERE id=?');
                    $stmt->execute([$studentId, $year, $term, $examType, $subject, $marks, $maximum, $grade ?: null, $remarks ?: null, $id]);
                    $_SESSION['result_flash'] = 'Student result updated successfully.';
                } else {
                    $stmt = $pdo->prepare('INSERT INTO student_results (student_id, academic_year, term, exam_type, subject, marks, max_marks, grade, remarks, entered_by) VALUES (?,?,?,?,?,?,?,?,?,?)');
                    $stmt->execute([$studentId, $year, $term, $examType, $subject, $marks, $maximum, $grade ?: null, $remarks ?: null, $user['id']]);
                    $_SESSION['result_flash'] = 'Student result recorded successfully.';
                }
                redirect('results.php');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') $errors[] = 'A result for this student, year, term, assessment and subject already exists.';
                else { error_log($e->getMessage()); $errors[] = 'The result could not be saved. Check the database setup and try again.'; }
            }
        }
    }
}

if (!empty($_SESSION['result_flash'])) {
    $success = $_SESSION['result_flash'];
    unset($_SESSION['result_flash']);
}
$students = $pdo->query("SELECT id, admission_number, full_name FROM students WHERE status <> 'inactive' ORDER BY full_name")->fetchAll();
$edit = null;
if ($canManage && isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM student_results WHERE id=?');
    $stmt->execute([$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}
$search = trim($_GET['q'] ?? '');
$yearFilter = trim($_GET['year'] ?? '');
$termFilter = trim($_GET['term'] ?? '');
$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(s.full_name LIKE ? OR s.admission_number LIKE ? OR r.subject LIKE ? OR r.exam_type LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($yearFilter !== '' && preg_match('/^\d{4}$/', $yearFilter)) { $where[] = 'r.academic_year = ?'; $params[] = $yearFilter; }
if (in_array($termFilter, ['Term 1','Term 2','Term 3'], true)) { $where[] = 'r.term = ?'; $params[] = $termFilter; }
$sql = 'SELECT r.*, s.full_name, s.admission_number, c.class_name, c.stream, u.full_name AS posted_by FROM student_results r JOIN students s ON s.id=r.student_id LEFT JOIN classes c ON c.id=s.class_id LEFT JOIN users u ON u.id=r.entered_by';
if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
$sql .= ' ORDER BY r.academic_year DESC, FIELD(r.term,"Term 1","Term 2","Term 3"), s.full_name, r.subject LIMIT 500';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll();
$totalStmt = $pdo->query('SELECT COUNT(*) FROM student_results');
$totalResults = (int)$totalStmt->fetchColumn();
$average = (float)$pdo->query('SELECT COALESCE(AVG((marks/max_marks)*100),0) FROM student_results')->fetchColumn();
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Student Results | EduManage</title><link rel="stylesheet" href="assets/css/style.css">
</head><body><div class="layout">
<?php require __DIR__ . '/../app/includes/sidebar.php'; ?>
<main class="main-content">
<?php require __DIR__ . '/../app/includes/header.php'; ?>
<div class="results-stats">
 <div class="result-stat"><span>Total result records</span><strong><?= number_format($totalResults) ?></strong></div>
 <div class="result-stat"><span>Overall average</span><strong><?= number_format($average, 1) ?>%</strong></div>
 <div class="result-stat"><span>Students in register</span><strong><?= number_format(count($students)) ?></strong></div>
</div>
<?php if ($success): ?><div class="alert success"><?= escape($success) ?></div><?php endif; ?>
<?php foreach ($errors as $error): ?><div class="alert error"><?= escape($error) ?></div><?php endforeach; ?>
<?php if ($canManage): ?>
<section class="content-card result-form-card">
 <div class="section-heading"><div><h3><?= $edit ? 'Edit student result' : 'Add student results' ?></h3><p>Teacher entry: select a learner, enter subject marks and save the result to the learner's academic record.</p></div></div>
 <form method="post" class="result-form">
  <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="action" value="save">
  <input type="hidden" name="id" value="<?= escape($edit['id'] ?? '') ?>">
  <label>Student<select name="student_id" required><option value="">Select student</option><?php foreach ($students as $student): ?><option value="<?= (int)$student['id'] ?>" <?= (int)($edit['student_id'] ?? ($_POST['student_id'] ?? 0)) === (int)$student['id'] ? 'selected' : '' ?>><?= escape($student['admission_number'] . ' - ' . $student['full_name']) ?></option><?php endforeach; ?></select></label>
  <label>Academic year<input type="number" name="academic_year" min="2000" max="2100" value="<?= escape($edit['academic_year'] ?? ($_POST['academic_year'] ?? date('Y'))) ?>" required></label>
  <label>Term<select name="term" required><?php foreach (['Term 1','Term 2','Term 3'] as $t): ?><option <?= ($edit['term'] ?? ($_POST['term'] ?? 'Term 1')) === $t ? 'selected' : '' ?>><?= escape($t) ?></option><?php endforeach; ?></select></label>
  <label>Exam / assessment<input name="exam_type" maxlength="80" placeholder="e.g. End Term Examination" value="<?= escape($edit['exam_type'] ?? ($_POST['exam_type'] ?? '')) ?>" required></label>
  <label>Subject<input name="subject" maxlength="100" placeholder="e.g. Mathematics" value="<?= escape($edit['subject'] ?? ($_POST['subject'] ?? '')) ?>" required></label>
  <label>Marks obtained<input type="number" name="marks" min="0" step="0.01" value="<?= escape($edit['marks'] ?? ($_POST['marks'] ?? '')) ?>" required></label>
  <label>Maximum marks<input type="number" name="max_marks" min="0.01" step="0.01" value="<?= escape($edit['max_marks'] ?? ($_POST['max_marks'] ?? '100')) ?>" required></label>
  <label>Calculated grade<output id="gradePreview" class="grade-preview"><?= escape(isset($edit['marks'], $edit['max_marks']) ? calculate_letter_grade((float)$edit['marks'], (float)$edit['max_marks']) : '—') ?></output><small>Automatically calculated from marks obtained and maximum marks.</small></label>
  <label>Remarks (optional)<input name="remarks" maxlength="255" placeholder="Teacher's comments" value="<?= escape($edit['remarks'] ?? ($_POST['remarks'] ?? '')) ?>"></label>
  <div class="result-form-actions"><button class="btn primary" type="submit"><?= $edit ? 'Update result' : 'Save result' ?></button><?php if ($edit): ?><a class="btn secondary" href="results.php">Cancel</a><?php endif; ?></div>
 </form>
</section>
<?php endif; ?>
<section class="content-card result-list-card">
 <div class="section-heading"><div><h3>Student result register</h3><p>Search and review recorded academic performance.</p></div><span class="table-label">Up to 500 records</span></div>
 <form method="get" class="result-filters"><input name="q" value="<?= escape($search) ?>" placeholder="Search student, admission no., subject or exam"><input name="year" type="number" min="2000" max="2100" value="<?= escape($yearFilter) ?>" placeholder="Year"><select name="term"><option value="">All terms</option><?php foreach (['Term 1','Term 2','Term 3'] as $t): ?><option value="<?= escape($t) ?>" <?= $termFilter === $t ? 'selected' : '' ?>><?= escape($t) ?></option><?php endforeach; ?></select><button class="btn primary" type="submit">Filter</button><a class="btn secondary" href="results.php">Reset</a></form>
 <div class="table-container"><table><thead><tr><th>Student</th><th>Class</th><th>Year / Term</th><th>Assessment</th><th>Subject</th><th>Marks</th><th>Percentage</th><th>Grade</th><th>Posted by</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead><tbody>
 <?php if (!$results): ?><tr><td colspan="<?= $canManage ? 10 : 9 ?>" class="empty">No results found. Add a result using the form above.</td></tr><?php else: foreach ($results as $r): ?><tr>
 <td><strong><?= escape($r['full_name']) ?></strong><br><small><?= escape($r['admission_number']) ?></small></td>
 <td><?= escape(trim(($r['class_name'] ?? '') . ' ' . ($r['stream'] ?? ''))) ?: '—' ?></td><td><?= escape($r['academic_year']) ?><br><small><?= escape($r['term']) ?></small></td><td><?= escape($r['exam_type']) ?></td><td><?= escape($r['subject']) ?></td><td><?= number_format((float)$r['marks'],2) ?> / <?= number_format((float)$r['max_marks'],2) ?></td><td><strong><?= result_percentage((float)$r['marks'],(float)$r['max_marks']) ?></strong></td><td><?= escape(calculate_letter_grade((float)$r['marks'], (float)$r['max_marks'])) ?></td><td><?= escape($r['posted_by'] ?: '—') ?></td>
 <?php if ($canManage): ?><td class="result-actions"><a href="results.php?edit=<?= (int)$r['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this result record?')"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button type="submit">Delete</button></form></td><?php endif; ?>
 </tr><?php endforeach; endif; ?>
 </tbody></table></div>
</section>
<?php require __DIR__ . '/../app/includes/footer.php'; ?>
</main></div>
<script>
(function () {
    const marksInput = document.querySelector('input[name="marks"]');
    const maxInput = document.querySelector('input[name="max_marks"]');
    const preview = document.getElementById('gradePreview');
    if (!marksInput || !maxInput || !preview) return;
    function updateGrade() {
        const marks = Number(marksInput.value);
        const maximum = Number(maxInput.value);
        if (marksInput.value === '' || maxInput.value === '' || !Number.isFinite(marks) || !Number.isFinite(maximum) || maximum <= 0 || marks < 0 || marks > maximum) {
            preview.textContent = '—';
            return;
        }
        const percentage = (marks / maximum) * 100;
        preview.textContent = percentage >= 80 ? 'A' : percentage >= 70 ? 'B' : percentage >= 60 ? 'C' : percentage >= 50 ? 'D' : percentage >= 40 ? 'E' : 'F';
    }
    marksInput.addEventListener('input', updateGrade);
    maxInput.addEventListener('input', updateGrade);
    updateGrade();
})();
</script>
</body></html>
