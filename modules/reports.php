<?php
require_once '../includes/auth.php';
$reportType=$_GET['report']??'total';
$filterYear=$_GET['year']??'';
$filterGrade=$_GET['grade']??'';

$years=[]; for($y=date('Y');$y>=2015;$y--) $years[]=$y.'/'.($y+1);
$grades=['Grade 1','Grade 2','Grade 3','Grade 4','Grade 5','Grade 6','Grade 7','Grade 8','Grade 9','Grade 10','Grade 11','Grade 12','Grade 13'];

$totalReport=[];
if($reportType==='total'){
    $w=[]; $p=[];
    if($filterYear){ $w[]="a.academic_year=?"; $p[]=$filterYear; }
    if($filterGrade){ $w[]="a.grade=?"; $p[]=$filterGrade; }
    $wSQL=$w?'WHERE '.implode(' AND ',$w):'';
    $totalReport=$pdo->prepare("SELECT s.admission_no,s.full_name,s.name_with_initials,s.gender,s.race,s.contact_number,s.doc_verified,a.grade,a.stream,a.academic_year,a.admission_date FROM students s JOIN admissions a ON s.student_id=a.student_id $wSQL ORDER BY a.admission_date DESC");
    $totalReport->execute($p); $totalReport=$totalReport->fetchAll();
}

$gradeReport=[];
if($reportType==='grade'){
    $w=[]; $p=[];
    if($filterYear){ $w[]="a.academic_year=?"; $p[]=$filterYear; }
    $wSQL=$w?'WHERE '.implode(' AND ',$w):'';
    $gradeReport=$pdo->prepare("SELECT a.grade,a.stream,COUNT(*) as total,SUM(CASE WHEN s.gender='Male' THEN 1 ELSE 0 END) as males,SUM(CASE WHEN s.gender='Female' THEN 1 ELSE 0 END) as females FROM admissions a JOIN students s ON a.student_id=s.student_id $wSQL GROUP BY a.grade,a.stream ORDER BY CAST(REPLACE(a.grade,'Grade ','') AS UNSIGNED),a.stream");
    $gradeReport->execute($p); $gradeReport=$gradeReport->fetchAll();
}

$yearReport=[];
if($reportType==='year'){
    $yearReport=$pdo->query("SELECT a.academic_year,COUNT(*) as total,SUM(CASE WHEN s.gender='Male' THEN 1 ELSE 0 END) as males,SUM(CASE WHEN s.gender='Female' THEN 1 ELSE 0 END) as females FROM admissions a JOIN students s ON a.student_id=s.student_id GROUP BY a.academic_year ORDER BY a.academic_year DESC")->fetchAll();
}

$payReport=[]; $payTotals=[];
if($reportType==='payment'){
    $w=[]; $p=[];
    if($filterYear){ $w[]="a.academic_year=?"; $p[]=$filterYear; }
    $wSQL=$w?'WHERE '.implode(' AND ',$w):'';
    $payReport=$pdo->prepare("SELECT s.admission_no,s.full_name,a.grade,a.academic_year,p.amount,p.payment_date,p.payment_status,p.notes FROM payments p JOIN admissions a ON p.admission_id=a.admission_id JOIN students s ON a.student_id=s.student_id $wSQL ORDER BY p.payment_date DESC");
    $payReport->execute($p); $payReport=$payReport->fetchAll();
    $payTotals=$pdo->prepare("SELECT SUM(amount) as grand_total,SUM(CASE WHEN p.payment_status='Paid' THEN amount ELSE 0 END) as paid,SUM(CASE WHEN p.payment_status='Pending' THEN amount ELSE 0 END) as pending,SUM(CASE WHEN p.payment_status='Partial' THEN amount ELSE 0 END) as partial FROM payments p JOIN admissions a ON p.admission_id=a.admission_id $wSQL");
    $payTotals->execute($p); $payTotals=$payTotals->fetch();
}

