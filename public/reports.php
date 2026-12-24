<?php
require_once __DIR__ . '/../app/helpers/auth.php';
require_permission('reports.view');
$pageTitle = 'School Reports';
$user = current_user();
$type = $_GET['type'] ?? 'attendance';
$allowedTypes = ['attendance', 'fees', 'results'];
if (!in_array($type, $allowedTypes, true)) $type = 'attendance';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) $from = date('Y-m-01');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) $to = date('Y-m-d');
if ($from > $to) { [$from, $to] = [$to, $from]; }
$classId = (int)($_GET['class_id'] ?? 0);
$classes = $pdo->query('SELECT id,class_name,stream FROM classes ORDER BY class_name,stream')->fetchAll();
$rows = [];
$columns = [];
$title = '';
$params = [];

if ($type === 'attendance') {
    $title = 'Attendance report';
    $columns = ['Date', 'Admission number', 'Student', 'Class', 'Status'];
    $sql = "SELECT a.attendance_date,s.admission_number,s.full_name,c.class_name,c.stream,a.attendance_status
            FROM attendance a JOIN students s ON s.id=a.student_id
            LEFT JOIN classes c ON c.id=s.class_id
            WHERE a.attendance_date BETWEEN ? AND ?";
    $params = [$from, $to];
    if ($classId) { $sql .= ' AND s.class_id=?'; $params[] = $classId; }
    $sql .= ' ORDER BY a.attendance_date DESC,c.class_name,c.stream,s.full_name';
    $st = $pdo->prepare($sql); $st->execute($params);
    foreach ($st->fetchAll() as $r) $rows[] = [$r['attendance_date'],$r['admission_number'],$r['full_name'],trim(($r['class_name'] ?? '').' '.($r['stream'] ?? '')),$r['attendance_status']];
} elseif ($type === 'fees') {
    $title = 'Fee collection report';
    $columns = ['Payment date', 'Admission number', 'Student', 'Amount (KSh)', 'Method', 'Reference', 'Status'];
    $sql = "SELECT f.payment_date,s.admission_number,s.full_name,f.amount,f.payment_method,f.reference_number,f.status
            FROM fee_payments f JOIN students s ON s.id=f.student_id
            LEFT JOIN classes c ON c.id=s.class_id
            WHERE f.payment_date BETWEEN ? AND ?";
    $params = [$from, $to];
    if ($classId) { $sql .= ' AND s.class_id=?'; $params[] = $classId; }
    $sql .= ' ORDER BY f.payment_date DESC,f.id DESC';
    $st = $pdo->prepare($sql); $st->execute($params);
    foreach ($st->fetchAll() as $r) $rows[] = [$r['payment_date'],$r['admission_number'],$r['full_name'],number_format((float)$r['amount'],2,'.',''),$r['payment_method'],$r['reference_number'],$r['status']];
} else {
    $title = 'Examination results report';
    $columns = ['Admission number','Student','Class','Year','Term','Assessment','Subject','Marks','Out of','Percentage','Grade'];
    $sql = "SELECT s.admission_number,s.full_name,c.class_name,c.stream,r.academic_year,r.term,r.exam_type,r.subject,r.marks,r.max_marks,
                   ROUND((r.marks/r.max_marks)*100,2) AS percentage,
                   CASE WHEN (r.marks/r.max_marks)*100>=80 THEN 'A' WHEN (r.marks/r.max_marks)*100>=70 THEN 'B' WHEN (r.marks/r.max_marks)*100>=60 THEN 'C' WHEN (r.marks/r.max_marks)*100>=50 THEN 'D' WHEN (r.marks/r.max_marks)*100>=40 THEN 'E' ELSE 'F' END AS grade
            FROM student_results r JOIN students s ON s.id=r.student_id LEFT JOIN classes c ON c.id=s.class_id WHERE 1=1";
    if ($classId) { $sql .= ' AND s.class_id=?'; $params[] = $classId; }
    $sql .= ' ORDER BY r.academic_year DESC,r.term,s.full_name,r.subject';
    $st = $pdo->prepare($sql); $st->execute($params);
    foreach ($st->fetchAll() as $r) $rows[] = [$r['admission_number'],$r['full_name'],trim(($r['class_name'] ?? '').' '.($r['stream'] ?? '')),$r['academic_year'],$r['term'],$r['exam_type'],$r['subject'],number_format((float)$r['marks'],2,'.',''),number_format((float)$r['max_marks'],2,'.',''),number_format((float)$r['percentage'],2,'.',''),$r['grade']];
}

