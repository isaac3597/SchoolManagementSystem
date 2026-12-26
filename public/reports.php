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
$rankSort = $_GET['rank_sort'] ?? 'rank';
if (!in_array($rankSort, ['rank','average','name'], true)) $rankSort = 'rank';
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
    // Build a class-filtered, one-row-per-student examination report with one column per subject.
    $detailSql = "SELECT s.id AS student_id,s.class_id,s.admission_number,s.full_name,c.class_name,c.stream,
                         r.academic_year,r.term,r.exam_type,r.subject,r.marks,r.max_marks
                  FROM student_results r
                  JOIN students s ON s.id=r.student_id
                  LEFT JOIN classes c ON c.id=s.class_id
                  WHERE 1=1";
    $detailParams = [];
    $detailSql .= ' ORDER BY c.class_name,c.stream,s.full_name,r.academic_year DESC,r.term,r.exam_type,r.subject';
    $st = $pdo->prepare($detailSql); $st->execute($detailParams);
    $details = $st->fetchAll();
    $subjectNames = [];
    $groups = [];
    foreach ($details as $detail) {
        $subjectNames[$detail['subject']] = true;
        $groupKey = implode('|', [$detail['student_id'],$detail['academic_year'],$detail['term'],$detail['exam_type']]);
        if (!isset($groups[$groupKey])) {
            $groups[$groupKey] = ['first'=>$detail,'subjects'=>[],'total'=>0.0,'maximum'=>0.0];
        }
        $groups[$groupKey]['subjects'][$detail['subject']] = $detail;
        $groups[$groupKey]['total'] += (float)$detail['marks'];
        $groups[$groupKey]['maximum'] += (float)$detail['max_marks'];
    }
    $subjectNames = array_keys($subjectNames);
    sort($subjectNames, SORT_NATURAL | SORT_FLAG_CASE);
    $columns = ['Admission number','Student','Class / Stream','Year','Term','Assessment'];
    foreach ($subjectNames as $subjectName) $columns[] = $subjectName;
    $columns = array_merge($columns, ['Total marks','Average','Overall grade','Stream position','Class position']);
    // Stream position compares all streams in the same form; class position compares learners within the individual class/stream.
    $rankBuckets = ['stream'=>[], 'class'=>[]];
    foreach ($groups as $key=>$group) {
        $f=$group['first']; $avg=$group['maximum']>0?($group['total']/$group['maximum'])*100:0;
        $base=implode('|',[$f['academic_year'],$f['term'],$f['exam_type']]);
        $rankBuckets['stream'][$base.'|'.($f['class_name']??'')][]=['key'=>$key,'average'=>$avg];
        $rankBuckets['class'][$base.'|'.$f['class_id']][]=['key'=>$key,'average'=>$avg];
    }
    $rankMap=['stream'=>[],'class'=>[]];
    foreach ($rankBuckets as $kind=>$buckets) foreach ($buckets as $bucket) {
        usort($bucket, static fn($a,$b)=>$b['average']<=>$a['average']); $position=0; $previous=null;
        foreach ($bucket as $index=>$entry) { if ($previous===null || abs($entry['average']-$previous)>0.00001) $position=$index+1; $rankMap[$kind][$entry['key']]=$position; $previous=$entry['average']; }
    }
    // Stable ordering: class, assessment, then selected ranking/name order.
    uasort($groups, static function($a,$b) use ($rankSort,$rankMap) {
        $fa=$a['first'];$fb=$b['first'];
        $class=strcmp((string)$fa['class_name'],(string)$fb['class_name']); if($class!==0)return $class;
        $assessment=strcmp(implode('|',[$fa['academic_year'],$fa['term'],$fa['exam_type']]),implode('|',[$fb['academic_year'],$fb['term'],$fb['exam_type']])); if($assessment!==0)return $assessment;
        if($rankSort==='name')return strcasecmp($fa['full_name'],$fb['full_name']);
        $ka=implode('|',[$fa['student_id'],$fa['academic_year'],$fa['term'],$fa['exam_type']]);$kb=implode('|',[$fb['student_id'],$fb['academic_year'],$fb['term'],$fb['exam_type']]);
        if($rankSort==='average')return (($b['total']/$b['maximum'])<=>($a['total']/$a['maximum']));
        return (($rankMap['class'][$ka]??999999)<=>($rankMap['class'][$kb]??999999));
    });
    foreach ($groups as $groupKey=>$group) {
        $first = $group['first'];
        // Keep the selected class/stream visible, but retain whole-form peer ranks.
        if ($classId && (int)$first['class_id'] !== $classId) continue;
        $average = $group['maximum'] > 0 ? ($group['total'] / $group['maximum']) * 100 : 0;
        $grade = $average >= 80 ? 'A' : ($average >= 70 ? 'B' : ($average >= 60 ? 'C' : ($average >= 50 ? 'D' : ($average >= 40 ? 'E' : 'F'))));
        $row = [$first['admission_number'],$first['full_name'],trim(($first['class_name'] ?? '').(($first['stream'] ?? '') ? ' - '.$first['stream'] : '')),
                $first['academic_year'],$first['term'],$first['exam_type']];
        foreach ($subjectNames as $subjectName) {
            if (isset($group['subjects'][$subjectName])) {
                $subject = $group['subjects'][$subjectName];
                $row[] = number_format((float)$subject['marks'],2,'.','').' / '.number_format((float)$subject['max_marks'],2,'.','');
            } else {
                $row[] = '—';
            }
        }
        $row[] = number_format($group['total'],2,'.','').' / '.number_format($group['maximum'],2,'.','');
        $row[] = number_format($average,2,'.','').'%';
        $row[] = $grade;
        $row[] = $rankMap['stream'][$groupKey] ?? '—';
        $row[] = $rankMap['class'][$groupKey] ?? '—';
        $rows[] = $row;
    }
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
$baseQuery = http_build_query(['type'=>$type,'from'=>$from,'to'=>$to,'class_id'=>$classId,'rank_sort'=>$rankSort]);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>School Reports | EduManage</title><link rel="stylesheet" href="assets/css/style.css"><style>
.report-wrap{display:grid;gap:18px}.report-panel{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;overflow:hidden}.report-filters{display:flex;gap:12px;align-items:end;flex-wrap:wrap}.report-filters label{display:block;font-size:13px;font-weight:600;color:#334155}.report-filters input,.report-filters select{display:block;margin-top:6px;padding:10px;border:1px solid #cbd5e1;border-radius:8px;background:#fff}.report-btn{display:inline-block;border:0;border-radius:8px;padding:10px 14px;background:#1d4ed8;color:#fff;text-decoration:none;cursor:pointer;font-weight:600}.report-btn.alt{background:#e2e8f0;color:#1e293b}.report-stats{display:flex;gap:12px;flex-wrap:wrap}.report-stat{border:1px solid #e2e8f0;background:#f8fafc;border-radius:10px;padding:13px 16px}.report-stat strong{display:block;font-size:22px;margin-top:4px}.report-table-wrap{overflow:auto}.report-table{width:100%;border-collapse:collapse;min-width:760px}.report-table th,.report-table td{padding:11px;text-align:left;border-bottom:1px solid #e8edf4;font-size:13px}.report-table th{background:#f8fafc;color:#475569;position:sticky;top:0}.report-muted{color:#64748b;font-size:13px}
</style></head><body><div class="layout"><?php require __DIR__ . '/../app/includes/sidebar.php';?><main class="main-content"><?php require __DIR__ . '/../app/includes/header.php';?><div class="report-wrap">
<section class="content-card module-card"><div class="module-heading"><div class="module-symbol">R</div><div><span class="eyebrow-dark">EDUMANAGE MODULE</span><h2>School reports</h2><p>Review and export attendance, fee collection and examination records.</p></div></div></section>
<section class="report-panel"><form method="get" class="report-filters"><div><label>Report type</label><select name="type"><option value="attendance" <?=$type==='attendance'?'selected':''?>>Attendance</option><option value="fees" <?=$type==='fees'?'selected':''?>>Fees and payments</option><option value="results" <?=$type==='results'?'selected':''?>>Examination results</option></select></div><?php if($type!=='results'):?><div><label>From date</label><input type="date" name="from" value="<?=escape($from)?>"></div><div><label>To date</label><input type="date" name="to" value="<?=escape($to)?>"></div><?php endif;?><?php if($type==='results'):?><div><label>Rank / sort order</label><select name="rank_sort"><option value="rank" <?=$rankSort==='rank'?'selected':''?>>Class rank (highest first)</option><option value="average" <?=$rankSort==='average'?'selected':''?>>Average (highest first)</option><option value="name" <?=$rankSort==='name'?'selected':''?>>Student name (A–Z)</option></select></div><?php endif;?><div><label>Class</label><select name="class_id"><option value="0">All classes</option><?php foreach($classes as $c):?><option value="<?=$c['id']?>" <?=$classId===(int)$c['id']?'selected':''?>><?=escape($c['class_name'].($c['stream']?' - '.$c['stream']:''))?></option><?php endforeach;?></select></div><button class="report-btn">Generate report</button><a class="report-btn alt" href="?<?=escape($baseQuery)?>&amp;export=csv">Export CSV</a></form><p class="report-muted"><?php if($type==='results'):?>Stream position ranks learners across all streams in the same form (for example, Form 1 East and West together). Class position ranks learners within their individual class/stream. Each subject has its own column, followed by total marks, weighted average and overall grade. Ties share a rank.<?php else:?>CSV files can be opened in Microsoft Excel or imported into Google Sheets.<?php endif;?></p></section>
<section class="report-panel"><div class="report-stats"><div class="report-stat"><span>Records</span><strong><?=number_format($total)?></strong></div><?php if($type==='fees'):?><div class="report-stat"><span>Confirmed collections</span><strong>KSh <?=number_format($sum,2)?></strong></div><?php endif;?></div><h3 style="margin-top:18px"><?=escape($title)?></h3><div class="report-table-wrap"><table class="report-table"><thead><tr><?php foreach($columns as $column):?><th><?=escape($column)?></th><?php endforeach;?></tr></thead><tbody><?php if(!$rows):?><tr><td colspan="<?=count($columns)?>">No records match the selected filters.</td></tr><?php else:foreach($rows as $row):?><tr><?php foreach($row as $cell):?><td><?=escape($cell??'—')?></td><?php endforeach;?></tr><?php endforeach;endif;?></tbody></table></div></section>
</div><?php require __DIR__ . '/../app/includes/footer.php';?></main></div></body></html>