$outReport=[]; $outTotal=0;
if($reportType==='outstanding'){
    $w=["p.payment_status IN ('Pending','Partial')"]; $p=[];
    if($filterYear){ $w[]="a.academic_year=?"; $p[]=$filterYear; }
    $wSQL='WHERE '.implode(' AND ',$w);
    $outReport=$pdo->prepare("SELECT s.admission_no,s.full_name,s.contact_number,s.guardian_name,s.guardian_type,a.grade,a.academic_year,p.amount,p.payment_status,p.payment_date FROM payments p JOIN admissions a ON p.admission_id=a.admission_id JOIN students s ON a.student_id=s.student_id $wSQL ORDER BY p.payment_date ASC");
    $outReport->execute($p); $outReport=$outReport->fetchAll();
    $outTotal=array_sum(array_column($outReport,'amount'));
}

$raceReport=[];
if($reportType==='race'){
    $w=[]; $p=[];
    if($filterYear){ $w[]="a.academic_year=?"; $p[]=$filterYear; }
    $wSQL=$w?'JOIN admissions a ON s.student_id=a.student_id WHERE '.implode(' AND ',$w):'LEFT JOIN admissions a ON s.student_id=a.student_id';
    $raceReport=$pdo->prepare("SELECT s.race,COUNT(DISTINCT s.student_id) as total,SUM(CASE WHEN s.gender='Male' THEN 1 ELSE 0 END) as males,SUM(CASE WHEN s.gender='Female' THEN 1 ELSE 0 END) as females FROM students s $wSQL GROUP BY s.race ORDER BY total DESC");
    $raceReport->execute($p); $raceReport=$raceReport->fetchAll();
}

$docReport=[]; $docCounts=['Pending'=>0,'Verified'=>0,'Rejected'=>0];
if($reportType==='documents'){
    $w=[]; $p=[];
    if($filterYear){ $w[]="a.academic_year=?"; $p[]=$filterYear; }
    if($filterGrade){ $w[]="a.grade=?"; $p[]=$filterGrade; }
    $wSQL=$w?'AND '.implode(' AND ',$w):'';
    $docReport=$pdo->prepare("SELECT s.admission_no,s.full_name,s.name_with_initials,s.doc_verified,s.guardian_name,s.guardian_type,s.contact_number,a.grade,a.academic_year FROM students s LEFT JOIN admissions a ON s.student_id=a.student_id WHERE 1=1 $wSQL ORDER BY s.doc_verified,s.full_name");
    $docReport->execute($p); $docReport=$docReport->fetchAll();
    foreach($docReport as $d) $docCounts[$d['doc_verified']]=(int)($docCounts[$d['doc_verified']]??0)+1;
}

