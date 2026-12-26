<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_permission('fees.view');
$pageTitle = 'Fees & Payments';
$user = current_user();
$isStudentPortal = false;
$roleCheck = $pdo->prepare("SELECT COUNT(*) FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.role_name='Student'");
$roleCheck->execute([$user['id']]);
$isStudentPortal = (int)$roleCheck->fetchColumn() > 0;
$canManage = !$isStudentPortal && has_permission('fees.manage');
$linkedStudentId = null;
if ($isStudentPortal) {
    $link = $pdo->prepare('SELECT student_id FROM student_user_links WHERE user_id=?');
    $link->execute([$user['id']]);
    $linkedStudentId = $link->fetchColumn();
    if (!$linkedStudentId) { http_response_code(403); exit('Your student account is not linked to a student record. Please contact the school administrator.'); }
}
$success = ''; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$canManage) { http_response_code(403); exit('You do not have permission to manage fee payments.'); }
    verify_csrf_token();
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save') {
            $id = (int)($_POST['id'] ?? 0);
            $studentId = (int)($_POST['student_id'] ?? 0);
            $amount = filter_var($_POST['amount'] ?? '', FILTER_VALIDATE_FLOAT);
            $date = $_POST['payment_date'] ?? '';
            $method = trim($_POST['payment_method'] ?? '');
            $reference = trim($_POST['reference_number'] ?? '');
            $status = $_POST['status'] ?? 'pending';
            if ($studentId < 1 || $amount === false || $amount <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) throw new RuntimeException('Select a student, enter a valid amount and payment date.');
            if (!in_array($status, ['pending','confirmed','cancelled'], true)) throw new RuntimeException('Invalid payment status.');
            if (strlen($method) > 50 || strlen($reference) > 100) throw new RuntimeException('Payment method or reference is too long.');
            $check = $pdo->prepare('SELECT id FROM students WHERE id=?'); $check->execute([$studentId]);
            if (!$check->fetchColumn()) throw new RuntimeException('The selected student was not found.');
            if ($id) {
                $stmt = $pdo->prepare('UPDATE fee_payments SET student_id=?,amount=?,payment_date=?,payment_method=?,reference_number=?,status=? WHERE id=?');
                $stmt->execute([$studentId,$amount,$date,$method ?: null,$reference ?: null,$status,$id]);
                $_SESSION['fees_flash'] = 'Payment record updated successfully.';
                $savedId = $id;
            } else {
                $stmt = $pdo->prepare('INSERT INTO fee_payments (student_id,amount,payment_date,payment_method,reference_number,status) VALUES (?,?,?,?,?,?)');
                $stmt->execute([$studentId,$amount,$date,$method ?: null,$reference ?: null,$status]);
                $savedId = (int)$pdo->lastInsertId();
                $_SESSION['fees_flash'] = 'Payment recorded successfully.';
            }
            if ($status === 'confirmed') redirect('receipt.php?id=' . $savedId);
            redirect('fees.php');
        }
        if ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0); if ($id < 1) throw new RuntimeException('Invalid payment selected.');
            $stmt = $pdo->prepare('DELETE FROM fee_payments WHERE id=?'); $stmt->execute([$id]);
            $_SESSION['fees_flash'] = 'Payment record deleted.'; redirect('fees.php');
        }
    } catch (PDOException $e) {
        error_log($e->getMessage()); $error = $e->getCode() === '23000' ? 'The payment could not be saved because of a related database record.' : 'Database error while saving the payment.';
    } catch (Throwable $e) { $error = $e->getMessage(); }
}
if (!empty($_SESSION['fees_flash'])) { $success = $_SESSION['fees_flash']; unset($_SESSION['fees_flash']); }
$students = $canManage ? $pdo->query("SELECT id,admission_number,full_name FROM students WHERE status <> 'inactive' ORDER BY full_name")->fetchAll() : []; 
$edit = null;
if ($canManage && isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) { $st=$pdo->prepare('SELECT * FROM fee_payments WHERE id=?'); $st->execute([$_GET['edit']]); $edit=$st->fetch() ?: null; }
$q = trim($_GET['q'] ?? ''); $filter = $_GET['status'] ?? '';
$sql = "SELECT f.*,s.full_name,s.admission_number, GREATEST(0, COALESCE((SELECT SUM(ch.amount_due) FROM student_fee_charges ch WHERE ch.student_id=s.id),0) - COALESCE((SELECT SUM(fp.amount) FROM fee_payments fp WHERE fp.student_id=s.id AND fp.status='confirmed'),0)) AS fee_balance FROM fee_payments f JOIN students s ON s.id=f.student_id WHERE 1=1"; $params=[];
if ($isStudentPortal) { $sql .= ' AND f.student_id=?'; $params[]=(int)$linkedStudentId; }
if ($q !== '') { $sql .= ' AND (s.full_name LIKE ? OR s.admission_number LIKE ? OR f.reference_number LIKE ?)'; $like='%'.$q.'%'; array_push($params,$like,$like,$like); }
if (in_array($filter,['pending','confirmed','cancelled'],true)) { $sql .= ' AND f.status=?'; $params[]=$filter; }
$sql .= ' ORDER BY f.payment_date DESC,f.id DESC LIMIT 500'; $st=$pdo->prepare($sql); $st->execute($params); $payments=$st->fetchAll();
$statsSql="SELECT COUNT(*) AS total, COALESCE(SUM(CASE WHEN status='confirmed' THEN amount ELSE 0 END),0) AS confirmed, COALESCE(SUM(CASE WHEN status='pending' THEN amount ELSE 0 END),0) AS pending FROM fee_payments";
if ($isStudentPortal) { $statsStmt=$pdo->prepare($statsSql.' WHERE student_id=?'); $statsStmt->execute([(int)$linkedStudentId]); $stats=$statsStmt->fetch(); $balanceStmt=$pdo->prepare("SELECT GREATEST(0,COALESCE((SELECT SUM(amount_due) FROM student_fee_charges WHERE student_id=?),0)-COALESCE((SELECT SUM(amount) FROM fee_payments WHERE student_id=? AND status='confirmed'),0))"); $balanceStmt->execute([(int)$linkedStudentId,(int)$linkedStudentId]); $outstandingBalance=(float)$balanceStmt->fetchColumn(); } else { $stats=$pdo->query($statsSql)->fetch(); $outstandingBalance=(float)$pdo->query("SELECT COALESCE(SUM(GREATEST(0,charges.total_due-COALESCE(payments.total_paid,0))),0) FROM (SELECT student_id,SUM(amount_due) total_due FROM student_fee_charges GROUP BY student_id) charges LEFT JOIN (SELECT student_id,SUM(amount) total_paid FROM fee_payments WHERE status='confirmed' GROUP BY student_id) payments ON payments.student_id=charges.student_id")->fetchColumn(); }
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Fees & Payments | EduManage</title><link rel="stylesheet" href="assets/css/style.css"><style>
.fm-wrap{display:grid;gap:18px}.fm-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:12px}.fm-stat,.fm-panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px}.fm-stat small{color:#64748b}.fm-stat strong{display:block;font-size:24px;margin-top:6px;color:#172554}.fm-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:13px}.fm-form label{font-size:13px;font-weight:600;color:#334155}.fm-form input,.fm-form select,.fm-filter input,.fm-filter select{display:block;width:100%;margin-top:6px;padding:10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff}.fm-actions,.fm-filter{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.fm-btn{border:0;border-radius:8px;padding:10px 14px;background:#1d4ed8;color:#fff;font-weight:600;text-decoration:none;cursor:pointer}.fm-btn.alt{background:#e2e8f0;color:#1e293b}.fm-btn.danger{background:#dc2626}.fm-table-wrap{overflow-x:auto}.fm-table{width:100%;border-collapse:collapse;min-width:850px}.fm-table th,.fm-table td{text-align:left;padding:11px;border-bottom:1px solid #e8edf4;font-size:13px}.fm-table th{background:#f8fafc;color:#475569}.fm-status{padding:4px 8px;border-radius:20px;background:#e2e8f0;text-transform:capitalize}.fm-status.confirmed{background:#dcfce7;color:#166534}.fm-status.pending{background:#fef3c7;color:#92400e}.fm-status.cancelled{background:#fee2e2;color:#991b1b}
</style></head><body><div class="layout"><?php require __DIR__ . '/../app/includes/sidebar.php'; ?><main class="main-content"><?php require __DIR__ . '/../app/includes/header.php'; ?><div class="fm-wrap">
<?php if($success): ?><div class="alert success"><?=escape($success)?></div><?php endif; ?><?php if($error): ?><div class="alert error"><?=escape($error)?></div><?php endif; ?>
<div class="fm-stats"><div class="fm-stat"><small><?= $isStudentPortal ? 'My payment records' : 'Total payment records' ?></small><strong><?=number_format((int)$stats['total'])?></strong></div><div class="fm-stat"><small><?= $isStudentPortal ? 'My confirmed payments' : 'Confirmed collections' ?></small><strong>KSh <?=number_format((float)$stats['confirmed'],2)?></strong></div><div class="fm-stat"><small><?= $isStudentPortal ? 'My pending payments' : 'Pending payments' ?></small><strong>KSh <?=number_format((float)$stats['pending'],2)?></strong></div><div class="fm-stat"><small><?= $isStudentPortal ? 'My outstanding fee balance' : 'Total outstanding fee balance' ?></small><strong>KSh <?=number_format($outstandingBalance,2)?></strong></div></div>
<?php if($canManage): ?><section class="fm-panel"><h3><?= $edit ? 'Edit payment' : 'Record a fee payment' ?></h3><form method="post" class="fm-form"><input type="hidden" name="csrf_token" value="<?=escape(csrf_token())?>"><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=escape($edit['id']??'')?>">
<label>Student<select name="student_id" required><option value="">Select student</option><?php foreach($students as $s): ?><option value="<?=$s['id']?>" <?=((int)($edit['student_id']??($_POST['student_id']??0))===(int)$s['id'])?'selected':''?>><?=escape($s['admission_number'].' - '.$s['full_name'])?></option><?php endforeach;?></select></label>
<label>Amount (KSh)<input type="number" name="amount" min="0.01" step="0.01" required value="<?=escape($edit['amount']??'')?>"></label><label>Payment date<input type="date" name="payment_date" required value="<?=escape($edit['payment_date']??date('Y-m-d'))?>"></label>
<label>Payment method<select name="payment_method"><option value="">Select method</option><?php foreach(['M-Pesa','Cash','Bank Transfer','Cheque','Other'] as $m): ?><option <?=($edit['payment_method']??'')===$m?'selected':''?>><?=escape($m)?></option><?php endforeach;?></select></label>
<label>Transaction / receipt reference<input name="reference_number" maxlength="100" value="<?=escape($edit['reference_number']??'')?>" placeholder="e.g. M-Pesa code"></label><label>Status<select name="status"><?php foreach(['pending','confirmed','cancelled'] as $s): ?><option value="<?=$s?>" <?=($edit['status']??'confirmed')===$s?'selected':''?>><?=ucfirst($s)?></option><?php endforeach;?></select></label>
<div class="fm-actions"><button class="fm-btn" type="submit"><?=$edit?'Update payment':'Save payment'?></button><?php if($edit): ?><a class="fm-btn alt" href="fees.php">Cancel</a><?php endif;?></div></form></section><?php endif;?>
<section class="fm-panel"><h3><?= $isStudentPortal ? 'My Fee Payments' : 'Payment register' ?></h3><?php if(!$isStudentPortal): ?><form method="get" class="fm-filter"><input type="search" name="q" value="<?=escape($q)?>" placeholder="Search student, admission number or reference"><select name="status"><option value="">All statuses</option><?php foreach(['pending','confirmed','cancelled'] as $s): ?><option value="<?=$s?>" <?=$filter===$s?'selected':''?>><?=ucfirst($s)?></option><?php endforeach;?></select><button class="fm-btn">Filter</button><a class="fm-btn alt" href="fees.php">Reset</a></form><?php endif; ?><div class="fm-table-wrap"><table class="fm-table"><thead><tr><th>Date</th><th>Admission No.</th><th>Student</th><th>Amount Paid</th><th>Fee Balance</th><th>Method</th><th>Reference</th><th>Status</th><?php if($canManage || $isStudentPortal): ?><th>Receipt / Actions</th><?php endif;?></tr></thead><tbody>
<?php if(!$payments): ?><tr><td colspan="<?= ($canManage || $isStudentPortal)?8:7 ?>">No payment records found.</td></tr><?php else: foreach($payments as $p): ?><tr><td><?=escape($p['payment_date'])?></td><td><?=escape($p['admission_number'])?></td><td><?=escape($p['full_name'])?></td><td>KSh <?=number_format((float)$p['amount'],2)?></td><td><strong>KSh <?=number_format((float)$p['fee_balance'],2)?></strong></td><td><?=escape($p['payment_method']?:'—')?></td><td><?=escape($p['reference_number']?:'—')?></td><td><span class="fm-status <?=escape($p['status'])?>"><?=escape($p['status'])?></span></td><?php if($canManage): ?><td><div class="fm-actions"><?php if($p['status']==='confirmed'): ?><a class="fm-btn receipt-btn" href="receipt.php?id=<?=$p['id']?>" target="_blank">Receipt</a><?php endif; ?><a class="fm-btn alt" href="fees.php?edit=<?=$p['id']?>">Edit</a><form method="post" onsubmit="return confirm('Delete this payment record?')"><input type="hidden" name="csrf_token" value="<?=escape(csrf_token())?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?=$p['id']?>"><button class="fm-btn danger">Delete</button></form></div></td><?php elseif($isStudentPortal): ?><td><?php if($p['status']==='confirmed'): ?><a class="fm-btn receipt-btn" href="receipt.php?id=<?=$p['id']?>" target="_blank">View receipt</a><?php else: ?>—<?php endif; ?></td><?php endif;?></tr><?php endforeach; endif;?></tbody></table></div></section></div><?php require __DIR__ . '/../app/includes/footer.php';?></main></div></body></html>
