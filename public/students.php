<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_permission('students.view');

$pageTitle = 'Students';
$user = current_user();
$canManage = has_permission('students.manage');
$message = '';
$error = '';

function student_redirect(): void { redirect('students.php'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManage) {
        http_response_code(403);
        exit('You do not have permission to manage student records.');
    }
    verify_csrf_token();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $admission = trim($_POST['admission_number'] ?? '');
            $fullName = trim($_POST['full_name'] ?? '');
            $gender = $_POST['gender'] ?? '';
            $classId = ($_POST['class_id'] ?? '') !== '' ? (int)$_POST['class_id'] : null;
            $status = $_POST['status'] ?? 'active';

            if ($admission === '' || $fullName === '') {
                throw new RuntimeException('Admission number and full name are required.');
            }
            if (!in_array($gender, ['', 'Male', 'Female', 'Other'], true)) {
                throw new RuntimeException('Please select a valid gender.');
            }
            if (!in_array($status, ['active', 'inactive', 'graduated'], true)) {
                throw new RuntimeException('Please select a valid student status.');
            }
            if ($classId !== null) {
                $checkClass = $pdo->prepare('SELECT id FROM classes WHERE id = ?');
                $checkClass->execute([$classId]);
                if (!$checkClass->fetchColumn()) throw new RuntimeException('Selected class was not found.');
            }

            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE students SET admission_number=?, full_name=?, gender=?, class_id=?, status=? WHERE id=?');
                $stmt->execute([$admission, $fullName, $gender !== '' ? $gender : null, $classId, $status, $id]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO students (admission_number, full_name, gender, class_id, status) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$admission, $fullName, $gender !== '' ? $gender : null, $classId, $status]);
            }
            $_SESSION['flash_success'] = $id > 0 ? 'Student record updated successfully.' : 'Student registered successfully.';
            student_redirect();
        }

        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id < 1) throw new RuntimeException('Invalid student selected.');
            $stmt = $pdo->prepare('DELETE FROM students WHERE id = ?');
            $stmt->execute([$id]);
            $_SESSION['flash_success'] = 'Student record deleted successfully.';
            student_redirect();
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') $error = 'That admission number is already in use or the record is linked to other school data.';
        else $error = 'Database error while saving the student. Check that your students table matches the application schema.';
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

if (!empty($_SESSION['flash_success'])) {
    $message = $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);
}

$classes = $pdo->query('SELECT id, class_name, stream FROM classes ORDER BY class_name, stream')->fetchAll(PDO::FETCH_ASSOC);
$search = trim($_GET['q'] ?? '');
$classFilter = (int)($_GET['class_id'] ?? 0);
$sql = 'SELECT s.id, s.admission_number, s.full_name, s.gender, s.status, s.created_at, c.class_name, c.stream
        FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE 1=1';
