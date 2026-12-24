<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_login();
$user = current_user();
$check = $pdo->prepare("SELECT COUNT(*) FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.role_name='Parent'");
$check->execute([$user['id']]);
if (!(int)$check->fetchColumn() || !has_permission('parent.portal.view')) { http_response_code(403); exit('Parent portal access is not enabled for this account.'); }
$pageTitle = 'Parent Portal';
$stmt = $pdo->prepare('SELECT s.admission_number,s.full_name,c.class_name,c.stream FROM parent_student_links l JOIN students s ON s.id=l.student_id LEFT JOIN classes c ON c.id=s.class_id WHERE l.parent_user_id=? ORDER BY s.full_name');
$stmt->execute([$user['id']]); $children=$stmt->fetchAll();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Parent Portal | EduManage</title><link rel="stylesheet" href="assets/css/style.css"><style>.parent-wrap{max-width:900px;margin:24px auto}.parent-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:22px;margin-bottom:16px}.parent-table{width:100%;border-collapse:collapse}.parent-table th,.parent-table td{text-align:left;padding:12px;border-bottom:1px solid #e5e7eb}</style></head><body><div class="layout"><?php require __DIR__.'/../app/includes/sidebar.php';?><main class="main-content"><?php require __DIR__.'/../app/includes/header.php';?><div class="parent-wrap"><section class="parent-card"><h2>Welcome, <?=escape($user['full_name'])?></h2><p>This is your parent account. You can see the student records linked to your account below.</p></section><section class="parent-card"><h3>My linked children</h3><?php if($children):?><div style="overflow:auto"><table class="parent-table"><thead><tr><th>Admission number</th><th>Student name</th><th>Class</th></tr></thead><tbody><?php foreach($children as $child):?><tr><td><?=escape($child['admission_number'])?></td><td><?=escape($child['full_name'])?></td><td><?=escape($child['class_name'].($child['stream']?' '.$child['stream']:''))?></td></tr><?php endforeach;?></tbody></table></div><?php else:?><p>No children are linked to this parent account yet. Please contact the school administrator.</p><?php endif;?></section></div><?php require __DIR__.'/../app/includes/footer.php';?></main></div></body></html>
