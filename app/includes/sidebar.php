<?php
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

// Parent portal is only displayed to accounts with its dedicated permission.
if (function_exists('has_permission') && has_permission('parent.portal.view')) { $navigation[] = ['Parent Portal', 'parent_portal.php', 'parent.portal.view', '♧']; }
