<?php
require_once '../includes/auth.php';
$msg=''; $msgType='';

function generateAdmNo($pdo){
    $year=date('Y');
    $last=$pdo->query("SELECT admission_no FROM students ORDER BY student_id DESC LIMIT 1")->fetchColumn();
    $seq=1;
    if($last){ $parts=explode('-',$last); $seq=(int)end($parts)+1; }
    return 'ADM-'.$year.'-'.str_pad($seq,4,'0',STR_PAD_LEFT);
}

if($role==='Principal' && isset($_GET['delete'])){
    $delId = (int)$_GET['delete'];
    try {
        $pdo->beginTransaction();

        // Step 1: Get all admission_ids for this student
        $admIds = $pdo->prepare("SELECT admission_id FROM admissions WHERE student_id=?");
        $admIds->execute([$delId]);
        $admIds = $admIds->fetchAll(PDO::FETCH_COLUMN);

        // Step 2: Delete payments linked to those admissions
        if(!empty($admIds)){
            $in = implode(',', array_fill(0, count($admIds), '?'));
            $pdo->prepare("DELETE FROM payments WHERE admission_id IN ($in)")->execute($admIds);
        }

        // Step 3: Delete admissions
        $pdo->prepare("DELETE FROM admissions WHERE student_id=?")->execute([$delId]);

        // Step 4: Delete student
        $pdo->prepare("DELETE FROM students WHERE student_id=?")->execute([$delId]);

        $pdo->commit();
        $msg='Student and all related records deleted successfully.';
    } catch(PDOException $e){
        $pdo->rollBack();
        $msg='Error deleting student: ' . $e->getMessage();
        $msgType='error';
    }
    if(!$msgType) $msgType='success';
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    $editId=(int)($_POST['edit_id']??0);
    $data=[$_POST['full_name'],$_POST['name_with_initials'],$_POST['dob'],$_POST['birth_certificate_no'],
        $_POST['gender'],$_POST['race'],$_POST['religion'],$_POST['guardian_name'],$_POST['guardian_type'],
        $_POST['address'],$_POST['contact_number'],$_POST['whatsapp_no'],$_POST['email'],$_POST['doc_verified']];
    if($editId>0){
        $data[]=$editId;
        $pdo->prepare("UPDATE students SET full_name=?,name_with_initials=?,dob=?,birth_certificate_no=?,
            gender=?,race=?,religion=?,guardian_name=?,guardian_type=?,address=?,contact_number=?,
            whatsapp_no=?,email=?,doc_verified=? WHERE student_id=?")->execute($data);
        $msg='Student updated successfully!';
    } else {
        $admNo=generateAdmNo($pdo);
        array_unshift($data,$admNo);
        $pdo->prepare("INSERT INTO students(admission_no,full_name,name_with_initials,dob,birth_certificate_no,
            gender,race,religion,guardian_name,guardian_type,address,contact_number,whatsapp_no,email,doc_verified)
            VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute($data);
        $newId=$pdo->lastInsertId();
        $grade=$_POST['grade'];
        $stream=in_array($grade,['Grade 12','Grade 13'])?($_POST['stream']??null):null;
        $pdo->prepare("INSERT INTO admissions(student_id,grade,stream,academic_year,admission_date) VALUES(?,?,?,?,?)")
            ->execute([$newId,$grade,$stream,$_POST['academic_year'],$_POST['admission_date']]);
        $msg="Student added! Admission No: <strong>$admNo</strong>";
    }
    $msgType='success';
}

$search=trim($_GET['search']??''); $filterGrade=$_GET['grade']??''; $filterYear=$_GET['year']??''; $filterDoc=$_GET['doc']??'';
$where=[]; $params=[];
if($search){ $where[]="(s.full_name LIKE ? OR s.admission_no LIKE ? OR s.name_with_initials LIKE ?)"; $params[]="%$search%"; $params[]="%$search%"; $params[]="%$search%"; }
if($filterGrade){ $where[]="a.grade=?"; $params[]=$filterGrade; }
if($filterYear){ $where[]="a.academic_year=?"; $params[]=$filterYear; }
if($filterDoc){ $where[]="s.doc_verified=?"; $params[]=$filterDoc; }
$wSQL=count($where)?'WHERE '.implode(' AND ',$where):'';
$students=$pdo->prepare("SELECT s.*,a.grade,a.stream,a.academic_year,a.admission_date FROM students s LEFT JOIN admissions a ON s.student_id=a.student_id $wSQL ORDER BY s.student_id DESC");
$students->execute($params); $students=$students->fetchAll();

$cTotal   =$pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$cVerified=$pdo->query("SELECT COUNT(*) FROM students WHERE doc_verified='Verified'")->fetchColumn();
$cPending =$pdo->query("SELECT COUNT(*) FROM students WHERE doc_verified='Pending'")->fetchColumn();
$cRejected=$pdo->query("SELECT COUNT(*) FROM students WHERE doc_verified='Rejected'")->fetchColumn();

$editStudent=null;
if(isset($_GET['edit'])){
    $editStudent=$pdo->prepare("SELECT s.*,a.grade,a.stream,a.academic_year,a.admission_date FROM students s LEFT JOIN admissions a ON s.student_id=a.student_id WHERE s.student_id=?");
    $editStudent->execute([(int)$_GET['edit']]); $editStudent=$editStudent->fetch();
}
$viewStudent=null;
if(isset($_GET['view'])){
    $viewStudent=$pdo->prepare("SELECT s.*,a.grade,a.stream,a.academic_year,a.admission_date FROM students s LEFT JOIN admissions a ON s.student_id=a.student_id WHERE s.student_id=?");
    $viewStudent->execute([(int)$_GET['view']]); $viewStudent=$viewStudent->fetch();
}

$years=[]; for($y=date('Y');$y>=2015;$y--) $years[]=$y.'/'.($y+1);
$grades=['Grade 1','Grade 2','Grade 3','Grade 4','Grade 5','Grade 6','Grade 7','Grade 8','Grade 9','Grade 10','Grade 11','Grade 12','Grade 13'];
$streams=['Science Stream (Biology)','Science Stream (Maths)','Arts Stream','Commerce Stream','Technology Stream'];
$races=['Sinhalese','Tamil','Muslim','Burgher','Malay','Other'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Students — School Admission System</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
*{scrollbar-width:thin;scrollbar-color:#c7d2fe #f0f0f0}
:root{
  /* MAIN — LIGHT (same as dashboard) */
  --bg:#f4f6fb;
  --surface:#ffffff;
  --border:#e4e8f2;
  --border-h:#a5b4fc;
  --text:#1e2535;
  --text2:#4a5568;
  --muted:#8896aa;
  --indigo:#4f46e5;
  --blue:#6366f1;
  --green:#16a34a;
  --gold:#d97706;
  --red:#dc2626;
  --violet:#7c3aed;
  /* SIDEBAR — DARK (same as dashboard) */
  --sb-bg:rgba(8,13,26,.95);
  --sb-border:rgba(255,255,255,.08);
  --sb-text:rgba(255,255,255,.65);
  --sb-white:rgba(255,255,255,.9);
  --sb-muted:rgba(255,255,255,.35);
  --sb-blue:#4f8ef7;
  --sb-purple:#7c3aed;
  --sidebar:256px;
}
body{font-family:'Outfit',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh}

/* ── SIDEBAR DARK ── */
.sidebar{width:var(--sidebar);min-height:100vh;background:var(--sb-bg);border-right:1px solid var(--sb-border);
  backdrop-filter:blur(20px);display:flex;flex-direction:column;position:fixed;top:0;left:0;z-index:200}
.sidebar::before{content:'';position:absolute;top:0;left:0;right:0;height:1px;
  background:linear-gradient(90deg,transparent,rgba(79,142,247,.4),transparent)}
.s-logo{padding:20px 16px 18px;border-bottom:1px solid var(--sb-border);display:flex;align-items:center;gap:12px}
.logo-ball{width:40px;height:40px;border-radius:12px;background:linear-gradient(135deg,rgba(79,142,247,.3),rgba(124,58,237,.3));
  border:1px solid rgba(79,142,247,.3);box-shadow:0 0 20px rgba(79,142,247,.2);
  display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:800;color:#fff;flex-shrink:0;overflow:hidden}
.logo-ball img{width:100%;height:100%;object-fit:cover;border-radius:12px}
.logo-txt strong{display:block;font-size:12.5px;font-weight:700;color:var(--sb-white)}
.logo-txt span{font-size:9.5px;color:var(--sb-muted);letter-spacing:1px;text-transform:uppercase}
.s-nav{flex:1;padding:14px 10px;overflow-y:auto}
.s-sec{font-size:9px;color:var(--sb-muted);letter-spacing:2.5px;text-transform:uppercase;padding:12px 10px 5px;font-weight:600}
.s-link{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:11px;
  color:var(--sb-text);text-decoration:none;font-size:13px;transition:all .2s;margin-bottom:2px;position:relative;overflow:hidden}
.s-link::before{content:'';position:absolute;left:0;top:0;bottom:0;width:0;
  background:linear-gradient(90deg,rgba(79,142,247,.15),transparent);transition:.2s}
.s-link:hover{color:var(--sb-white);background:rgba(255,255,255,.05)}
.s-link:hover::before{width:100%}
.s-link.active{color:var(--sb-blue);background:rgba(79,142,247,.1);border:1px solid rgba(79,142,247,.2)}
.s-link.active::before{width:100%;background:linear-gradient(90deg,rgba(79,142,247,.08),transparent)}
.s-link.active::after{content:'';position:absolute;left:0;top:20%;bottom:20%;width:3px;
  background:linear-gradient(180deg,var(--sb-blue),var(--sb-purple));border-radius:0 3px 3px 0}
.s-ico{width:30px;height:30px;border-radius:8px;display:flex;align-items:center;justify-content:center;
  font-size:14px;flex-shrink:0;background:rgba(255,255,255,.05);transition:.2s}
.s-link.active .s-ico{background:rgba(79,142,247,.15)}
.s-link:hover .s-ico{background:rgba(255,255,255,.08)}
.s-link.logout{color:rgba(239,68,68,.6)}
.s-link.logout:hover{color:#ef4444;background:rgba(239,68,68,.08)}
.s-foot{padding:12px;border-top:1px solid var(--sb-border)}
.u-card{background:rgba(255,255,255,.04);border:1px solid var(--sb-border);border-radius:12px;padding:11px 13px;display:flex;align-items:center;gap:10px}
.u-ava{width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,var(--sb-blue),var(--sb-purple));
  display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;color:#fff;flex-shrink:0}
.u-name{font-size:12px;font-weight:600;color:var(--sb-white)}
.u-sub{font-size:10px;color:var(--sb-muted)}
.u-badge{margin-left:auto;font-size:9px;padding:3px 9px;border-radius:20px;font-weight:600;white-space:nowrap}
.ub-principal{background:rgba(245,158,11,.15);color:#fcd34d;border:1px solid rgba(245,158,11,.25)}
.ub-staff{background:rgba(79,142,247,.15);color:var(--sb-blue);border:1px solid rgba(79,142,247,.25)}

/* ── MAIN LIGHT ── */
.main{margin-left:var(--sidebar);flex:1;display:flex;flex-direction:column;min-height:100vh}

.topbar{height:62px;padding:0 26px;background:#fff;border-bottom:1px solid var(--border);
  display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;
  box-shadow:0 1px 4px rgba(0,0,0,.06)}
.topbar h1{font-family:'Syne',sans-serif;font-size:18px;font-weight:700;color:var(--text)}
.tb-right{display:flex;align-items:center;gap:10px}
.tb-date{background:var(--bg);border:1px solid var(--border);border-radius:20px;padding:5px 14px;font-size:12px;color:var(--muted)}
.role-chip{padding:4px 13px;border-radius:20px;font-size:10px;font-weight:700;letter-spacing:.5px;text-transform:uppercase}
.rc-principal{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.rc-staff{background:#e0e7ff;color:#3730a3;border:1px solid #c7d2fe}

.content{padding:24px 26px}

/* Alert */
.alert{padding:12px 18px;border-radius:10px;margin-bottom:18px;font-size:13.5px;font-weight:500}
.alert.success{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
.alert.error  {background:#fef2f2;color:#991b1b;border:1px solid #fecaca}

/* Stat cards — LIGHT */
.stats-grid{display:grid;gap:14px;margin-bottom:22px}
.cols-4{grid-template-columns:repeat(4,1fr)}
.cols-3{grid-template-columns:repeat(3,1fr)}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;
  padding:18px 20px;display:flex;align-items:center;gap:14px;transition:all .22s;text-decoration:none;cursor:default}
.stat-card:hover{border-color:var(--border-h);transform:translateY(-3px);box-shadow:0 6px 20px rgba(99,102,241,.1)}
.stat-card.active-f{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1)}
.sc-ico{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.i1{background:#eff0ff} .i2{background:#fef9ec} .i3{background:#f0fdf4} .i4{background:#fff1f2} .i5{background:#f5f3ff}
.sc-num{font-family:'Syne',sans-serif;font-size:24px;font-weight:800;color:var(--text);line-height:1;margin-bottom:2px}
.sc-lbl{font-size:11px;color:var(--muted);font-weight:500;text-transform:uppercase;letter-spacing:.8px}

/* Section header */
.sec-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.sec-head h2{font-size:16px;font-weight:700;color:var(--text)}
.sec-head span{font-size:12px;color:var(--muted);margin-left:8px}

/* Search bar */
.search-bar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;align-items:center}
.search-bar input,.search-bar select{
  padding:9px 14px;border-radius:9px;border:1px solid var(--border);
  background:#fff;color:var(--text);font-family:'Outfit',sans-serif;font-size:13px;outline:none;transition:.2s}
.search-bar input{flex:1;min-width:200px}
.search-bar input:focus,.search-bar select:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.08)}
.search-bar select{color:var(--text2)}

/* Buttons */
.btn{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:9px;
  font-family:'Outfit',sans-serif;font-size:13px;font-weight:600;cursor:pointer;
  border:none;text-decoration:none;transition:all .18s;white-space:nowrap}
.btn-primary{background:#4f46e5;color:#fff}
.btn-primary:hover{background:#4338ca;box-shadow:0 4px 12px rgba(79,70,229,.3)}
.btn-ghost{background:#f1f5f9;color:var(--text2);border:1px solid var(--border)}
.btn-ghost:hover{background:#e2e8f0}
.btn-sm{padding:5px 11px;font-size:12px;border-radius:7px}
.btn-success{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
.btn-success:hover{background:#bbf7d0}
.btn-warn{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.btn-warn:hover{background:#fde68a}
.btn-danger{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
.btn-danger:hover{background:#fecaca}

/* Table card — LIGHT */
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;
  box-shadow:0 1px 4px rgba(0,0,0,.04)}
.tc-head{padding:14px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:#fafbff}
.tc-head h3{font-size:14px;font-weight:600;color:var(--text)}
.tc-count{font-size:11px;color:var(--muted);background:var(--bg);padding:2px 10px;border-radius:20px;border:1px solid var(--border)}
table{width:100%;border-collapse:collapse}
thead th{padding:10px 14px;text-align:left;font-size:10px;color:var(--muted);text-transform:uppercase;
  letter-spacing:1.3px;font-weight:600;background:#f8f9ff;white-space:nowrap}
tbody td{padding:11px 14px;font-size:12.5px;border-top:1px solid #f0f2fa;color:var(--text2);vertical-align:middle}
tbody tr:hover td{background:#f5f7ff}
.no-data{padding:40px;text-align:center;color:var(--muted);font-size:13px}

/* Badges — LIGHT */
.badge{font-size:10.5px;padding:3px 9px;border-radius:20px;font-weight:500;display:inline-block;white-space:nowrap}
.b-blue    {background:#e0e7ff;color:#3730a3;border:1px solid #c7d2fe}
.b-gold    {background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.b-green   {background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
.b-red     {background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
.b-gray    {background:#f1f5f9;color:var(--text2);border:1px solid var(--border)}
.b-violet  {background:#ede9fe;color:#5b21b6;border:1px solid #ddd6fe}
.b-verified{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
.b-pverify {background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.b-rejected{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}

/* Modal */
.modal-overlay{
  position:fixed;inset:0;
  background:rgba(15,20,40,.45);
  backdrop-filter:blur(4px);
  z-index:1000;
  display:none;
  align-items:flex-start;
  justify-content:center;
  padding:24px 16px;
  overflow-y:auto;
  -webkit-overflow-scrolling:touch;
}
.modal-overlay.open{display:flex}
.modal{
  background:#fff;border-radius:18px;width:100%;max-width:720px;
  display:flex;flex-direction:column;overflow:hidden;
  box-shadow:0 20px 60px rgba(0,0,0,.15);border:1px solid var(--border);
  margin:auto;
}
.modal-header{padding:18px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:#fafbff;position:sticky;top:0;z-index:10}
.modal-header h3{font-size:15px;font-weight:700;color:var(--text)}
.modal-close{background:none;border:none;font-size:18px;cursor:pointer;color:var(--muted);
  width:30px;height:30px;border-radius:7px;display:flex;align-items:center;justify-content:center;transition:.18s}
.modal-close:hover{background:#f1f5f9;color:var(--text)}
.modal-body{padding:22px;overflow:visible;flex:1}
.modal-footer{padding:14px 22px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;background:#fafbff;position:sticky;bottom:0;z-index:10}

/* Form */
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.form-group{display:flex;flex-direction:column;gap:6px}
.form-group.full{grid-column:1/-1}
.form-group label{font-size:11.5px;font-weight:600;color:var(--text2);text-transform:uppercase;letter-spacing:.8px}
.form-group input,.form-group select,.form-group textarea{
  padding:9px 13px;border-radius:9px;border:1px solid var(--border);background:#fff;
  font-family:'Outfit',sans-serif;font-size:13px;color:var(--text);outline:none;transition:.2s}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{
  border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.08)}
.form-group textarea{resize:vertical;min-height:70px}
.f-sec{grid-column:1/-1;font-size:11px;font-weight:700;color:var(--indigo);
  text-transform:uppercase;letter-spacing:1.5px;padding:8px 0 4px;
  border-bottom:1px solid #e0e7ff;margin-top:6px}

/* Detail view */
.d-sec{font-size:10.5px;font-weight:700;color:var(--indigo);text-transform:uppercase;
  letter-spacing:1.5px;margin:16px 0 8px;padding-bottom:6px;border-bottom:1px solid #e0e7ff}
.d-row{display:flex;padding:8px 0;border-bottom:1px solid #f8f9ff}
.d-lbl{width:160px;font-size:12px;color:var(--muted);font-weight:500;flex-shrink:0}
.d-val{font-size:13px;color:var(--text);font-weight:500;flex:1}
</style>
</head>
<body>

<!-- ── DARK SIDEBAR (exact same as dashboard) ── -->
<?php require_once '../includes/sidebar.php'; ?>

<!-- ── LIGHT MAIN ── -->
<div class="main">
<div class="topbar">
  <h1>👨‍🎓 Students</h1>
  <div class="tb-right">
    <div class="tb-date">📅 <?=date('d M Y')?></div>
    <span class="role-chip rc-<?=strtolower($role)?>"><?=$role?></span>
  </div>
</div>
<div class="content">

<?php if($msg): ?><div class="alert <?=$msgType?>"><?=$msg?></div><?php endif; ?>

<!-- Stats -->
<div class="stats-grid cols-4">
  <div class="stat-card"><div class="sc-ico i1">👨‍🎓</div><div><div class="sc-num"><?=$cTotal?></div><div class="sc-lbl">Total Students</div></div></div>
  <a href="?doc=Verified" class="stat-card <?=$filterDoc==='Verified'?'active-f':''?>"><div class="sc-ico i3">✅</div><div><div class="sc-num"><?=$cVerified?></div><div class="sc-lbl">Docs Verified</div></div></a>
  <a href="?doc=Pending"  class="stat-card <?=$filterDoc==='Pending' ?'active-f':''?>"><div class="sc-ico i2">⏳</div><div><div class="sc-num"><?=$cPending?></div><div class="sc-lbl">Docs Pending</div></div></a>
  <a href="?doc=Rejected" class="stat-card <?=$filterDoc==='Rejected'?'active-f':''?>"><div class="sc-ico i4">❌</div><div><div class="sc-num"><?=$cRejected?></div><div class="sc-lbl">Docs Rejected</div></div></a>
</div>

<div class="sec-head">
  <div><h2>Student Records</h2><span><?=count($students)?> records</span></div>
  <button class="btn btn-primary" onclick="openModal()">＋ Add New Student</button>
</div>

<!-- Search & Filter -->
<form method="GET" class="search-bar">
  <input type="text" name="search" placeholder="🔍 Search name, initials or admission no..." value="<?=htmlspecialchars($search)?>">
  <select name="grade">
    <option value="">All Grades</option>
    <?php foreach($grades as $g) echo "<option value='$g'".($filterGrade===$g?' selected':'').">$g</option>"; ?>
  </select>
  <select name="year">
    <option value="">All Years</option>
    <?php foreach($years as $y) echo "<option value='$y'".($filterYear===$y?' selected':'').">$y</option>"; ?>
  </select>
  <select name="doc">
    <option value="">All Doc Status</option>
    <option value="Verified" <?=$filterDoc==='Verified'?'selected':''?>>✅ Verified</option>
    <option value="Pending"  <?=$filterDoc==='Pending' ?'selected':''?>>⏳ Pending</option>
    <option value="Rejected" <?=$filterDoc==='Rejected'?'selected':''?>>❌ Rejected</option>
  </select>
  <button type="submit" class="btn btn-primary">Search</button>
  <a href="students.php" class="btn btn-ghost">Reset</a>
</form>

<!-- Table -->
<div class="table-card">
  <div class="tc-head"><h3>All Students</h3><span class="tc-count"><?=count($students)?> records</span></div>
  <?php if(count($students)>0): ?>
  <table>
    <thead><tr>
      <th>#</th><th>Adm. No</th><th>Full Name</th><th>Initials</th>
      <th>Gender</th><th>Race</th><th>Grade</th><th>Year</th><th>Doc Status</th><th>Contact</th><th>Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach($students as $i=>$s):
      $dv=$s['doc_verified']??'Pending';
      $dcls=['Verified'=>'b-verified','Pending'=>'b-pverify','Rejected'=>'b-rejected'][$dv]??'b-gray';
      $dicon=['Verified'=>'✅','Pending'=>'⏳','Rejected'=>'❌'][$dv]??'';
    ?>
    <tr>
      <td style="color:var(--muted);font-size:12px"><?=$i+1?></td>
      <td><span class="badge b-blue"><?=$s['admission_no']?></span></td>
      <td>
        <div style="font-weight:600;color:var(--text);font-size:13px"><?=htmlspecialchars($s['full_name'])?></div>
        <?php if($s['email']): ?><div style="font-size:10.5px;color:var(--muted)"><?=$s['email']?></div><?php endif; ?>
      </td>
      <td style="font-size:12px;color:var(--text2)"><?=htmlspecialchars($s['name_with_initials']??'—')?></td>
      <td><span class="badge b-gray"><?=$s['gender']??'—'?></span></td>
      <td style="font-size:12px;color:var(--text2)"><?=$s['race']??'—'?></td>
      <td>
        <span class="badge b-gold"><?=$s['grade']??'—'?></span>
        <?php if($s['stream']??''): ?><div style="font-size:10px;color:var(--muted);margin-top:2px"><?=$s['stream']?></div><?php endif; ?>
      </td>
      <td style="font-size:12px;color:var(--muted)"><?=$s['academic_year']??'—'?></td>
      <td><span class="badge <?=$dcls?>"><?=$dicon?> <?=$dv?></span></td>
      <td style="font-size:12px"><?=$s['contact_number']??'—'?></td>
      <td>
        <div style="display:flex;gap:5px;flex-wrap:wrap">
          <a href="?view=<?=$s['student_id']?>" class="btn btn-sm btn-success">View</a>
          <a href="?edit=<?=$s['student_id']?>" class="btn btn-sm btn-warn">Edit</a>
          <?php if($role==='Principal'): ?>
          <a href="?delete=<?=$s['student_id']?>" class="btn btn-sm btn-danger"
             onclick="return confirm('Delete <?=htmlspecialchars($s['full_name'])?>?')">Delete</a>
          <?php endif; ?>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
  <div class="no-data">No students found.<br><br><button class="btn btn-primary btn-sm" onclick="openModal()">Add first student →</button></div>
  <?php endif; ?>
</div>

</div></div>

<!-- ══ ADD / EDIT MODAL ══ -->
<div class="modal-overlay <?=$editStudent?'open':''?>" id="modalOverlay">
<div class="modal">
  <div class="modal-header">
    <h3><?=$editStudent?'✏ Edit Student':'➕ Add New Student'?></h3>
    <button class="modal-close" onclick="closeModal()">✕</button>
  </div>
  <form method="POST">
  <?php if($editStudent): ?><input type="hidden" name="edit_id" value="<?=$editStudent['student_id']?>"><?php endif; ?>
  <div class="modal-body"><div class="form-grid">

    <div class="f-sec">👤 Personal Details</div>
    <div class="form-group full">
      <label>Full Name *</label>
      <input type="text" name="full_name" required placeholder="e.g. Kavindu Ashan Perera"
        value="<?=htmlspecialchars($editStudent['full_name']??'')?>">
    </div>
    <div class="form-group">
      <label>Name with Initials</label>
      <input type="text" name="name_with_initials" placeholder="e.g. K.A. Perera"
        value="<?=htmlspecialchars($editStudent['name_with_initials']??'')?>">
    </div>
    <div class="form-group">
      <label>Date of Birth</label>
      <input type="date" name="dob" value="<?=$editStudent['dob']??''?>">
    </div>
    <div class="form-group">
      <label>Birth Certificate No</label>
      <input type="text" name="birth_certificate_no" placeholder="BC/XXXXXX"
        value="<?=htmlspecialchars($editStudent['birth_certificate_no']??'')?>">
    </div>
    <div class="form-group">
      <label>Gender</label>
      <select name="gender">
        <option value="">-- Select --</option>
        <?php foreach(['Male','Female','Other'] as $g): ?>
        <option value="<?=$g?>" <?=($editStudent['gender']??'')===$g?'selected':''?>><?=$g?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Race</label>
      <select name="race">
        <option value="">-- Select --</option>
        <?php foreach($races as $r): ?>
        <option value="<?=$r?>" <?=($editStudent['race']??'')===$r?'selected':''?>><?=$r?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Religion</label>
      <select name="religion">
        <option value="">-- Select --</option>
        <?php foreach(['Buddhism','Hinduism','Islam','Christianity','Other'] as $r): ?>
        <option value="<?=$r?>" <?=($editStudent['religion']??'')===$r?'selected':''?>><?=$r?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Document Verification</label>
      <select name="doc_verified">
        <?php foreach(['Pending'=>'⏳ Pending','Verified'=>'✅ Verified','Rejected'=>'❌ Rejected'] as $k=>$v): ?>
        <option value="<?=$k?>" <?=($editStudent['doc_verified']??'Pending')===$k?'selected':''?>><?=$v?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="f-sec">👨‍👩‍👧 Guardian / Parent Details</div>
    <div class="form-group">
      <label>Guardian Type</label>
      <select name="guardian_type">
        <option value="">-- Select --</option>
        <?php foreach(['Father','Mother','Guardian'] as $g): ?>
        <option value="<?=$g?>" <?=($editStudent['guardian_type']??'')===$g?'selected':''?>><?=$g?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Father / Mother / Guardian Name</label>
      <input type="text" name="guardian_name" placeholder="Full name of guardian"
        value="<?=htmlspecialchars($editStudent['guardian_name']??'')?>">
    </div>

    <div class="f-sec">📞 Contact Details</div>
    <div class="form-group full">
      <label>Address</label>
      <textarea name="address" placeholder="Full home address..."><?=htmlspecialchars($editStudent['address']??'')?></textarea>
    </div>
    <div class="form-group">
      <label>Contact Number</label>
      <input type="text" name="contact_number" placeholder="07X-XXXXXXX"
        value="<?=htmlspecialchars($editStudent['contact_number']??'')?>">
    </div>
    <div class="form-group">
      <label>WhatsApp Number</label>
      <input type="text" name="whatsapp_no" placeholder="07X-XXXXXXX"
        value="<?=htmlspecialchars($editStudent['whatsapp_no']??'')?>">
    </div>
    <div class="form-group full">
      <label>Email Address</label>
      <input type="email" name="email" placeholder="student@email.com"
        value="<?=htmlspecialchars($editStudent['email']??'')?>">
    </div>

    <?php if(!$editStudent): ?>
    <div class="f-sec">🎓 Admission Details</div>
    <div class="form-group">
      <label>Grade *</label>
      <select name="grade" id="gradeSelect" required onchange="toggleStream()">
        <option value="">-- Select Grade --</option>
        <optgroup label="── Primary (1–5) ──">
          <?php foreach(['Grade 1','Grade 2','Grade 3','Grade 4','Grade 5'] as $g): ?>
          <option value="<?=$g?>"><?=$g?></option><?php endforeach; ?>
        </optgroup>
        <optgroup label="── Junior Secondary (6–9) ──">
          <?php foreach(['Grade 6','Grade 7','Grade 8','Grade 9'] as $g): ?>
          <option value="<?=$g?>"><?=$g?></option><?php endforeach; ?>
        </optgroup>
        <optgroup label="── O/L (10–11) ──">
          <option value="Grade 10">Grade 10</option>
          <option value="Grade 11">Grade 11</option>
        </optgroup>
        <optgroup label="── A/L (12–13) ──">
          <option value="Grade 12">Grade 12</option>
          <option value="Grade 13">Grade 13</option>
        </optgroup>
      </select>
    </div>
    <div class="form-group" id="streamGroup" style="display:none">
      <label>A/L Stream</label>
      <select name="stream">
        <option value="">-- Select --</option>
        <?php foreach($streams as $s): ?><option value="<?=$s?>"><?=$s?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Academic Year *</label>
      <select name="academic_year" required>
        <?php foreach($years as $y) echo "<option value='$y'>$y</option>"; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Admission Date *</label>
      <input type="date" name="admission_date" required value="<?=date('Y-m-d')?>">
    </div>
    <?php endif; ?>

  </div></div>
  <div class="modal-footer">
    <button type="button" class="btn btn-ghost" onclick="closeModal()">Cancel</button>
    <button type="submit" class="btn btn-primary"><?=$editStudent?'💾 Update Student':'➕ Add Student'?></button>
  </div>
  </form>
</div></div>

<!-- ══ VIEW DETAIL MODAL ══ -->
<?php if($viewStudent):
  $dv=$viewStudent['doc_verified']??'Pending';
  $dcls=['Verified'=>'b-verified','Pending'=>'b-pverify','Rejected'=>'b-rejected'][$dv]??'b-gray';
  $dicon=['Verified'=>'✅','Pending'=>'⏳','Rejected'=>'❌'][$dv]??'';
?>
<div class="modal-overlay open">
<div class="modal">
  <div class="modal-header">
    <h3>👁 Student Details</h3>
    <button class="modal-close" onclick="window.location='students.php'">✕</button>
  </div>
  <div class="modal-body">
    <!-- Header Card — same indigo gradient as dashboard banner -->
    <div style="background:linear-gradient(135deg,#4f46e5,#6366f1);border-radius:14px;padding:18px 22px;margin-bottom:20px;display:flex;align-items:center;gap:16px;color:#fff">
      <div style="width:48px;height:48px;border-radius:13px;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:800;flex-shrink:0"><?=strtoupper(substr($viewStudent['full_name'],0,1))?></div>
      <div style="flex:1">
        <div style="font-size:17px;font-weight:700"><?=htmlspecialchars($viewStudent['full_name'])?></div>
        <div style="font-size:12px;opacity:.8;margin-top:2px">
          <?=$viewStudent['admission_no']?>
          <?php if($viewStudent['name_with_initials']): ?> · <?=htmlspecialchars($viewStudent['name_with_initials'])?><?php endif; ?>
        </div>
      </div>
      <span class="badge <?=$dcls?>"><?=$dicon?> <?=$dv?></span>
    </div>

    <div class="d-sec">👤 Personal Information</div>
    <div class="d-row"><span class="d-lbl">Full Name</span><span class="d-val"><?=htmlspecialchars($viewStudent['full_name'])?></span></div>
    <div class="d-row"><span class="d-lbl">Name with Initials</span><span class="d-val"><?=htmlspecialchars($viewStudent['name_with_initials']??'—')?></span></div>
    <div class="d-row"><span class="d-lbl">Date of Birth</span><span class="d-val"><?=$viewStudent['dob']?date('d M Y',strtotime($viewStudent['dob'])):'—'?></span></div>
    <div class="d-row"><span class="d-lbl">Birth Certificate No</span><span class="d-val"><?=htmlspecialchars($viewStudent['birth_certificate_no']??'—')?></span></div>
    <div class="d-row"><span class="d-lbl">Gender</span><span class="d-val"><?=$viewStudent['gender']??'—'?></span></div>
    <div class="d-row"><span class="d-lbl">Race</span><span class="d-val"><?=$viewStudent['race']??'—'?></span></div>
    <div class="d-row"><span class="d-lbl">Religion</span><span class="d-val"><?=$viewStudent['religion']??'—'?></span></div>
    <div class="d-row"><span class="d-lbl">Document Status</span><span class="d-val"><span class="badge <?=$dcls?>"><?=$dicon?> <?=$dv?></span></span></div>

    <div class="d-sec">👨‍👩‍👧 Guardian / Parent</div>
    <div class="d-row"><span class="d-lbl">Guardian Type</span><span class="d-val"><?=$viewStudent['guardian_type']??'—'?></span></div>
    <div class="d-row"><span class="d-lbl">Guardian Name</span><span class="d-val"><?=htmlspecialchars($viewStudent['guardian_name']??'—')?></span></div>

    <div class="d-sec">📞 Contact</div>
    <div class="d-row"><span class="d-lbl">Address</span><span class="d-val"><?=htmlspecialchars($viewStudent['address']??'—')?></span></div>
    <div class="d-row"><span class="d-lbl">Contact No</span><span class="d-val"><?=$viewStudent['contact_number']??'—'?></span></div>
    <div class="d-row"><span class="d-lbl">WhatsApp</span><span class="d-val"><?=$viewStudent['whatsapp_no']??'—'?></span></div>
    <div class="d-row"><span class="d-lbl">Email</span><span class="d-val"><?=$viewStudent['email']??'—'?></span></div>

    <?php if($viewStudent['grade']??null): ?>
    <div class="d-sec">🎓 Admission</div>
    <div class="d-row"><span class="d-lbl">Grade</span><span class="d-val"><?=$viewStudent['grade']?><?=$viewStudent['stream']?' — '.$viewStudent['stream']:''?></span></div>
    <div class="d-row"><span class="d-lbl">Academic Year</span><span class="d-val"><?=$viewStudent['academic_year']??'—'?></span></div>
    <div class="d-row"><span class="d-lbl">Admission Date</span><span class="d-val"><?=$viewStudent['admission_date']?date('d M Y',strtotime($viewStudent['admission_date'])):'—'?></span></div>
    <?php endif; ?>
  </div>
  <div class="modal-footer">
    <a href="students.php" class="btn btn-ghost">✕ Close</a>
    <a href="?edit=<?=$viewStudent['student_id']?>" class="btn btn-primary">✏ Edit Student</a>
  </div>
</div></div>
<?php endif; ?>

<script>
function openModal(){
  var overlay = document.getElementById('modalOverlay');
  overlay.classList.add('open');

  // Scroll overlay back to top (so form starts from the beginning)
  overlay.scrollTop = 0;

  // Lock background page scroll
  document.body.style.overflow = 'hidden';

  if(window.location.search.includes('edit=')){
    history.pushState({},'',window.location.pathname);
  }
}

function closeModal(){
  document.getElementById('modalOverlay').classList.remove('open');

  // Restore background page scroll
  document.body.style.overflow = '';

  // Only redirect if we came from edit URL
  if(window.location.search.includes('edit=')){
    window.location.href='students.php';
  }
}

function toggleStream(){
  var g=document.getElementById('gradeSelect')?.value;
  if(g !== undefined){
    document.getElementById('streamGroup').style.display=(g==='Grade 12'||g==='Grade 13')?'flex':'none';
  }
}

// Backdrop click — close only if clicking outside modal box
document.getElementById('modalOverlay').addEventListener('click',function(e){
  if(e.target===this){
    closeModal();
  }
});

// If modal was auto-opened by PHP (edit mode) — lock body scroll & reset overlay scroll
<?php if($editStudent): ?>
document.addEventListener('DOMContentLoaded', function(){
  document.body.style.overflow = 'hidden';
  var overlay = document.getElementById('modalOverlay');
  if(overlay) overlay.scrollTop = 0;
});
<?php endif; ?>
</script>
</body>
</html>