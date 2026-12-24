<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_permission('teachers.view');
global $pdo;
$canManage = has_permission('teachers.manage');
$error = '';
$edit = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManage) { http_response_code(403); exit('You do not have permission to manage teachers.'); }
    verify_csrf_token();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $number = trim($_POST['employee_number'] ?? '');
            $name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $status = $_POST['employment_status'] ?? 'active';
            if ($number === '' || $name === '') throw new RuntimeException('Employee number and full name are required.');
            if (!in_array($status, ['active','inactive'], true)) throw new RuntimeException('Select a valid employment status.');
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new RuntimeException('Enter a valid email address.');
            $check = $pdo->prepare('SELECT id FROM teachers WHERE employee_number = ? AND id <> ?');
            $check->execute([$number, $id]);
            if ($check->fetch()) throw new RuntimeException('That employee number is already registered.');
            if ($id) {
                $stmt = $pdo->prepare('UPDATE teachers SET employee_number=?, full_name=?, email=?, employment_status=?, status=? WHERE id=?');
                $stmt->execute([$number,$name,$email ?: null,$status,$status,$id]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO teachers (employee_number,full_name,email,employment_status,status) VALUES (?,?,?,?,?)');
                $stmt->execute([$number,$name,$email ?: null,$status,$status]);
            }
            redirect('teachers.php?success=saved');
        }
        if ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM teachers WHERE id=?'); $stmt->execute([(int)$_POST['id']]);
            redirect('teachers.php?success=deleted');
        }
    } catch (Throwable $e) { $error = $e instanceof PDOException ? 'Could not save the teacher. Check that employee number is unique and the teachers table matches the displayed fields.' : $e->getMessage(); }
}
if (isset($_GET['edit']) && $canManage) { $s=$pdo->prepare('SELECT * FROM teachers WHERE id=?'); $s->execute([(int)$_GET['edit']]); $edit=$s->fetch() ?: null; }
$q=trim($_GET['q'] ?? '');
$sql='SELECT * FROM teachers'; $params=[];
if ($q !== '') { $sql.=' WHERE employee_number LIKE ? OR full_name LIKE ? OR email LIKE ?'; $like="%$q%"; $params=[$like,$like,$like]; }
$sql.=' ORDER BY full_name'; $s=$pdo->prepare($sql); $s->execute($params); $teachers=$s->fetchAll();
$total=(int)$pdo->query('SELECT COUNT(*) FROM teachers')->fetchColumn();
$active=(int)$pdo->query("SELECT COUNT(*) FROM teachers WHERE employment_status='active'")->fetchColumn();
$pageTitle='Teachers'; $user=current_user();
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Teachers | EduManage</title><link rel="stylesheet" href="assets/css/style.css"><style>
.module-wrap{display:grid;grid-template-columns:minmax(260px,340px) 1fr;gap:20px}.stats-row{display:flex;gap:12px;margin-bottom:18px;flex-wrap:wrap}.stat-box{background:#fff;border:1px solid #e5eaf2;border-radius:12px;padding:15px 20px;min-width:145px}.stat-box strong{display:block;font-size:24px;color:#172b4d}.stat-box span{font-size:12px;color:#68778d}.data-table{width:100%;border-collapse:collapse;background:white}.data-table th,.data-table td{padding:12px 10px;border-bottom:1px solid #edf0f5;text-align:left;font-size:13px}.data-table th{color:#63718a;background:#f8faff}.form-grid{display:grid;gap:12px}.form-grid label{font-size:13px;font-weight:600;color:#33445e}.form-grid input,.form-grid select,.searchbar input{width:100%;padding:10px 12px;border:1px solid #d8dfeb;border-radius:8px;margin-top:5px;box-sizing:border-box}.btn-primary,.btn-small{border:0;border-radius:8px;background:#2457d6;color:#fff;padding:10px 15px;cursor:pointer;text-decoration:none;display:inline-block}.btn-danger{background:#fff0f0;color:#b42318;border:0;padding:7px 10px;border-radius:7px;cursor:pointer}.btn-muted{background:#eef2f8;color:#34445e;padding:8px 10px;border-radius:7px;text-decoration:none}.pill-status{padding:4px 8px;border-radius:20px;background:#e8f7ee;color:#187443;font-size:11px}.pill-inactive{background:#fff0f0;color:#b42318}.notice{padding:11px 14px;background:#fff4e5;border-radius:8px;margin-bottom:15px;color:#8a4b08}.searchbar{display:flex;gap:8px;margin-bottom:12px}.searchbar input{margin:0;max-width:320px}.panel{background:#fff;border:1px solid #e5eaf2;border-radius:13px;padding:18px}.panel h3{margin-top:0}.actions{display:flex;gap:7px;align-items:center}.actions form{margin:0}@media(max-width:850px){.module-wrap{grid-template-columns:1fr}.data-table{display:block;overflow-x:auto}}
</style></head><body><div class="layout"><?php require __DIR__.'/../app/includes/sidebar.php'; ?><main class="main-content"><?php require __DIR__.'/../app/includes/header.php'; ?>
<section class="content-card"><h2>Teacher register</h2><p>Register and maintain teaching staff records.</p>
<div class="stats-row"><div class="stat-box"><strong><?= $total ?></strong><span>Total teachers</span></div><div class="stat-box"><strong><?= $active ?></strong><span>Active teachers</span></div><div class="stat-box"><strong><?= $total-$active ?></strong><span>Inactive teachers</span></div></div>
<?php if($error): ?><div class="notice"><?=escape($error)?></div><?php endif; ?><?php if(isset($_GET['success'])): ?><div class="notice"><?= $_GET['success']==='deleted'?'Teacher deleted successfully.':'Teacher record saved successfully.' ?></div><?php endif; ?>
<div class="module-wrap"><?php if($canManage): ?><div class="panel"><h3><?= $edit?'Update teacher':'Register teacher' ?></h3><form method="post" class="form-grid"><input type="hidden" name="csrf_token" value="<?=escape(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>"><label>Employee number<input name="employee_number" required maxlength="50" value="<?=escape($edit['employee_number']??'')?>"></label><label>Full name<input name="full_name" required maxlength="150" value="<?=escape($edit['full_name']??'')?>"></label><label>Email address<input type="email" name="email" maxlength="150" value="<?=escape($edit['email']??'')?>"></label><label>Employment status<select name="employment_status"><option value="active" <?=($edit['employment_status']??'active')==='active'?'selected':''?>>Active</option><option value="inactive" <?=($edit['employment_status']??'')==='inactive'?'selected':''?>>Inactive</option></select></label><button class="btn-primary" type="submit"><?= $edit?'Update teacher':'Register teacher' ?></button><?php if($edit): ?><a class="btn-muted" href="teachers.php">Cancel edit</a><?php endif; ?></form></div><?php endif; ?>
<div class="panel"><h3>Teacher records</h3><form class="searchbar" method="get"><input name="q" placeholder="Search name, number or email" value="<?=escape($q)?>"><button class="btn-primary">Search</button><a class="btn-muted" href="teachers.php">Clear</a></form><table class="data-table"><thead><tr><th>Employee No.</th><th>Full name</th><th>Email</th><th>Status</th><?php if($canManage): ?><th>Actions</th><?php endif; ?></tr></thead><tbody><?php foreach($teachers as $t): ?><tr><td><?=escape($t['employee_number'])?></td><td><?=escape($t['full_name'])?></td><td><?=escape($t['email']??'—')?></td><td><span class="pill-status <?= $t['employment_status']==='active'?'':'pill-inactive' ?>"><?=escape(ucfirst($t['employment_status']))?></span></td><?php if($canManage): ?><td><div class="actions"><a class="btn-muted" href="?edit=<?=(int)$t['id']?>">Edit</a><form method="post" onsubmit="return confirm('Delete this teacher record?')"><input type="hidden" name="csrf_token" value="<?=escape(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=(int)$t['id']?>"><button class="btn-danger">Delete</button></form></div></td><?php endif; ?></tr><?php endforeach; ?><?php if(!$teachers): ?><tr><td colspan="5">No teacher records found.</td></tr><?php endif; ?></tbody></table></div></div></section><?php require __DIR__.'/../app/includes/footer.php'; ?></main></div></body></html>
