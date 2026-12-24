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
        <button class="menu-toggle" id="menuToggle" aria-label="Open navigation">☰</button>
        <div><h1><?= escape($pageTitle) ?></h1><p>Manage your school operations</p></div>
    </div>
    <div class="header-tools"><button type="button" class="theme-toggle" id="themeToggle" aria-label="Toggle dark or light mode" title="Toggle dark/light mode">◐ <span>Theme</span></button></div>
    <div class="profile">
        <div class="avatar"><?= escape(strtoupper(substr($user['full_name'], 0, 1))) ?></div>
        <div><strong><?= escape($user['full_name']) ?></strong><small><?= escape(implode(', ', $userRoles)) ?></small></div>
    </div>
</header>
