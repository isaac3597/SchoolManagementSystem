<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_login();
$user = current_user();
$role = $pdo->prepare("SELECT COUNT(*) FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.role_name='Student'");
$role->execute([$user['id']]);
if (!(int)$role->fetchColumn()) { redirect('index.php'); }
$link = $pdo->prepare('SELECT student_id FROM student_user_links WHERE user_id=?');
$link->execute([$user['id']]);
$studentId = (int)$link->fetchColumn();
if (!$studentId) { http_response_code(403); exit('Your student account is not linked to a student record. Please contact the school administrator.'); }
$studentStmt = $pdo->prepare('SELECT s.full_name,s.admission_number,c.class_name,c.stream FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.id=?');
$studentStmt->execute([$studentId]);
$student = $studentStmt->fetch();
if (!$student) { http_response_code(403); exit('The linked student record could not be found. Please contact the school administrator.'); }
// Fee charges are set by the school per student, academic year and term.
$feeStmt = $pdo->prepare("SELECT COALESCE(SUM(amount_due),0) FROM student_fee_charges WHERE student_id=?");
$feeStmt->execute([$studentId]);
$totalCharged = (float)$feeStmt->fetchColumn();
$paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM fee_payments WHERE student_id=? AND status='confirmed'");
$paidStmt->execute([$studentId]);
$totalPaid = (float)$paidStmt->fetchColumn();
$balance = max(0, $totalCharged - $totalPaid);
$resultStmt = $pdo->prepare('SELECT academic_year,term,exam_type,COUNT(*) AS subject_count,AVG((marks/max_marks)*100) AS average_percentage,GROUP_CONCAT(CONCAT(subject, \' : \', FORMAT(marks,2), \'/\', FORMAT(max_marks,2)) ORDER BY subject SEPARATOR \' | \') AS subject_marks FROM student_results WHERE student_id=? GROUP BY academic_year,term,exam_type ORDER BY academic_year DESC,FIELD(term,\'Term 1\',\'Term 2\',\'Term 3\'),exam_type');
$resultStmt->execute([$studentId]);
$results = $resultStmt->fetchAll();
function student_grade(float $average): string { if($average>=80)return 'A'; if($average>=70)return 'B'; if($average>=60)return 'C'; if($average>=50)return 'D'; if($average>=40)return 'E'; return 'F'; }
$pageTitle = 'My Dashboard';
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>My Dashboard | EduManage</title><link rel="stylesheet" href="assets/css/style.css"><style>
.student-wrap{display:grid;gap:20px}.student-welcome{background:linear-gradient(120deg,#172554,#1d4ed8);color:#fff;padding:24px;border-radius:16px}.student-welcome h2{margin:5px 0}.student-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:16px}.student-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px}.student-card small{color:#64748b}.student-value{display:block;font-size:27px;font-weight:800;color:#172554;margin-top:8px}.student-panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;overflow-x:auto}.student-table{width:100%;border-collapse:collapse;min-width:650px}.student-table th,.student-table td{text-align:left;padding:12px;border-bottom:1px solid #e5e7eb;font-size:13px}.student-table th{background:#f8fafc}.grade-pill{font-weight:800;color:#1d4ed8}.student-muted{color:#64748b;font-size:13px}
</style></head><body><div class="layout"><?php require __DIR__.'/../app/includes/sidebar.php';?><main class="main-content"><?php require __DIR__.'/../app/includes/header.php';?><div class="student-wrap"><section class="student-welcome"><span>STUDENT PORTAL</span><h2>Welcome, <?=escape($student['full_name'])?></h2><p><?=escape($student['admission_number'])?> · <?=escape(trim(($student['class_name']??''). ' '.($student['stream']??'')))?></p></section>
<section class="student-cards"><article class="student-card"><small>My fee balance</small><strong class="student-value">KSh <?=number_format($balance,2)?></strong><p class="student-muted">Total charged: KSh <?=number_format($totalCharged,2)?></p><p class="student-muted">Confirmed payments: KSh <?=number_format($totalPaid,2)?></p><?php if($totalCharged<=0):?><p class="student-muted">Your fee charges have not yet been entered by the school.</p><?php endif;?></article><article class="student-card"><small>My examination records</small><strong class="student-value"><?=count($results)?></strong><p class="student-muted">Examination summaries available</p><a href="results.php">View my results</a></article></section>
<section class="student-panel"><h3>My Results</h3><p class="student-muted">Only results belonging to your student account are displayed.</p><table class="student-table"><thead><tr><th>Academic year</th><th>Term</th><th>Assessment</th><th>Subjects</th><th>Average</th><th>Grade</th></tr></thead><tbody><?php if(!$results):?><tr><td colspan="6">No examination results have been uploaded yet.</td></tr><?php else: foreach($results as $r):$avg=(float)$r['average_percentage'];?><tr><td><?=escape($r['academic_year'])?></td><td><?=escape($r['term'])?></td><td><?=escape($r['exam_type'])?></td><td><?=escape($r['subject_count'])?></td><td><?=number_format($avg,2)?>%</td><td class="grade-pill"><?=student_grade($avg)?></td></tr><?php endforeach;endif;?></tbody></table></section>
</div><?php require __DIR__.'/../app/includes/footer.php';?></main></div></body></html>