$params = [];
if ($search !== '') {
    $sql .= ' AND (s.admission_number LIKE ? OR s.full_name LIKE ?)';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($classFilter > 0) { $sql .= ' AND s.class_id = ?'; $params[] = $classFilter; }
$sql .= ' ORDER BY c.class_name ASC, c.stream ASC, s.full_name ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);
$totalStudents = (int)$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$activeStudents = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn();
$editing = null;
if ($canManage && isset($_GET['edit'])) {
    $editStmt = $pdo->prepare('SELECT * FROM students WHERE id = ?');
    $editStmt->execute([(int)$_GET['edit']]);
    $editing = $editStmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Students | EduManage</title><link rel="stylesheet" href="assets/css/style.css">
<style>
.students-wrap{display:grid;gap:20px}.student-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px}.student-stat{background:#fff;border:1px solid #e5eaf2;border-radius:14px;padding:17px}.student-stat small{color:#64748b}.student-stat strong{display:block;font-size:25px;margin-top:5px;color:#172554}.student-panel{background:#fff;border:1px solid #e5eaf2;border-radius:14px;padding:20px;overflow:hidden}.student-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:13px}.student-form label{display:block;font-size:13px;font-weight:600;color:#334155;margin-bottom:6px}.student-form input,.student-form select,.student-filter input,.student-filter select{width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:8px;background:#fff}.student-form .wide{grid-column:1/-1}.student-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.student-btn{border:0;border-radius:8px;padding:10px 14px;background:#1d4ed8;color:white;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}.student-btn.secondary{background:#e2e8f0;color:#1e293b}.student-btn.danger{background:#dc2626}.student-filter{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:15px}.student-filter input{flex:1;min-width:200px}.student-table{width:100%;border-collapse:collapse;min-width:720px}.student-table th,.student-table td{text-align:left;padding:12px;border-bottom:1px solid #e8edf4;font-size:13px}.student-table th{background:#f8fafc;color:#475569}.student-status{padding:4px 9px;border-radius:20px;background:#dcfce7;color:#166534;font-size:11px;text-transform:capitalize}.student-status.inactive{background:#fee2e2;color:#991b1b}.student-status.graduated{background:#e0e7ff;color:#3730a3}.student-alert{padding:12px 14px;border-radius:9px;background:#ecfdf5;color:#166534}.student-alert.error{background:#fef2f2;color:#991b1b}.student-table-wrap{overflow-x:auto}@media(max-width:600px){.student-panel{padding:14px}}
</style></head>
<body><div class="layout">
<?php require __DIR__ . '/../app/includes/sidebar.php'; ?>
<main class="main-content">
<?php require __DIR__ . '/../app/includes/header.php'; ?>
<div class="students-wrap">
<section class="content-card module-card"><div class="module-heading"><div class="module-symbol">S</div><div><span class="eyebrow-dark">EDUMANAGE MODULE</span><h2>Student register</h2><p>Manage admissions, class allocation and student profiles.</p></div></div></section>
<?php if ($message): ?><div class="student-alert"><?= escape($message) ?></div><?php endif; ?>
<?php if ($error): ?><div class="student-alert error"><?= escape($error) ?></div><?php endif; ?>
<section class="student-stats"><div class="student-stat"><small>Total registered students</small><strong><?= number_format($totalStudents) ?></strong></div><div class="student-stat"><small>Active students</small><strong><?= number_format($activeStudents) ?></strong></div><div class="student-stat"><small>Classes available</small><strong><?= number_format(count($classes)) ?></strong></div></section>
<?php if ($canManage): ?>
<section class="student-panel"><h3><?= $editing ? 'Edit student' : 'Register a student' ?></h3>
<form method="post" class="student-form"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= escape($editing['id'] ?? '') ?>">
<div><label>Admission number *</label><input name="admission_number" required maxlength="50" value="<?= escape($editing['admission_number'] ?? '') ?>" placeholder="e.g. ADM-2026-001"></div>
<div><label>Full name *</label><input name="full_name" required maxlength="150" value="<?= escape($editing['full_name'] ?? '') ?>" placeholder="Student full name"></div>
<div><label>Gender</label><select name="gender"><option value="">Select gender</option><?php foreach (['Male','Female','Other'] as $g): ?><option value="<?= $g ?>" <?= (($editing['gender'] ?? '') === $g) ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?></select></div>
<div><label>Class / Stream</label><select name="class_id"><option value="">Not assigned</option><?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= ((string)($editing['class_id'] ?? '') === (string)$c['id']) ? 'selected' : '' ?>><?= escape($c['class_name'] . ($c['stream'] ? ' - ' . $c['stream'] : '')) ?></option><?php endforeach; ?></select></div>
<div><label>Status</label><select name="status"><?php foreach (['active','inactive','graduated'] as $s): ?><option value="<?= $s ?>" <?= (($editing['status'] ?? 'active') === $s) ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
<div class="wide student-actions"><button class="student-btn" type="submit"><?= $editing ? 'Update student' : 'Register student' ?></button><?php if ($editing): ?><a class="student-btn secondary" href="students.php">Cancel</a><?php endif; ?></div>
</form></section>
<?php endif; ?>
<section class="student-panel"><h3>Student records</h3><form method="get" class="student-filter"><input type="search" name="q" value="<?= escape($search) ?>" placeholder="Search admission number or student name"><select name="class_id"><option value="0">All classes</option><?php foreach ($classes as $c): ?><option value="<?= (int)$c['id'] ?>" <?= $classFilter === (int)$c['id'] ? 'selected' : '' ?>><?= escape($c['class_name'] . ($c['stream'] ? ' - ' . $c['stream'] : '')) ?></option><?php endforeach; ?></select><button class="student-btn" type="submit">Search</button><a class="student-btn secondary" href="students.php">Clear</a></form>
<div class="student-table-wrap"><table class="student-table"><thead><tr><th>#</th><th>Admission No.</th><th>Student Name</th><th>Gender</th><th>Class</th><th>Status</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead><tbody>
<?php if (!$students): ?><tr><td colspan="<?= $canManage ? 7 : 6 ?>">No student records found.</td></tr><?php else: $lastGroup = null; foreach ($students as $i => $s): $groupName = trim(($s['class_name'] ?? '') . (($s['stream'] ?? '') ? ' - ' . $s['stream'] : '')) ?: 'Unassigned'; if ($groupName !== $lastGroup): $lastGroup = $groupName; ?><tr class="class-group-row"><td colspan="<?= $canManage ? 7 : 6 ?>" style="background:#eaf1ff;color:#173b75;font-weight:800;padding:11px 13px;"> <?= escape($groupName) ?> <span style="font-weight:500;color:#526783;">— students in this class and stream</span></td></tr><?php endif; ?><tr><td><?= $i+1 ?></td><td><?= escape($s['admission_number']) ?></td><td><?= escape($s['full_name']) ?></td><td><?= escape($s['gender'] ?? '—') ?></td><td><?= escape($groupName) ?></td><td><span class="student-status <?= escape($s['status']) ?>"><?= escape($s['status']) ?></span></td><?php if ($canManage): ?><td><div class="student-actions"><a class="student-btn secondary" href="students.php?edit=<?= (int)$s['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this student record? Related attendance, results and fee records may also be deleted.');"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>"><button class="student-btn danger" type="submit">Delete</button></form></div></td><?php endif; ?></tr><?php endforeach; endif; ?>
</tbody></table></div></section>
</div><?php require __DIR__ . '/../app/includes/footer.php'; ?></main></div></body></html>
