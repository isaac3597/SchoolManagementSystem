<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_permission('roles.manage');
$pageTitle = 'Roles & Permissions';
$user = current_user();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Roles & Permissions | EduManage</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="layout">
<?php require __DIR__ . '/../app/includes/sidebar.php'; ?>
<main class="main-content">
<?php require __DIR__ . '/../app/includes/header.php'; ?>
<section class="content-card module-card">
<div class="module-heading">
<div class="module-symbol">R</div>
<div><span class="eyebrow-dark">EDUMANAGE MODULE</span><h2>Access control</h2></div>
</div>
<p class="module-message">Manage roles and assign permissions to control access to EduManage modules in this section.</p>
<div class="module-status"><span class="status-dot"></span> Module navigation is working</div>
<p class="module-next">This page is a functional navigation destination. Full create, read, update and delete (CRUD) operations will be implemented as the next development step.</p>
<a class="back-link" href="index.php">← Return to dashboard</a>
</section>
<?php require __DIR__ . '/../app/includes/footer.php'; ?>
</main></div>
</body>
</html>
