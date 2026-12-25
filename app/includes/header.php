<?php
$pageTitle = $pageTitle ?? 'Dashboard';
$user = current_user();
if (!$user) {
    unset($_SESSION['user_id']);
    redirect('login.php');
}
$roleStmt = $pdo->prepare("SELECT r.role_name FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=?");
$roleStmt->execute([$user['id']]);
$userRoles = $roleStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<header class="topbar">
    <div class="topbar-left">
        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Open navigation" aria-controls="sidebar" aria-expanded="false">☰</button>
        <div><h1><?= escape($pageTitle) ?></h1><p>Manage your school operations</p></div>
    </div>
    <div class="topbar-actions">
        <button type="button" class="theme-toggle" id="themeToggle" aria-label="Toggle dark or light mode" title="Toggle dark/light mode">◐ <span>Theme</span></button>
        <div class="profile">
            <div class="avatar"><?= escape(strtoupper(substr($user['full_name'], 0, 1))) ?></div>
            <div class="profile-details"><strong><?= escape($user['full_name']) ?></strong><small><?= escape(implode(', ', $userRoles)) ?></small></div>
        </div>
        <a class="top-logout" href="logout.php" title="Sign out of EduManage" aria-label="Sign out"><span aria-hidden="true">↪</span><span class="logout-label">Logout</span></a>
    </div>
</header>