$tabs=['total'=>'📋 Total Admissions','grade'=>'🎓 Grade-wise','year'=>'📅 Year-wise','payment'=>'💰 Payments','outstanding'=>'⚠ Outstanding','race'=>'👥 Race-wise','documents'=>'📄 Doc Status'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reports — School Admission System</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
*{scrollbar-width:thin;scrollbar-color:#c7d2fe #f0f0f0}
:root{
  --bg:#f4f6fb; --surface:#ffffff; --border:#e4e8f2; --border-h:#a5b4fc;
  --text:#1e2535; --text2:#4a5568; --muted:#8896aa;
  --indigo:#4f46e5; --green:#16a34a; --gold:#d97706; --red:#dc2626;
  --sb-bg:rgba(8,13,26,.95); --sb-border:rgba(255,255,255,.08);
  --sb-text:rgba(255,255,255,.65); --sb-white:rgba(255,255,255,.9);
  --sb-muted:rgba(255,255,255,.35); --sb-blue:#4f8ef7; --sb-purple:#7c3aed;
  --sidebar:256px;
}
body{font-family:'Outfit',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh}
.sidebar{width:var(--sidebar);min-height:100vh;background:var(--sb-bg);border-right:1px solid var(--sb-border);backdrop-filter:blur(20px);display:flex;flex-direction:column;position:fixed;top:0;left:0;z-index:200}
.sidebar::before{content:'';position:absolute;top:0;left:0;right:0;height:1px;background:linear-gradient(90deg,transparent,rgba(79,142,247,.4),transparent)}
.s-logo{padding:20px 16px 18px;border-bottom:1px solid var(--sb-border);display:flex;align-items:center;gap:12px}
.logo-ball{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,rgba(79,142,247,.3),rgba(124,58,237,.3));border:1px solid rgba(79,142,247,.3);box-shadow:0 0 20px rgba(79,142,247,.2);display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:800;color:#fff;flex-shrink:0;overflow:hidden}
.logo-ball img{width:100%;height:100%;object-fit:cover;border-radius:12px}
.logo-txt strong{display:block;font-size:12.5px;font-weight:700;color:var(--sb-white)}
.logo-txt span{font-size:9.5px;color:var(--sb-muted);letter-spacing:1px;text-transform:uppercase}
.s-nav{flex:1;padding:14px 10px;overflow-y:auto}
.s-sec{font-size:9px;color:var(--sb-muted);letter-spacing:2.5px;text-transform:uppercase;padding:12px 10px 5px;font-weight:600}
.s-link{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:11px;color:var(--sb-text);text-decoration:none;font-size:13px;transition:all .2s;margin-bottom:2px;position:relative;overflow:hidden}
.s-link::before{content:'';position:absolute;left:0;top:0;bottom:0;width:0;background:linear-gradient(90deg,rgba(79,142,247,.15),transparent);transition:.2s}
.s-link:hover{color:var(--sb-white);background:rgba(255,255,255,.05)}
.s-link:hover::before{width:100%}
.s-link.active{color:var(--sb-blue);background:rgba(79,142,247,.1);border:1px solid rgba(79,142,247,.2)}
.s-link.active::before{width:100%;background:linear-gradient(90deg,rgba(79,142,247,.08),transparent)}
.s-link.active::after{content:'';position:absolute;left:0;top:20%;bottom:20%;width:3px;background:linear-gradient(180deg,var(--sb-blue),var(--sb-purple));border-radius:0 3px 3px 0}
.s-ico{width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0;background:rgba(255,255,255,.05);transition:.2s}
.s-link.active .s-ico{background:rgba(79,142,247,.15)}
.s-link:hover .s-ico{background:rgba(255,255,255,.08)}
.s-link.logout{color:rgba(239,68,68,.6)}
.s-link.logout:hover{color:#ef4444;background:rgba(239,68,68,.08)}
.s-foot{padding:12px;border-top:1px solid var(--sb-border)}
.u-card{background:rgba(255,255,255,.04);border:1px solid var(--sb-border);border-radius:12px;padding:11px 13px;display:flex;align-items:center;gap:10px}
.u-ava{width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,var(--sb-blue),var(--sb-purple));display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;color:#fff;flex-shrink:0}
.u-name{font-size:12px;font-weight:600;color:var(--sb-white)}
.u-sub{font-size:10px;color:var(--sb-muted)}
.u-badge{margin-left:auto;font-size:9px;padding:3px 9px;border-radius:20px;font-weight:600;white-space:nowrap}
.ub-principal{background:rgba(245,158,11,.15);color:#fcd34d;border:1px solid rgba(245,158,11,.25)}
.ub-staff{background:rgba(79,142,247,.15);color:var(--sb-blue);border:1px solid rgba(79,142,247,.25)}
.main{margin-left:var(--sidebar);flex:1;display:flex;flex-direction:column;min-height:100vh}
.topbar{height:62px;padding:0 26px;background:#fff;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;box-shadow:0 1px 4px rgba(0,0,0,.06)}
.topbar h1{font-family:'Syne',sans-serif;font-size:18px;font-weight:700;color:var(--text)}
.tb-right{display:flex;align-items:center;gap:10px}
.tb-date{background:var(--bg);border:1px solid var(--border);border-radius:20px;padding:5px 14px;font-size:12px;color:var(--muted)}
.role-chip{padding:4px 13px;border-radius:20px;font-size:10px;font-weight:700;letter-spacing:.5px;text-transform:uppercase}
.rc-principal{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.rc-staff{background:#e0e7ff;color:#3730a3;border:1px solid #c7d2fe}
.content{padding:24px 26px}
/* Report Tabs */
.report-tabs{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:20px;background:#fff;padding:12px;border-radius:14px;border:1px solid var(--border);box-shadow:0 1px 4px rgba(0,0,0,.04)}
.rtab{padding:7px 14px;border-radius:8px;font-size:12.5px;font-weight:500;color:var(--text2);text-decoration:none;transition:all .18s;border:1px solid transparent;white-space:nowrap}
.rtab:hover{background:#f1f5f9;color:var(--text);border-color:var(--border)}
.rtab.active{background:#4f46e5;color:#fff;border-color:#4f46e5;font-weight:600;box-shadow:0 2px 8px rgba(79,70,229,.3)}
/* Filter bar */
.filter-bar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;align-items:center}
.filter-bar select{padding:9px 14px;border-radius:9px;border:1px solid var(--border);background:#fff;color:var(--text);font-family:'Outfit',sans-serif;font-size:13px;outline:none;transition:.2s}
.filter-bar select:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.08)}
.spacer{flex:1}
.btn{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:9px;font-family:'Outfit',sans-serif;font-size:13px;font-weight:600;cursor:pointer;border:none;text-decoration:none;transition:all .18s;white-space:nowrap}
.btn-primary{background:#4f46e5;color:#fff}
.btn-primary:hover{background:#4338ca;box-shadow:0 4px 12px rgba(79,70,229,.3)}
.btn-ghost{background:#f1f5f9;color:var(--text2);border:1px solid var(--border)}
.btn-ghost:hover{background:#e2e8f0}
.btn-print{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
.btn-print:hover{background:#dcfce7}
.btn-csv{background:#f0f9ff;color:#0369a1;border:1px solid #bae6fd}
.btn-csv:hover{background:#e0f2fe}
/* Summary boxes */
.summary-row{display:grid;gap:14px;margin-bottom:18px}
.cols-2{grid-template-columns:repeat(2,1fr)}.cols-3{grid-template-columns:repeat(3,1fr)}.cols-4{grid-template-columns:repeat(4,1fr)}
.sum-box{background:#fff;border:1px solid var(--border);border-radius:14px;padding:18px 22px;text-align:center}
.sum-box label{font-size:11px;color:var(--muted);font-weight:600;text-transform:uppercase;letter-spacing:.8px;display:block;margin-bottom:6px}
.sum-val{font-family:'Syne',sans-serif;font-size:22px;font-weight:800}
/* Table */
.table-card{background:#fff;border:1px solid var(--border);border-radius:14px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.04)}
.tc-head{padding:14px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:#fafbff}
.tc-head h3{font-size:14px;font-weight:600;color:var(--text)}
.tc-count{font-size:11px;color:var(--muted);background:var(--bg);padding:2px 10px;border-radius:20px;border:1px solid var(--border)}
table{width:100%;border-collapse:collapse}
thead th{padding:10px 14px;text-align:left;font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:1.3px;font-weight:600;background:#f8f9ff;white-space:nowrap}
tbody td{padding:11px 14px;font-size:12.5px;border-top:1px solid #f0f2fa;color:var(--text2);vertical-align:middle}
tbody tr:hover td{background:#f5f7ff}
tfoot td{padding:10px 14px;font-size:13px;font-weight:700;color:var(--text);background:#f8f9ff;border-top:2px solid var(--border)}
.no-data{padding:40px;text-align:center;color:var(--muted);font-size:13px}
/* Badges */
.badge{font-size:10.5px;padding:3px 9px;border-radius:20px;font-weight:500;display:inline-block;white-space:nowrap}
.b-blue{background:#e0e7ff;color:#3730a3;border:1px solid #c7d2fe}
.b-gold{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.b-gray{background:#f1f5f9;color:var(--text2);border:1px solid var(--border)}
.b-violet{background:#ede9fe;color:#5b21b6;border:1px solid #ddd6fe}
.b-green{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
.b-verified{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
.b-pverify{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.b-rejected{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
.b-paid{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
.b-pending{background:#fff1f2;color:#991b1b;border:1px solid #fecaca}
.b-partial{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
/* Bar track */
.bar-track{flex:1;height:6px;background:#eef0fa;border-radius:4px;overflow:hidden;border:1px solid var(--border)}
.bar-fill{height:100%;background:linear-gradient(90deg,#4f46e5,#818cf8);border-radius:4px}
/* Print */
.print-header{display:none}
@media print{
  .sidebar,.topbar,.report-tabs,.filter-bar,.no-print{display:none!important}
  .main{margin-left:0}
  .print-header{display:block;text-align:center;margin-bottom:18px;padding-bottom:14px;border-bottom:2px solid #333}
  .print-header h2{font-size:18px;font-weight:800;margin-bottom:4px}
  table{font-size:11px} thead th{background:#eee!important;color:#333!important}
  .badge{border:1px solid #999!important;color:#333!important;background:#eee!important}
}
</style>
</head>
<body>
<!-- DARK SIDEBAR -->
<?php require_once '../includes/sidebar.php'; ?>

<!-- LIGHT MAIN -->
<div class="main">
<div class="topbar">
  <h1>📊 Reports</h1>
  <div class="tb-right">
    <div class="tb-date">📅 <?=date('d M Y')?></div>
    <span class="role-chip rc-<?=strtolower($role)?>"><?=$role?></span>
  </div>
</div>
<div class="content">

  <!-- Report Tabs -->
  <div class="report-tabs no-print">
    <?php foreach($tabs as $k=>$lbl): ?>
    <a href="?report=<?=$k?><?=$filterYear?"&year=$filterYear":''?>" class="rtab <?=$reportType===$k?'active':''?>"><?=$lbl?></a>
    <?php endforeach; ?>
  </div>

  <!-- Print Header -->
  <div class="print-header">
    <h2>🏫 School Admission Management System</h2>
    <p><?=$tabs[$reportType]?> &nbsp;|&nbsp; Generated: <?=date('d M Y H:i')?></p>
    <?php if($filterYear) echo "<p>Academic Year: $filterYear</p>"; ?>
  </div>

  <!-- Filter Bar -->
  <form method="GET" class="filter-bar no-print">
    <input type="hidden" name="report" value="<?=$reportType?>">
    <select name="year">
      <option value="">All Years</option>
      <?php foreach($years as $y) echo "<option value='$y'".($filterYear===$y?' selected':'').">$y</option>"; ?>
    </select>
    <?php if(in_array($reportType,['total','documents'])): ?>
    <select name="grade">
      <option value="">All Grades</option>
      <?php foreach($grades as $g) echo "<option value='$g'".($filterGrade===$g?' selected':'').">$g</option>"; ?>
    </select>
    <?php endif; ?>
    <button type="submit" class="btn btn-primary">🔍 Filter</button>
    <a href="?report=<?=$reportType?>" class="btn btn-ghost">Reset</a>
    <div class="spacer"></div>
    <button type="button" class="btn btn-print no-print" onclick="window.print()">🖨 Print</button>
    <button type="button" class="btn btn-csv no-print" onclick="exportCSV()">📥 CSV</button>
  </form>

  <!-- 1. TOTAL ADMISSIONS -->
  <?php if($reportType==='total'): ?>
  <div class="table-card">
    <div class="tc-head"><h3>📋 Total Admissions Report</h3><span class="tc-count"><?=count($totalReport)?> records <?=$filterYear?"· $filterYear":''?></span></div>
    <?php if(count($totalReport)>0): ?>
    <table id="reportTable">
      <thead><tr><th>#</th><th>Adm. No</th><th>Full Name</th><th>Initials</th><th>Gender</th><th>Race</th><th>Grade</th><th>Year</th><th>Admitted</th><th>Doc Status</th><th>Contact</th></tr></thead>
      <tbody>
      <?php foreach($totalReport as $i=>$r):
        $dv=$r['doc_verified']??'Pending'; $dcls=['Verified'=>'b-verified','Pending'=>'b-pverify','Rejected'=>'b-rejected'][$dv]??'b-gray';
      ?>
      <tr>
        <td style="color:var(--muted);font-size:12px"><?=$i+1?></td>
        <td><span class="badge b-blue"><?=$r['admission_no']?></span></td>
        <td style="font-weight:600;color:var(--text)"><?=htmlspecialchars($r['full_name'])?></td>
        <td style="font-size:12px;color:var(--text2)"><?=htmlspecialchars($r['name_with_initials']??'—')?></td>
        <td><span class="badge b-gray"><?=$r['gender']?></span></td>
        <td style="font-size:12px;color:var(--text2)"><?=$r['race']??'—'?></td>
        <td><span class="badge b-gold"><?=$r['grade']?></span></td>
        <td style="font-size:12px;color:var(--muted)"><?=$r['academic_year']?></td>
        <td style="font-size:12px;color:var(--muted)"><?=date('d M Y',strtotime($r['admission_date']))?></td>
        <td><span class="badge <?=$dcls?>"><?=$dv?></span></td>
        <td style="font-size:12px"><?=$r['contact_number']?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="11">Total: <?=count($totalReport)?> students</td></tr></tfoot>
    </table>
    <?php else: ?><div class="no-data">No records found.</div><?php endif; ?>
  </div>

  <!-- 2. GRADE-WISE -->
  <?php elseif($reportType==='grade'): ?>
  <div class="table-card">
    <div class="tc-head"><h3>🎓 Grade-wise Report</h3><span class="tc-count"><?=$filterYear?:'All Years'?></span></div>
    <?php if(count($gradeReport)>0): ?>
    <table id="reportTable">
      <thead><tr><th>#</th><th>Grade</th><th>Stream</th><th>Total</th><th>Male</th><th>Female</th></tr></thead>
      <tbody>
      <?php $gt=0; foreach($gradeReport as $i=>$r): $gt+=$r['total']; ?>
      <tr>
        <td style="color:var(--muted);font-size:12px"><?=$i+1?></td>
        <td><span class="badge b-gold"><?=$r['grade']?></span></td>
        <td style="font-size:12px;color:var(--text2)"><?=$r['stream']??'—'?></td>
        <td style="font-weight:700;color:var(--text)"><?=$r['total']?></td>
        <td><span class="badge b-blue"><?=$r['males']?></span></td>
        <td><span class="badge b-violet"><?=$r['females']?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="3">Grand Total</td><td><?=$gt?></td><td><?=array_sum(array_column($gradeReport,'males'))?></td><td><?=array_sum(array_column($gradeReport,'females'))?></td></tr></tfoot>
    </table>
    <?php else: ?><div class="no-data">No data.</div><?php endif; ?>
  </div>

  <!-- 3. YEAR-WISE -->
  <?php elseif($reportType==='year'): ?>
  <div class="table-card">
    <div class="tc-head"><h3>📅 Year-wise Intake Report</h3><span class="tc-count"><?=count($yearReport)?> years</span></div>
    <?php if(count($yearReport)>0): $maxY=max(array_column($yearReport,'total')); ?>
    <table id="reportTable">
      <thead><tr><th>#</th><th>Academic Year</th><th>Total Admissions</th><th>Male</th><th>Female</th></tr></thead>
      <tbody>
      <?php foreach($yearReport as $i=>$r): $pct=$maxY>0?($r['total']/$maxY)*100:0; ?>
      <tr>
        <td style="color:var(--muted);font-size:12px"><?=$i+1?></td>
        <td style="font-weight:700;color:var(--text)"><?=$r['academic_year']?></td>
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <strong><?=$r['total']?></strong>
            <div class="bar-track"><div class="bar-fill" style="width:<?=$pct?>%"></div></div>
          </div>
        </td>
        <td><span class="badge b-blue"><?=$r['males']?></span></td>
        <td><span class="badge b-violet"><?=$r['females']?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="2">Grand Total</td><td><?=array_sum(array_column($yearReport,'total'))?></td><td><?=array_sum(array_column($yearReport,'males'))?></td><td><?=array_sum(array_column($yearReport,'females'))?></td></tr></tfoot>
    </table>
    <?php else: ?><div class="no-data">No data.</div><?php endif; ?>
  </div>

  <!-- 4. PAYMENT -->
  <?php elseif($reportType==='payment'): ?>
  <div class="summary-row cols-4">
    <div class="sum-box"><label>Grand Total</label><div class="sum-val" style="color:#4f46e5">LKR <?=number_format($payTotals['grand_total']??0,2)?></div></div>
    <div class="sum-box"><label>✅ Paid</label><div class="sum-val" style="color:var(--green)">LKR <?=number_format($payTotals['paid']??0,2)?></div></div>
    <div class="sum-box"><label>⏳ Pending</label><div class="sum-val" style="color:var(--red)">LKR <?=number_format($payTotals['pending']??0,2)?></div></div>
    <div class="sum-box"><label>🔄 Partial</label><div class="sum-val" style="color:var(--gold)">LKR <?=number_format($payTotals['partial']??0,2)?></div></div>
  </div>
  <div class="table-card">
    <div class="tc-head"><h3>💰 Payment Report</h3><span class="tc-count"><?=count($payReport)?> records</span></div>
    <?php if(count($payReport)>0): ?>
    <table id="reportTable">
      <thead><tr><th>#</th><th>Adm. No</th><th>Student</th><th>Grade</th><th>Year</th><th>Amount (LKR)</th><th>Date</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach($payReport as $i=>$r):
        $sbadge=['Paid'=>'b-paid','Pending'=>'b-pending','Partial'=>'b-partial'][$r['payment_status']]??'b-gray';
      ?>
      <tr>
        <td style="color:var(--muted);font-size:12px"><?=$i+1?></td>
        <td><span class="badge b-blue"><?=$r['admission_no']?></span></td>
        <td style="font-weight:600;color:var(--text)"><?=htmlspecialchars($r['full_name'])?></td>
        <td><span class="badge b-gold"><?=$r['grade']?></span></td>
        <td style="font-size:12px;color:var(--muted)"><?=$r['academic_year']?></td>
        <td style="font-weight:700;color:var(--text)"><?=number_format($r['amount'],2)?></td>
        <td style="font-size:12px;color:var(--muted)"><?=date('d M Y',strtotime($r['payment_date']))?></td>
        <td><span class="badge <?=$sbadge?>"><?=$r['payment_status']?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="5">Total</td><td>LKR <?=number_format($payTotals['grand_total']??0,2)?></td><td colspan="2"></td></tr></tfoot>
    </table>
    <?php else: ?><div class="no-data">No payment records.</div><?php endif; ?>
  </div>

  <!-- 5. OUTSTANDING -->
  <?php elseif($reportType==='outstanding'): ?>
  <div class="summary-row cols-2">
    <div class="sum-box"><label>⚠ Students with Outstanding</label><div class="sum-val" style="color:var(--red)"><?=count($outReport)?></div></div>
    <div class="sum-box"><label>Total Outstanding (LKR)</label><div class="sum-val" style="color:var(--red)">LKR <?=number_format($outTotal,2)?></div></div>
  </div>
  <div class="table-card">
    <div class="tc-head"><h3>⚠ Outstanding Fees</h3><span class="tc-count"><?=count($outReport)?> records</span></div>
    <?php if(count($outReport)>0): ?>
    <table id="reportTable">
      <thead><tr><th>#</th><th>Adm. No</th><th>Student</th><th>Guardian</th><th>Contact</th><th>Grade</th><th>Year</th><th>Amount</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach($outReport as $i=>$r): ?>
      <tr>
        <td style="color:var(--muted);font-size:12px"><?=$i+1?></td>
        <td><span class="badge b-blue"><?=$r['admission_no']?></span></td>
        <td style="font-weight:600;color:var(--text)"><?=htmlspecialchars($r['full_name'])?></td>
        <td style="font-size:12px"><?=htmlspecialchars($r['guardian_name']??'—')?><?=$r['guardian_type']?' ('.$r['guardian_type'].')':''?></td>
        <td style="font-size:12px"><?=$r['contact_number']?></td>
        <td><span class="badge b-gold"><?=$r['grade']?></span></td>
        <td style="font-size:12px;color:var(--muted)"><?=$r['academic_year']?></td>
        <td style="font-weight:700;color:var(--red)">LKR <?=number_format($r['amount'],2)?></td>
        <td><span class="badge <?=$r['payment_status']==='Pending'?'b-pending':'b-partial'?>"><?=$r['payment_status']?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="7">Total Outstanding</td><td>LKR <?=number_format($outTotal,2)?></td><td></td></tr></tfoot>
    </table>
    <?php else: ?><div class="no-data" style="color:var(--green)">✅ No outstanding fees! All payments cleared.</div><?php endif; ?>
  </div>

  <!-- 6. RACE-WISE -->
  <?php elseif($reportType==='race'): ?>
  <div class="table-card">
    <div class="tc-head"><h3>👥 Race-wise Student Report</h3><span class="tc-count"><?=$filterYear?:'All Students'?></span></div>
    <?php if(count($raceReport)>0): $rt=array_sum(array_column($raceReport,'total')); ?>
    <table id="reportTable">
      <thead><tr><th>#</th><th>Race / Ethnicity</th><th>Total Students</th><th>Male</th><th>Female</th><th>% Share</th></tr></thead>
      <tbody>
      <?php foreach($raceReport as $i=>$r): $pct=$rt>0?round($r['total']/$rt*100,1):0; ?>
      <tr>
        <td style="color:var(--muted);font-size:12px"><?=$i+1?></td>
        <td style="font-weight:600;color:var(--text)"><?=$r['race']?:'Not Specified'?></td>
        <td>
          <div style="display:flex;align-items:center;gap:10px">
            <strong><?=$r['total']?></strong>
            <div class="bar-track"><div class="bar-fill" style="width:<?=$pct?>%"></div></div>
          </div>
        </td>
        <td><span class="badge b-blue"><?=$r['males']?></span></td>
        <td><span class="badge b-violet"><?=$r['females']?></span></td>
        <td style="font-weight:600;color:#4f46e5"><?=$pct?>%</td>
      </tr>
      <?php endforeach; ?>
      </tbody>
      <tfoot><tr><td colspan="2">Total</td><td><?=$rt?></td><td><?=array_sum(array_column($raceReport,'males'))?></td><td><?=array_sum(array_column($raceReport,'females'))?></td><td>100%</td></tr></tfoot>
    </table>
    <?php else: ?><div class="no-data">No data. Add Race information in student records.</div><?php endif; ?>
  </div>

  <!-- 7. DOCUMENT STATUS -->
  <?php elseif($reportType==='documents'): ?>
  <div class="summary-row cols-3">
    <div class="sum-box"><label>✅ Verified</label><div class="sum-val" style="color:var(--green)"><?=$docCounts['Verified']??0?></div></div>
    <div class="sum-box"><label>⏳ Pending</label><div class="sum-val" style="color:var(--gold)"><?=$docCounts['Pending']??0?></div></div>
    <div class="sum-box"><label>❌ Rejected</label><div class="sum-val" style="color:var(--red)"><?=$docCounts['Rejected']??0?></div></div>
  </div>
  <div class="table-card">
    <div class="tc-head"><h3>📄 Document Verification Status Report</h3><span class="tc-count"><?=count($docReport)?> students</span></div>
    <?php if(count($docReport)>0): ?>
    <table id="reportTable">
      <thead><tr><th>#</th><th>Adm. No</th><th>Full Name</th><th>Initials</th><th>Grade</th><th>Guardian</th><th>Contact</th><th>Doc Status</th></tr></thead>
      <tbody>
      <?php foreach($docReport as $i=>$r):
        $dv=$r['doc_verified']??'Pending'; $dcls=['Verified'=>'b-verified','Pending'=>'b-pverify','Rejected'=>'b-rejected'][$dv]??'b-gray';
        $dicon=['Verified'=>'✅','Pending'=>'⏳','Rejected'=>'❌'][$dv]??'';
      ?>
      <tr>
        <td style="color:var(--muted);font-size:12px"><?=$i+1?></td>
        <td><span class="badge b-blue"><?=$r['admission_no']?></span></td>
        <td style="font-weight:600;color:var(--text)"><?=htmlspecialchars($r['full_name'])?></td>
        <td style="font-size:12px;color:var(--text2)"><?=htmlspecialchars($r['name_with_initials']??'—')?></td>
        <td><span class="badge b-gold"><?=$r['grade']??'—'?></span></td>
        <td style="font-size:12px"><?=htmlspecialchars($r['guardian_name']??'—')?><?=$r['guardian_type']?' ('.$r['guardian_type'].')':''?></td>
        <td style="font-size:12px"><?=$r['contact_number']?></td>
        <td><span class="badge <?=$dcls?>"><?=$dicon?> <?=$dv?></span></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?><div class="no-data">No records found.</div><?php endif; ?>
  </div>
  <?php endif; ?>

</div></div>

<script>
function exportCSV(){
  var t=document.getElementById('reportTable');
  if(!t){alert('No data!');return;}
  var csv=[];
  for(var row of t.rows){var cols=[];for(var c of row.cells){cols.push('"'+c.innerText.replace(/[\n\r]+/g,' ').replace(/"/g,'""').trim()+'"');}csv.push(cols.join(','));}
  var b=new Blob([csv.join('\n')],{type:'text/csv;charset=utf-8;'});
  var a=document.createElement('a'); a.href=URL.createObjectURL(b);
  a.download='report_<?=$reportType?>_<?=date('Ymd')?>.csv'; a.click();
}
</script>
</body>
</html>