if (($_GET['export'] ?? '') === 'csv') {
    $filename = $type . '_report_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    // UTF-8 BOM helps Excel display names correctly.
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $columns);
    foreach ($rows as $row) {
        // Neutralise spreadsheet formulas in text fields.
        $safe = array_map(static function ($value) {
            $value = (string)$value;
            return preg_match('/^[=+@\\-]/', $value) ? "'" . $value : $value;
        }, $row);
        fputcsv($out, $safe);
    }
    fclose($out);
    exit;
}

$total = count($rows);
$sum = 0.0;
if ($type === 'fees') foreach ($rows as $r) if ($r[6] === 'confirmed') $sum += (float)$r[3];
$baseQuery = http_build_query(['type'=>$type,'from'=>$from,'to'=>$to,'class_id'=>$classId]);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>School Reports | EduManage</title><link rel="stylesheet" href="assets/css/style.css"><style>
.report-wrap{display:grid;gap:18px}.report-panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;overflow:hidden}.report-filters{display:flex;gap:12px;align-items:end;flex-wrap:wrap}.report-filters label{display:block;font-size:13px;font-weight:600;color:#334155}.report-filters input,.report-filters select{display:block;margin-top:6px;padding:10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff}.report-btn{display:inline-block;border:0;border-radius:8px;padding:10px 14px;background:#1d4ed8;color:#fff;text-decoration:none;cursor:pointer;font-weight:600}.report-btn.alt{background:#e2e8f0;color:#1e293b}.report-stats{display:flex;gap:12px;flex-wrap:wrap}.report-stat{border:1px solid #e2e8f0;background:#f8fafc;border-radius:10px;padding:13px 16px}.report-stat strong{display:block;font-size:22px;margin-top:4px}.report-table-wrap{overflow:auto}.report-table{width:100%;border-collapse:collapse;min-width:760px}.report-table th,.report-table td{padding:11px;text-align:left;border-bottom:1px solid #e8edf4;font-size:13px}.report-table th{background:#f8fafc;color:#475569;position:sticky;top:0}.report-muted{color:#64748b;font-size:13px}
</style></head><body><div class="layout"><?php require __DIR__ . '/../app/includes/sidebar.php';?><main class="main-content"><?php require __DIR__ . '/../app/includes/header.php';?><div class="report-wrap">
<section class="content-card module-card"><div class="module-heading"><div class="module-symbol">R</div><div><span class="eyebrow-dark">EDUMANAGE MODULE</span><h2>School reports</h2><p>Review and export attendance, fee collection and examination records.</p></div></div></section>
<section class="report-panel"><form method="get" class="report-filters"><div><label>Report type</label><select name="type"><option value="attendance" <?=$type==='attendance'?'selected':''?>>Attendance</option><option value="fees" <?=$type==='fees'?'selected':''?>>Fees and payments</option><option value="results" <?=$type==='results'?'selected':''?>>Examination results</option></select></div><?php if($type!=='results'):?><div><label>From date</label><input type="date" name="from" value="<?=escape($from)?>"></div><div><label>To date</label><input type="date" name="to" value="<?=escape($to)?>"></div><?php endif;?><div><label>Class</label><select name="class_id"><option value="0">All classes</option><?php foreach($classes as $c):?><option value="<?=$c['id']?>" <?=$classId===(int)$c['id']?'selected':''?>><?=escape($c['class_name'].($c['stream']?' - '.$c['stream']:''))?></option><?php endforeach;?></select></div><button class="report-btn">Generate report</button><a class="report-btn alt" href="?<?=escape($baseQuery)?>&amp;export=csv">Export CSV</a></form><p class="report-muted">CSV files can be opened in Microsoft Excel or imported into Google Sheets.</p></section>
<section class="report-panel"><div class="report-stats"><div class="report-stat"><span>Records</span><strong><?=number_format($total)?></strong></div><?php if($type==='fees'):?><div class="report-stat"><span>Confirmed collections</span><strong>KSh <?=number_format($sum,2)?></strong></div><?php endif;?></div><h3 style="margin-top:18px"><?=escape($title)?></h3><div class="report-table-wrap"><table class="report-table"><thead><tr><?php foreach($columns as $column):?><th><?=escape($column)?></th><?php endforeach;?></tr></thead><tbody><?php if(!$rows):?><tr><td colspan="<?=count($columns)?>">No records match the selected filters.</td></tr><?php else:foreach($rows as $row):?><tr><?php foreach($row as $cell):?><td><?=escape($cell??'—')?></td><?php endforeach;?></tr><?php endforeach;endif;?></tbody></table></div></section>
</div><?php require __DIR__ . '/../app/includes/footer.php';?></main></div></body></html>
