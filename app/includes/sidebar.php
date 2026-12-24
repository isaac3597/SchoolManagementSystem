<?php
$roleStmt = $pdo->prepare("SELECT GROUP_CONCAT(r.role_name) FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=?");
$roleStmt->execute([$_SESSION['user_id'] ?? 0]);
$sidebarRoles = (string)$roleStmt->fetchColumn();
$isStudentSidebar = strpos($sidebarRoles, 'Student') !== false;

if ($isStudentSidebar) {
    // Student accounts see only their own dashboard, results and fee records.
    $navigation = [
        ['My Dashboard', 'student_dashboard.php', 'results.view', '▦'],
        ['My Results', 'results.php', 'results.view', '▣'],
        ['My Fees', 'fees.php', 'fees.view', 'KSh'],
    ];
} else {
$navigation = [
    ['Dashboard', 'index.php', 'dashboard.view', '▦'],
    ['Students', 'students.php', 'students.view', '♙'],
    ['Teachers', 'teachers.php', 'teachers.view', '♧'],
    ['Classes', 'classes.php', 'classes.manage', '▤'],
    ['Attendance', 'attendance.php', 'attendance.manage', '✓'],
    ['Student Results', 'results.php', 'results.view', '▣'],
    ['Teaching Assignments', 'teaching_assignments.php', 'teaching.assignments.manage', '▤'],
    ['Fees & Payments', 'fees.php', 'fees.view', 'KSh'],
    ['Reports', 'reports.php', 'reports.view', '▥'],
    ['User Management', 'users.php', 'users.manage', '⚙'],
    ['Roles & Permissions', 'roles.php', 'roles.manage', '◇']
];

}

// Add the parent portal before rendering navigation, and only for permitted users.
if (function_exists('has_permission') && has_permission('parent.portal.view')) {
    $navigation[] = ['Parent Portal', 'parent_portal.php', 'parent.portal.view', '♧'];
}

if (function_exists('has_permission') && has_permission('users.manage')) {
    $navigation[] = ['Parent Notifications', 'parent_notifications.php', 'users.manage', '✉'];
}

$currentPage = basename($_SERVER['PHP_SELF']);
?>
<aside class="sidebar" id="sidebar">
    <a class="brand" href="index.php">
        <span class="brand-icon">E</span>
        <span><strong>EduManage</strong><small>Management Portal</small></span>
    </a>
    <div class="nav-heading">SCHOOL WORKSPACE</div>
    <nav>
        <?php foreach ($navigation as [$label, $url, $permission, $icon]): ?>
            <?php if (has_permission($permission)): ?>
                <a class="<?= $currentPage === $url ? 'active' : '' ?>" href="<?= escape($url) ?>">
                    <span class="nav-icon"><?= escape($icon) ?></span><?= escape($label) ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-bottom">
        <a class="logout-link" href="logout.php">↪ &nbsp; Sign out</a>
    </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

