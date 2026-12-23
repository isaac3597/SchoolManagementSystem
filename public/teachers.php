
<?php
require_once __DIR__ . '/../app/helpers/auth.php';

require_permission('teachers.view');

global $pdo;

$pageTitle = 'Teacher Management';
$user = current_user();

$canManage = has_permission('teachers.manage');

$error = '';
$success = '';

/* Display success message after redirect */
if (!empty($_SESSION['teacher_flash'])) {
    $success = $_SESSION['teacher_flash'];
    unset($_SESSION['teacher_flash']);
}

/* Register, update or delete teacher */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!$canManage) {
        http_response_code(403);
        exit('You do not have permission to manage teachers.');
    }

    try {
        verify_csrf_token();

        $action = $_POST['action'] ?? '';

        /* SAVE TEACHER */
        if ($action === 'save') {

            $id = (int)($_POST['teacher_id'] ?? 0);

            $staffNumber = trim($_POST['staff_number'] ?? '');
            $fullName = trim($_POST['full_name'] ?? '');
            $gender = $_POST['gender'] ?? '';
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            $subject = trim($_POST['subject'] ?? '');
            $status = $_POST['status'] ?? 'active';

            if ($staffNumber === '' || $fullName === '') {
                throw new RuntimeException(
                    'Staff number and full name are required.'
                );
            }

            if (!in_array($gender, ['', 'Male', 'Female', 'Other'], true)) {
                throw new RuntimeException('Invalid gender selected.');
            }

            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Enter a valid email address.');
            }

            if (!in_array($status, ['active', 'inactive'], true)) {
                throw new RuntimeException('Invalid teacher status.');
            }

            // Check duplicate staff number
            $check = $pdo->prepare(
                "SELECT id FROM teachers
                 WHERE staff_number = ? AND id != ?"
            );

            $check->execute([$staffNumber, $id]);

            if ($check->fetch()) {
                throw new RuntimeException(
                    'This staff number already exists.'
                );
            }

            // Check duplicate email where an email is supplied
            if ($email !== '') {
                $check = $pdo->prepare(
                    "SELECT id FROM teachers
                     WHERE email = ? AND id != ?"
                );

                $check->execute([$email, $id]);

                if ($check->fetch()) {
                    throw new RuntimeException(
                        'This email address is already registered.'
                    );
                }
            }

            if ($id > 0) {

                $stmt = $pdo->prepare(
                    "UPDATE teachers SET
                        staff_number = ?,
                        full_name = ?,
                        gender = ?,
                        email = ?,
                        phone = ?,
                        subject = ?,
                        status = ?
                     WHERE id = ?"
                );

                $stmt->execute([
                    $staffNumber,
                    $fullName,
                    $gender ?: null,
                    $email ?: null,
                    $phone ?: null,
                    $subject ?: null,
                    $status,
                    $id
                ]);

                $_SESSION['teacher_flash'] =
                    'Teacher details updated successfully.';

            } else {

                $stmt = $pdo->prepare(
                    "INSERT INTO teachers
                    (staff_number, full_name, gender, email, phone, subject, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $staffNumber,
                    $fullName,
                    $gender ?: null,
                    $email ?: null,
                    $phone ?: null,
                    $subject ?: null,
                    $status
                ]);

                $_SESSION['teacher_flash'] =
                    'Teacher registered successfully.';
            }

            redirect('teachers.php');
        }

        /* DELETE TEACHER */
        if ($action === 'delete') {

            $id = (int)($_POST['teacher_id'] ?? 0);

            if ($id < 1) {
                throw new RuntimeException('Invalid teacher selected.');
            }

            $stmt = $pdo->prepare(
                "DELETE FROM teachers WHERE id = ?"
            );

            $stmt->execute([$id]);

            $_SESSION['teacher_flash'] =
                'Teacher record deleted successfully.';

            redirect('teachers.php');
        }

    } catch (PDOException $e) {

        error_log($e->getMessage());

        if ($e->getCode() === '23000') {
            $error = 'This record conflicts with existing database information.';
        } else {
            $error = 'Database error. Please check your teacher table structure.';
        }

    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

/* LOAD TEACHER FOR EDITING */
$editing = null;

if ($canManage && isset($_GET['edit'])) {

    $stmt = $pdo->prepare(
        "SELECT * FROM teachers WHERE id = ?"
    );

    $stmt->execute([(int)$_GET['edit']]);

    $editing = $stmt->fetch();

    if (!$editing) {
        $error = 'Teacher record not found.';
    }
}

/* SEARCH TEACHERS */
$search = trim($_GET['q'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$sql = "SELECT * FROM teachers WHERE 1=1";
$params = [];

if ($search !== '') {

    $sql .= " AND (
        staff_number LIKE ?
        OR full_name LIKE ?
        OR email LIKE ?
        OR subject LIKE ?
    )";

    $term = "%$search%";

    $params = [$term, $term, $term, $term];
}

if (in_array($statusFilter, ['active', 'inactive'], true)) {
    $sql .= " AND status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY full_name ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$teachers = $stmt->fetchAll();

/* DASHBOARD COUNTS */
$totalTeachers = (int)$pdo->query(
    "SELECT COUNT(*) FROM teachers"
)->fetchColumn();

$activeTeachers = (int)$pdo->query(
    "SELECT COUNT(*) FROM teachers WHERE status='active'"
)->fetchColumn();

$inactiveTeachers = (int)$pdo->query(
    "SELECT COUNT(*) FROM teachers WHERE status='inactive'"
)->fetchColumn();

?>

<!doctype html>
<html lang="en">

<head>

<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">

<title>Teachers | EduManage</title>

<link rel="stylesheet" href="assets/css/style.css">

<style>

.teacher-summary {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:15px;
    margin-bottom:20px;
}

.teacher-stat {
    background:white;
    border:1px solid #e7ecf3;
    border-radius:13px;
    padding:17px;
}

.teacher-stat span {
    color:#8290a4;
    font-size:11px;
    font-weight:700;
}

.teacher-stat strong {
    display:block;
    font-size:25px;
    margin-top:5px;
    color:#1c2b46;
}

.teacher-form-panel {
    background:#f7f9fd;
    border:1px solid #e5ebf4;
    padding:20px;
    border-radius:12px;
    margin-bottom:22px;
}

.teacher-form {
    display:grid;
    grid-template-columns:repeat(3,1fr);
    gap:14px;
}

.teacher-form label {
    display:block;
    font-size:11px;
    font-weight:700;
    margin-bottom:6px;
    color:#52627b;
}

.teacher-form input,
.teacher-form select {
    width:100%;
    padding:11px;
    border:1px solid #dce3ed;
    border-radius:8px;
    background:white;
}

.teacher-toolbar {
    display:flex;
    justify-content:space-between;
    gap:12px;
    flex-wrap:wrap;
    margin-bottom:18px;
}

.teacher-search {
    display:flex;
    gap:8px;
    flex-wrap:wrap;
    flex:1;
}

.teacher-search input,
.teacher-search select {
    padding:10px;
    border:1px solid #dce3ed;
    border-radius:8px;
}

.teacher-search input {
    flex:1;
    min-width:180px;
}

.teacher-actions {
    display:flex;
    align-items:center;
    gap:10px;
}

.teacher-actions a {
    color:#3568e8;
    text-decoration:none;
    font-weight:700;
    font-size:11px;
}

.teacher-actions button {
    background:#fff0f0;
    color:#b42332;
    border:0;
    padding:7px 10px;
    border-radius:7px;
    cursor:pointer;
    font-size:10px;
    font-weight:700;
}

.teacher-status {
    padding:5px 9px;
    border-radius:20px;
    font-size:10px;
    font-weight:700;
}

.teacher-status.active {
    background:#e8f8ef;
    color:#13834a;
}

.teacher-status.inactive {
    background:#fff3e7;
    color:#b85c12;
}

@media(max-width:700px) {
    .teacher-form {
        grid-template-columns:1fr 1fr;
    }

    .teacher-summary {
        gap:8px;
    }
}

@media(max-width:450px) {
    .teacher-form,
    .teacher-summary {
        grid-template-columns:1fr;
    }
}

</style>

</head>

<body>

<div class="layout">

<?php require __DIR__ . '/../app/includes/sidebar.php'; ?>

<main class="main-content">

<?php require __DIR__ . '/../app/includes/header.php'; ?>

<?php if ($error): ?>
<div class="alert error"><?= escape($error) ?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert success"><?= escape($success) ?></div>
<?php endif; ?>


<!-- SUMMARY CARDS -->

<div class="teacher-summary">

    <div class="teacher-stat">
        <span>TOTAL TEACHERS</span>
        <strong><?= number_format($totalTeachers) ?></strong>
    </div>

    <div class="teacher-stat">
        <span>ACTIVE TEACHERS</span>
        <strong><?= number_format($activeTeachers) ?></strong>
    </div>

    <div class="teacher-stat">
        <span>INACTIVE TEACHERS</span>
        <strong><?= number_format($inactiveTeachers) ?></strong>
    </div>

</div>


<section class="content-card">

<div class="section-heading">

    <div>
        <h3>Teacher Register</h3>
        <p>Register and manage teaching staff records.</p>
    </div>

    <span class="table-label">
        <?= count($teachers) ?> teachers found
    </span>

</div>


<!-- REGISTRATION FORM -->

<?php if ($canManage && ($editing || isset($_GET['add']))): ?>

<div class="teacher-form-panel">

<h3><?= $editing ? 'Edit Teacher Details' : 'Register New Teacher' ?></h3>

<form method="POST" class="teacher-form">

<input type="hidden" name="csrf_token"
value="<?= escape(csrf_token()) ?>">

<input type="hidden" name="action" value="save">

<input type="hidden" name="teacher_id"
value="<?= (int)($editing['id'] ?? 0) ?>">


<div>
<label>Staff Number *</label>
<input type="text" name="staff_number" required
value="<?= escape($editing['staff_number'] ?? '') ?>"
placeholder="e.g. STF001">
</div>


<div>
<label>Full Name *</label>
<input type="text" name="full_name" required
value="<?= escape($editing['full_name'] ?? '') ?>"
placeholder="Enter full name">
</div>


<div>
<label>Gender</label>
<select name="gender">
<option value="">Select Gender</option>

<?php foreach (['Male','Female','Other'] as $g): ?>

<option value="<?= $g ?>"
<?= (($editing['gender'] ?? '') === $g) ? 'selected' : '' ?>>
<?= $g ?>
</option>

<?php endforeach; ?>

</select>
</div>


<div>
<label>Email Address</label>
<input type="email" name="email"
value="<?= escape($editing['email'] ?? '') ?>"
placeholder="teacher@example.com">
</div>


<div>
<label>Phone Number</label>
<input type="text" name="phone"
value="<?= escape($editing['phone'] ?? '') ?>"
placeholder="07XXXXXXXX">
</div>


<div>
<label>Subject</label>
<input type="text" name="subject"
value="<?= escape($editing['subject'] ?? '') ?>"
placeholder="e.g. Computer Studies">
</div>


<div>
<label>Status</label>
<select name="status">

<option value="active"
<?= (($editing['status'] ?? 'active') === 'active') ? 'selected' : '' ?>>
Active
</option>

<option value="inactive"
<?= (($editing['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>
Inactive
</option>

</select>
</div>


<div style="display:flex;align-items:end;gap:8px">

<button type="submit" class="btn primary">
<?= $editing ? 'Update Teacher' : 'Register Teacher' ?>
</button>

<a href="teachers.php"
class="btn"
style="background:#edf1f7;color:#536176;text-decoration:none">
Cancel
</a>

</div>

</form>

</div>

<?php endif; ?>


<!-- SEARCH -->

<div class="teacher-toolbar">

<form method="GET" class="teacher-search">

<input type="search" name="q"
placeholder="Search name, staff number, email or subject"
value="<?= escape($search) ?>">

<select name="status">

<option value="">All statuses</option>

<option value="active"
<?= $statusFilter === 'active' ? 'selected' : '' ?>>
Active
</option>

<option value="inactive"
<?= $statusFilter === 'inactive' ? 'selected' : '' ?>>
Inactive
</option>

</select>

<button type="submit" class="btn primary">
Search
</button>

<a href="teachers.php"
class="btn"
style="background:#edf1f7;color:#536176;text-decoration:none">
Clear
</a>

</form>


<?php if ($canManage): ?>

<a href="teachers.php?add=1"
class="btn primary"
style="text-decoration:none;white-space:nowrap">
+ Register Teacher
</a>

<?php endif; ?>

</div>


<!-- TEACHER TABLE -->

<div class="table-container">

<table>

<thead>

<tr>
<th>Staff Number</th>
<th>Full Name</th>
<th>Gender</th>
<th>Email</th>
<th>Phone</th>
<th>Subject</th>
<th>Status</th>

<?php if ($canManage): ?>
<th>Actions</th>
<?php endif; ?>

</tr>

</thead>


<tbody>

<?php if (!$teachers): ?>

<tr>
<td colspan="<?= $canManage ? 8 : 7 ?>" class="empty">
No teacher records found.
</td>
</tr>

<?php else: ?>

<?php foreach ($teachers as $teacher): ?>

<tr>

<td><strong><?= escape($teacher['staff_number']) ?></strong></td>

<td><?= escape($teacher['full_name']) ?></td>

<td><?= escape($teacher['gender'] ?: '—') ?></td>

<td><?= escape($teacher['email'] ?: '—') ?></td>

<td><?= escape($teacher['phone'] ?: '—') ?></td>

<td><?= escape($teacher['subject'] ?: '—') ?></td>

<td>
<span class="teacher-status <?= escape($teacher['status']) ?>">
<?= escape($teacher['status']) ?>
</span>
</td>


<?php if ($canManage): ?>

<td>

<div class="teacher-actions">

<a href="teachers.php?edit=<?= (int)$teacher['id'] ?>">
Edit
</a>

<form method="POST"
onsubmit="return confirm('Are you sure you want to delete this teacher?');">

<input type="hidden" name="csrf_token"
value="<?= escape(csrf_token()) ?>">

<input type="hidden" name="action" value="delete">

<input type="hidden" name="teacher_id"
value="<?= (int)$teacher['id'] ?>">

<button type="submit">Delete</button>

</form>

</div>

</td>

<?php endif; ?>

</tr>

<?php endforeach; ?>

<?php endif; ?>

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
