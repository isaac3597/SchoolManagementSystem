<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_permission('students.view');

global $pdo;
$pageTitle = 'Student Management';
$user = current_user();
$canManage = has_permission('students.manage');
$error = '';
$success = '';
$editing = null;

if (empty($_SESSION['student_flash'])) {
    $_SESSION['student_flash'] = '';
}
if ($_SESSION['student_flash'] !== '') {
    $success = $_SESSION['student_flash'];
    $_SESSION['student_flash'] = '';
}

function student_redirect(): void {
    redirect('students.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManage) {
        http_response_code(403);
        exit('Access denied. You do not have permission to manage student records.');
    }

    try {
        verify_csrf_token();
        $action = $_POST['action'] ?? '';

        if ($action === 'save') {
            $id = (int)($_POST['student_id'] ?? 0);
            $admission = trim($_POST['admission_number'] ?? '');
            $fullName = trim($_POST['full_name'] ?? '');
            $gender = $_POST['gender'] ?? '';
            $classId = (int)($_POST['class_id'] ?? 0);
            $status = $_POST['status'] ?? 'active';

            if ($admission === '' || $fullName === '') {
                throw new RuntimeException('Admission number and student name are required.');
            }
            if (!in_array($gender, ['', 'Male', 'Female', 'Other'], true)) {
                throw new RuntimeException('Select a valid gender.');
            }
            if (!in_array($status, ['active', 'inactive', 'graduated'], true)) {
                throw new RuntimeException('Select a valid student status.');
            }

            $classId = $classId > 0 ? $classId : null;
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE students SET admission_number=?, full_name=?, gender=?, class_id=?, status=? WHERE id=?');
                $stmt->execute([$admission, $fullName, $gender !== '' ? $gender : null, $classId, $status, $id]);
                $_SESSION['student_flash'] = 'Student record updated successfully.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO students (admission_number, full_name, gender, class_id, status) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$admission, $fullName, $gender !== '' ? $gender : null, $classId, $status]);
                $_SESSION['student_flash'] = 'Student admitted successfully.';
            }
            student_redirect();
        }

        if ($action === 'delete') {
            $id = (int)($_POST['student_id'] ?? 0);
            if ($id < 1) {
                throw new RuntimeException('Invalid student record.');
            }
            $stmt = $pdo->prepare('DELETE FROM students WHERE id=?');
            $stmt->execute([$id]);
            $_SESSION['student_flash'] = 'Student record deleted.';
            student_redirect();
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            $error = 'That admission number is already in use. Please enter a unique admission number.';
        } else {
            error_log($e->getMessage());
            $error = 'The student record could not be saved. Please check your database and try again.';
        }
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

if ($canManage && isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM students WHERE id=?');
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
    if (!$editing) $error = 'The selected student record was not found.';
}

$classes = $pdo->query("SELECT id, class_name, stream FROM classes ORDER BY class_name, stream")->fetchAll();

$search = trim($_GET['q'] ?? '');
$classFilter = (int)($_GET['class_id'] ?? 0);
$statusFilter = $_GET['status'] ?? '';
$sql = "SELECT s.id, s.admission_number, s.full_name, s.gender, s.status, s.created_at,
               c.class_name, c.stream
        FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE 1=1";
$params = [];
if ($search !== '') {
    $sql .= " AND (s.admission_number LIKE ? OR s.full_name LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}
if ($classFilter > 0) {
    $sql .= " AND s.class_id=?";
    $params[] = $classFilter;
}
if (in_array($statusFilter, ['active', 'inactive', 'graduated'], true)) {
    $sql .= " AND s.status=?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY s.created_at DESC, s.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

$totalStudents = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$activeStudents = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn();
$inactiveStudents = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='inactive'")->fetchColumn();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Students | EduManage</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
.students-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px;margin-bottom:18px}
.student-mini{background:#fff;border:1px solid #e7ecf3;border-radius:13px;padding:15px 17px}
.student-mini span{font-size:10px;color:#8290a4;font-weight:700}.student-mini strong{display:block;font:800 23px Manrope,sans-serif;color:#1c2b46;margin-top:5px}
.student-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:17px;flex-wrap:wrap}
.student-search{display:flex;gap:8px;align-items:center;flex-wrap:wrap;flex:1}
.student-search input,.student-search select,.student-form input,.student-form select{border:1px solid #dce3ed;background:#fbfcfe;border-radius:8px;padding:10px 11px;color:#273650;min-width:0;font-size:12px}
.student-search input{min-width:210px;flex:1}.student-search select{min-width:130px}
.student-form-panel{background:#f7f9fd;border:1px solid #e5ebf4;border-radius:12px;padding:18px;margin:0 0 20px}
.student-form-panel h3{font:800 14px Manrope,sans-serif;margin-bottom:13px;color:#21314d}
.student-form{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.student-form label{display:block;font-size:10px;font-weight:700;color:#58667d;margin-bottom:6px}
.student-form input,.student-form select{width:100%;background:#fff}
.student-actions{display:flex;gap:7px;align-items:center;white-space:nowrap}
.student-actions a{color:#3568e8;text-decoration:none;font-weight:700;font-size:11px}
.student-actions form{display:inline}.student-actions button{border:0;background:#fff0f0;color:#b42332;border-radius:7px;padding:6px 8px;font-size:10px;font-weight:700;cursor:pointer}
.student-badge{display:inline-block;border-radius:20px;padding:4px 8px;font-size:9px;font-weight:800;text-transform:capitalize}
.student-badge.active{background:#e8f8ef;color:#13834a}.student-badge.inactive{background:#fff3e7;color:#b85c12}.student-badge.graduated{background:#edf1f8;color:#52627b}
@media(max-width:700px){.student-form{grid-template-columns:1fr 1fr}.students-summary{gap:8px}.student-mini{padding:12px}}
@media(max-width:450px){.student-form{grid-template-columns:1fr}.students-summary{grid-template-columns:1fr 1fr}.student-mini:last-child{grid-column:1/-1}}
</style>
</head>
<body>
<div class="layout">
<?php require __DIR__ . '/../app/includes/sidebar.php'; ?>
<main class="main-content">
<?php require __DIR__ . '/../app/includes/header.php'; ?>

<?php if ($error !== ''): ?><div class="alert error"><?= escape($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="alert success"><?= escape($success) ?></div><?php endif; ?>

<div class="students-summary">
    <div class="student-mini"><span>TOTAL STUDENTS</span><strong><?= number_format($totalStudents) ?></strong></div>
    <div class="student-mini"><span>ACTIVE STUDENTS</span><strong><?= number_format($activeStudents) ?></strong></div>
    <div class="student-mini"><span>INACTIVE STUDENTS</span><strong><?= number_format($inactiveStudents) ?></strong></div>
</div>

<section class="content-card">
    <div class="section-heading">
        <div><h3>Student register</h3><p>View and manage student admission records.</p></div>
        <span class="table-label"><?= count($students) ?> record(s) found</span>
    </div>

    <?php if ($canManage && ($editing || isset($_GET['add']))): ?>
    <div class="student-form-panel">
        <h3><?= $editing ? 'Edit student details' : 'Register a new student' ?></h3>
        <form method="post" class="student-form">
            <input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="student_id" value="<?= (int)($editing['id'] ?? 0) ?>">
            <div><label for="admission_number">Admission number *</label><input id="admission_number" name="admission_number" required maxlength="50" value="<?= escape($editing['admission_number'] ?? '') ?>" placeholder="e.g. ADM/001/2026"></div>
            <div><label for="full_name">Full name *</label><input id="full_name" name="full_name" required maxlength="150" value="<?= escape($editing['full_name'] ?? '') ?>" placeholder="Student full name"></div>
            <div><label for="gender">Gender</label><select id="gender" name="gender"><option value="">Select gender</option><?php foreach (['Male','Female','Other'] as $g): ?><option value="<?= $g ?>" <?= (($editing['gender'] ?? '') === $g) ? 'selected' : '' ?>><?= $g ?></option><?php endforeach; ?></select></div>
            <div><label for="class_id">Class / stream</label><select id="class_id" name="class_id"><option value="0">Not assigned</option><?php foreach ($classes as $class): ?><option value="<?= (int)$class['id'] ?>" <?= ((int)($editing['class_id'] ?? 0) === (int)$class['id']) ? 'selected' : '' ?>><?= escape($class['class_name'] . ($class['stream'] ? ' - ' . $class['stream'] : '')) ?></option><?php endforeach; ?></select></div>
            <div><label for="status">Student status</label><select id="status" name="status"><?php foreach (['active','inactive','graduated'] as $s): ?><option value="<?= $s ?>" <?= (($editing['status'] ?? 'active') === $s) ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select></div>
            <div style="display:flex;align-items:end;gap:8px"><button class="btn primary" type="submit"><?= $editing ? 'Save changes' : 'Add student' ?></button><a class="btn" style="background:#e9edf4;color:#42516a;text-decoration:none" href="students.php">Cancel</a></div>
        </form>
    </div>
    <?php endif; ?>

    <div class="student-toolbar">
        <form class="student-search" method="get">
            <input type="search" name="q" value="<?= escape($search) ?>" placeholder="Search name or admission number">
            <select name="class_id"><option value="0">All classes</option><?php foreach ($classes as $class): ?><option value="<?= (int)$class['id'] ?>" <?= $classFilter === (int)$class['id'] ? 'selected' : '' ?>><?= escape($class['class_name'] . ($class['stream'] ? ' - ' . $class['stream'] : '')) ?></option><?php endforeach; ?></select>
            <select name="status"><option value="">All statuses</option><?php foreach (['active','inactive','graduated'] as $s): ?><option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?></select>
            <button class="btn primary" type="submit">Search</button>
            <a class="btn" href="students.php" style="background:#edf1f7;color:#536176;text-decoration:none">Clear</a>
        </form>
        <?php if ($canManage): ?><a class="btn primary" href="students.php?add=1" style="text-decoration:none;white-space:nowrap">+ Add student</a><?php endif; ?>
    </div>

    <div class="table-container">
        <table>
            <thead><tr><th>Admission No.</th><th>Student name</th><th>Gender</th><th>Class</th><th>Status</th><?php if ($canManage): ?><th>Actions</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if (!$students): ?><tr><td class="empty" colspan="<?= $canManage ? 6 : 5 ?>">No student records found. <?php if ($canManage): ?>Use “Add student” to register the first student.<?php endif; ?></td></tr>
            <?php else: foreach ($students as $student): ?>
                <tr>
                    <td><strong><?= escape($student['admission_number']) ?></strong></td>
                    <td><?= escape($student['full_name']) ?></td>
                    <td><?= escape($student['gender'] ?: '—') ?></td>
                    <td><?= escape($student['class_name'] ? $student['class_name'] . ($student['stream'] ? ' - ' . $student['stream'] : '') : 'Not assigned') ?></td>
                    <td><span class="student-badge <?= escape($student['status']) ?>"><?= escape($student['status']) ?></span></td>
                    <?php if ($canManage): ?><td><div class="student-actions"><a href="students.php?edit=<?= (int)$student['id'] ?>">Edit</a><form method="post" onsubmit="return confirm('Delete this student record? Related attendance and fee records may also be deleted.');"><input type="hidden" name="csrf_token" value="<?= escape(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="student_id" value="<?= (int)$student['id'] ?>"><button type="submit">Delete</button></form></div></td><?php endif; ?>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../app/includes/footer.php'; ?>
</main>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
