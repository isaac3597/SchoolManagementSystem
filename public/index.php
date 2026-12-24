<?php
require_once __DIR__ . '/../app/helpers/auth.php';

// The index page is the authenticated entry point. Not every role is
// necessarily allowed to view the administrative dashboard.
require_login();
$user = current_user();

// Parents use a restricted portal rather than the school-wide dashboard.
$parentRole = $pdo->prepare("SELECT COUNT(*) FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.role_name='Parent'");
$parentRole->execute([$user['id'] ?? 0]);
if ((int)$parentRole->fetchColumn() > 0 && has_permission('parent.portal.view')) { redirect('parent_portal.php'); }

// Students receive a private dashboard containing only their own results and fee balance.
$studentRole = $pdo->prepare("SELECT COUNT(*) FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.role_name='Student'");
$studentRole->execute([$user['id'] ?? 0]);
if ((int)$studentRole->fetchColumn() > 0) { redirect('student_dashboard.php'); }

// Clear stale sessions (for example, if an account has been deactivated).
if (!$user) {
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('login.php');
}

// Send users without dashboard access to the first module their role can use.
// This preserves module-level permission checks and does not grant extra access.
if (!has_permission('dashboard.view')) {
    $landingPages = [
        ['students.view', 'students.php'],
        ['teachers.view', 'teachers.php'],
        ['attendance.manage', 'attendance.php'],
        ['results.view', 'results.php'],
        ['fees.view', 'fees.php'],
        ['classes.manage', 'classes.php'],
        ['users.manage', 'users.php'],
        ['roles.manage', 'roles.php'],
    ];

    foreach ($landingPages as [$permission, $page]) {
        if (has_permission($permission)) {
            redirect($page);
        }
    }

    http_response_code(403);
    $pageTitle = 'Access not configured';
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Access not configured | EduManage</title>
        <link rel="stylesheet" href="assets/css/style.css">
    </head>
    <body class="auth-page">
        <main class="auth-card">
            <div class="auth-logo">E</div>
            <h1>Account access not configured</h1>
            <p class="muted">Your account is active, but no system modules have been assigned to your role. Ask the system administrator to assign the appropriate permissions.</p>
            <a class="btn primary full" href="logout.php">Sign out</a>
        </main>
    </body>
    </html>
    <?php
    exit;
}

// Only users with dashboard.view reach the dashboard summary below.
$pageTitle = 'Dashboard';
$students = (int)$pdo->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn();
$teachers = (int)$pdo->query("SELECT COUNT(*) FROM teachers WHERE employment_status='active'")->fetchColumn();
$classes = (int)$pdo->query("SELECT COUNT(*) FROM classes")->fetchColumn();
$present = (int)$pdo->query("SELECT COUNT(*) FROM attendance WHERE attendance_date=CURDATE() AND attendance_status='present'")->fetchColumn();
$payments = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM fee_payments WHERE status='confirmed'")->fetchColumn();
$recent = $pdo->query("SELECT fp.amount,fp.payment_date,s.full_name,s.admission_number FROM fee_payments fp JOIN students s ON s.id=fp.student_id WHERE fp.status='confirmed' ORDER BY fp.id DESC LIMIT 6")->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Dashboard | EduManage</title><link rel="stylesheet" href="assets/css/style.css"></head><body>
<div class="layout"><?php require __DIR__ . '/../app/includes/sidebar.php'; ?><main class="main-content">
<?php require __DIR__ . '/../app/includes/header.php'; ?>
<section class="welcome"><div><span class="eyebrow">SCHOOL OVERVIEW</span><h2>Welcome back, <?= escape($user['full_name']) ?>!</h2><p>Here is a snapshot of your school's records.</p></div><div class="welcome-date"><?= date('l, d M Y') ?></div></section>
<section class="stats-grid">
<div class="stat-card"><div class="stat-top"><span>Active students</span><span class="stat-icon blue">♙</span></div><h2><?= number_format($students) ?></h2><small>Registered student records</small></div>
<div class="stat-card"><div class="stat-top"><span>Active teachers</span><span class="stat-icon purple">♧</span></div><h2><?= number_format($teachers) ?></h2><small>Teaching staff records</small></div>
<div class="stat-card"><div class="stat-top"><span>Classes</span><span class="stat-icon orange">▤</span></div><h2><?= number_format($classes) ?></h2><small>Configured school classes</small></div>
<div class="stat-card"><div class="stat-top"><span>Present today</span><span class="stat-icon green">✓</span></div><h2><?= number_format($present) ?></h2><small>Students marked present</small></div>
<div class="stat-card"><div class="stat-top"><span>Fees received</span><span class="stat-icon teal">KSh</span></div><h2 class="money">KSh <?= number_format($payments, 2) ?></h2><small>All confirmed payments</small></div>
</section>
<section class="content-card"><div class="section-heading"><div><h3>Recent fee payments</h3><p>Latest confirmed transactions</p></div><span class="table-label">Latest 6</span></div>
<div class="table-container"><table><thead><tr><th>Student</th><th>Admission number</th><th>Amount</th><th>Payment date</th></tr></thead><tbody>
<?php if ($recent): foreach ($recent as $row): ?><tr><td><?= escape($row['full_name']) ?></td><td><?= escape($row['admission_number']) ?></td><td>KSh <?= number_format((float)$row['amount'],2) ?></td><td><?= escape($row['payment_date']) ?></td></tr><?php endforeach; else: ?><tr><td colspan="4" class="empty">No confirmed payments have been recorded yet.</td></tr><?php endif; ?>
</tbody></table></div></section>
<?php require __DIR__ . '/../app/includes/footer.php'; ?>
</main></div></body></html>
