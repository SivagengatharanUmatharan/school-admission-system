<?php
require_once 'includes/auth.php';

$totalStudents   = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$activeStudents  = $pdo->query("SELECT COUNT(*) FROM admissions WHERE date_of_leaving IS NULL")->fetchColumn();
$paidFees        = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='Paid'")->fetchColumn();
$pendingFees     = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='Pending'")->fetchColumn();
$pendingDocs     = $pdo->query("SELECT COUNT(*) FROM students WHERE doc_verified='Pending'")->fetchColumn();
$dropoutCount    = $pdo->query("SELECT COUNT(*) FROM admissions WHERE dropout_last_date IS NOT NULL")->fetchColumn();

$currentYear = date('Y').'/'.(date('Y')+1);
$st=$pdo->prepare("SELECT COUNT(*) FROM admissions WHERE academic_year=?"); $st->execute([$currentYear]);
$thisYearCount=$st->fetchColumn();

$recent=$pdo->query("
    SELECT s.admission_no,s.full_name,s.name_with_initials,s.gender,s.doc_verified,
           a.grade,a.stream,a.academic_year,a.admission_date
    FROM students s JOIN admissions a ON s.student_id=a.student_id
    ORDER BY a.admission_date DESC LIMIT 8")->fetchAll();

$gradeStats=$pdo->query("
    SELECT grade,COUNT(*) as cnt FROM admissions
    GROUP BY grade ORDER BY CAST(REPLACE(grade,'Grade ','') AS UNSIGNED)")->fetchAll();

$hour=(int)date('H');
$greet=$hour<12?'Good Morning':($hour<17?'Good Afternoon':'Good Evening');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dashboard — School Admission System</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
*{scrollbar-width:thin;scrollbar-color:#c7d2fe #f0f0f0}
:root{
  /* ── MAIN AREA — LIGHT ── */
  --bg:#f4f6fb;
  --card:#ffffff;
  --card-h:#f8f9ff;
  --border:#e4e8f2;
  --border-h:#a5b4fc;
  --blue:#4f46e5;
  --purple:#7c3aed;
  --cyan:#06b6d4;
  --green:#16a34a;
  --gold:#d97706;
  --red:#dc2626;
  --orange:#ea580c;
  --white:#ffffff;
  --text:#1e2535;
  --text2:#4a5568;
  --muted:#8896aa;

  /* ── SIDEBAR — DARK (unchanged) ── */
  --sb-bg:#080d1a;
  --sb-border:rgba(255,255,255,.08);
  --sb-text:rgba(255,255,255,.65);
  --sb-white:rgba(255,255,255,.9);
  --sb-muted:rgba(255,255,255,.35);
  --sb-blue:#4f8ef7;
  --sb-purple:#7c3aed;

  --sidebar:256px;
}
html{scroll-behavior:smooth}
body{font-family:'Outfit',sans-serif;background:var(--bg);color:var(--text);display:flex;min-height:100vh;overflow-x:hidden}

/* ── SIDEBAR — DARK (exactly same as original) ── */
.sidebar{width:var(--sidebar);min-height:100vh;
  background:rgba(8,13,26,.95);
  border-right:1px solid var(--sb-border);
  backdrop-filter:blur(20px);
  display:flex;flex-direction:column;position:fixed;top:0;left:0;z-index:200}
.sidebar::before{content:'';position:absolute;top:0;left:0;right:0;height:1px;
  background:linear-gradient(90deg,transparent,rgba(79,142,247,.4),transparent)}

.s-logo{padding:20px 16px 18px;border-bottom:1px solid var(--sb-border);display:flex;align-items:center;gap:12px;position:relative}
.logo-ball{width:40px;height:40px;border-radius:12px;
  background:linear-gradient(135deg,rgba(79,142,247,.3),rgba(124,58,237,.3));
  border:1px solid rgba(79,142,247,.3);
  box-shadow:0 0 20px rgba(79,142,247,.2);
  display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:800;color:#fff;
  flex-shrink:0;overflow:hidden}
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
.u-card{background:rgba(255,255,255,.04);border:1px solid var(--sb-border);border-radius:12px;
  padding:11px 13px;display:flex;align-items:center;gap:10px}
.u-ava{width:34px;height:34px;border-radius:10px;
  background:linear-gradient(135deg,var(--sb-blue),var(--sb-purple));
  display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:700;color:#fff;flex-shrink:0;
  box-shadow:0 0 12px rgba(79,142,247,.3)}
.u-name{font-size:12px;font-weight:600;color:var(--sb-white)}
.u-sub{font-size:10px;color:var(--sb-muted)}
.u-badge{margin-left:auto;font-size:9px;padding:3px 9px;border-radius:20px;font-weight:600;white-space:nowrap}
.ub-principal{background:rgba(245,158,11,.15);color:#fcd34d;border:1px solid rgba(245,158,11,.25)}
.ub-staff{background:rgba(79,142,247,.15);color:var(--sb-blue);border:1px solid rgba(79,142,247,.25)}

/* ── MAIN — LIGHT ── */
.main{margin-left:var(--sidebar);flex:1;display:flex;flex-direction:column;min-height:100vh;position:relative;z-index:1}

/* ── TOPBAR — LIGHT ── */
.topbar{height:62px;padding:0 26px;
  background:#ffffff;
  border-bottom:1px solid var(--border);
  display:flex;align-items:center;justify-content:space-between;
  position:sticky;top:0;z-index:100;
  box-shadow:0 1px 4px rgba(0,0,0,.06)}
.topbar h1{font-family:'Syne',sans-serif;font-size:18px;font-weight:700;color:var(--text)}
.tb-right{display:flex;align-items:center;gap:10px}
.tb-clock{background:var(--bg);border:1px solid var(--border);border-radius:20px;
  padding:5px 14px;font-size:11.5px;color:var(--muted);font-family:'Outfit',monospace}
.role-chip{padding:4px 13px;border-radius:20px;font-size:10px;font-weight:700;letter-spacing:.5px;text-transform:uppercase}
.rc-principal{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.rc-staff{background:#e0e7ff;color:#3730a3;border:1px solid #c7d2fe}

/* ── CONTENT ── */
.content{padding:24px 26px}

/* ── WELCOME BANNER — keep dark accent ── */
.banner{position:relative;border-radius:18px;padding:26px 30px;margin-bottom:24px;overflow:hidden;
  background:linear-gradient(135deg,#1e1b4b 0%,#312e81 55%,#1e3a5f 100%);
  border:1px solid rgba(99,102,241,.25);
  box-shadow:0 4px 20px rgba(99,102,241,.12)}
.banner::before{content:'';position:absolute;top:-60px;right:-60px;width:250px;height:250px;
  border-radius:50%;background:radial-gradient(circle,rgba(99,102,241,.12),transparent 70%);pointer-events:none}
.banner::after{content:'';position:absolute;bottom:-40px;right:120px;width:180px;height:180px;
  border-radius:50%;background:radial-gradient(circle,rgba(139,92,246,.1),transparent 70%);pointer-events:none}
.banner-line{position:absolute;top:0;left:0;right:0;height:2px;
  background:linear-gradient(90deg,transparent,#6366f1,#8b5cf6,transparent)}
.banner-title{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;color:#fff;margin-bottom:5px;position:relative;z-index:1}
.banner-sub{font-size:13px;color:rgba(255,255,255,.55);position:relative;z-index:1}
.banner-right{display:flex;flex-direction:column;gap:8px;align-items:flex-end;position:relative;z-index:1}
.banner-pill{background:rgba(255,255,255,.1);border:1px solid rgba(255,255,255,.15);
  color:rgba(255,255,255,.8);padding:7px 16px;border-radius:10px;font-size:12px;white-space:nowrap}

/* ── STAT CARDS — LIGHT ── */
.stats-grid{display:grid;gap:14px;margin-bottom:22px}
.cols-4{grid-template-columns:repeat(4,1fr)}
.cols-3{grid-template-columns:repeat(3,1fr)}
.cols-2{grid-template-columns:repeat(2,1fr)}

.stat-card{background:var(--card);border:1px solid var(--border);border-radius:16px;
  padding:19px 20px;display:flex;align-items:center;gap:14px;
  transition:all .25s;text-decoration:none;cursor:default;position:relative;overflow:hidden}
.stat-card:hover{background:var(--card-h);border-color:var(--border-h);transform:translateY(-4px);
  box-shadow:0 8px 24px rgba(99,102,241,.1)}

.sc-ico{width:46px;height:46px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.i1{background:#eff0ff} .i2{background:#fef9ec} .i3{background:#f0fdf4}
.i4{background:#fff1f2} .i5{background:#f5f3ff} .i6{background:#ecfeff}

.sc-num{font-family:'Syne',sans-serif;font-size:26px;font-weight:800;color:var(--text);line-height:1;margin-bottom:3px}
.sc-lbl{font-size:11.5px;color:var(--muted);font-weight:500}
.sc-sub{font-size:10.5px;color:var(--muted);margin-top:2px}

/* ── TABLE CARD — LIGHT ── */
.table-card{background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;
  transition:box-shadow .25s}
.table-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.07)}
.tc-head{padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:#fafbff}
.tc-head h3{font-size:14px;font-weight:600;color:var(--text)}
.tc-count{font-size:10.5px;color:var(--muted);background:var(--bg);padding:2px 10px;border-radius:20px;border:1px solid var(--border)}

table{width:100%;border-collapse:collapse}
thead th{padding:10px 16px;text-align:left;font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:1.5px;font-weight:600;background:#f8f9ff;white-space:nowrap}
tbody td{padding:12px 16px;font-size:12.5px;border-top:1px solid #f0f2fa;color:var(--text2);vertical-align:middle}
tbody tr:hover td{background:#f5f7ff}
.no-data{padding:40px;text-align:center;color:var(--muted);font-size:13px}

/* ── BADGES — LIGHT ── */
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

/* ── QUICK ACTIONS — LIGHT ── */
.qa-btn{display:flex;align-items:center;gap:10px;padding:12px 14px;border-radius:12px;
  background:#fafbff;border:1px solid var(--border);text-decoration:none;transition:all .2s}
.qa-btn:hover{background:#eff0ff;border-color:#c7d2fe;transform:translateY(-2px);box-shadow:0 4px 12px rgba(99,102,241,.1)}
.qa-ico{width:32px;height:32px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:15px;flex-shrink:0}
.qa-lbl{font-size:11.5px;font-weight:600;color:var(--text);display:block}
.qa-sub{font-size:10px;color:var(--muted)}

/* ── AVATAR — LIGHT ── */
.ava{width:32px;height:32px;border-radius:9px;background:linear-gradient(135deg,#6366f1,#8b5cf6);
  display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;color:#fff;flex-shrink:0}
</style>
</head>
<body>

<!-- SIDEBAR — EXACTLY SAME as original -->
<aside class="sidebar">
  <div class="s-logo">
    <div class="logo-ball">
      <?php if(file_exists('assets/images/logo.avif')): ?><img src="assets/images/logo.avif"><?php else: ?>S<?php endif; ?>
    </div>
    <div class="logo-txt">
      <strong>School Admission</strong>
      <span>Management System</span>
    </div>
  </div>
  <nav class="s-nav">
    <div class="s-sec">Overview</div>
    <a href="dashboard.php" class="s-link active"><div class="s-ico">🏠</div> Dashboard</a>
    <div class="s-sec">Manage</div>
    <a href="modules/students.php"   class="s-link"><div class="s-ico">👨‍🎓</div> Students</a>
    <a href="modules/admissions.php" class="s-link"><div class="s-ico">📋</div> Admissions</a>
    <a href="modules/payments.php"   class="s-link"><div class="s-ico">💰</div> Payments</a>
    <a href="modules/reports.php"    class="s-link"><div class="s-ico">📊</div> Reports</a>
    <?php if($role==='Principal'): ?>
    <div class="s-sec">Admin</div>
    <a href="modules/users.php" class="s-link"><div class="s-ico">👥</div> Manage Users</a>
    <?php endif; ?>
    <div class="s-sec">Account</div>
    <a href="logout.php" class="s-link logout"><div class="s-ico">🚪</div> Sign Out</a>
  </nav>
  <div class="s-foot">
    <div class="u-card">
      <div class="u-ava"><?=strtoupper(substr($username,0,1))?></div>
      <div><div class="u-name"><?=htmlspecialchars($username)?></div><div class="u-sub">Logged in</div></div>
      <span class="u-badge ub-<?=strtolower($role)?>"><?=$role?></span>
    </div>
  </div>
</aside>

<!-- MAIN — same HTML structure, light colors -->
<div class="main">

  <!-- Topbar -->
  <div class="topbar">
    <div>
      <h1><?=$greet?>, <?=htmlspecialchars($username)?> 👋</h1>
    </div>
    <div class="tb-right">
      <div class="tb-clock" id="clock">--:--:--</div>
      <span class="role-chip rc-<?=strtolower($role)?>"><?=$role?></span>
    </div>
  </div>

  <div class="content">

    <!-- WELCOME BANNER -->
    <div class="banner">
      <div class="banner-line"></div>
      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px">
        <div>
          <div class="banner-title">🏫 School Admission Management System</div>
          <div class="banner-sub">Manage students, admissions, documents and payments — all in one place.</div>
        </div>
        <div class="banner-right">
          <div class="banner-pill">🎓 Academic Year: <strong style="color:#fff"><?=$currentYear?></strong></div>
          <div class="banner-pill">📅 <?=date('d M Y')?></div>
        </div>
      </div>
    </div>

    <!-- STAT CARDS ROW 1 -->
    <div class="stats-grid cols-4" style="margin-bottom:14px">
      <div class="stat-card">
        <div class="sc-ico i1">👨‍🎓</div>
        <div>
          <div class="sc-lbl">Total Students</div>
          <div class="sc-num" data-n="<?=$totalStudents?>">0</div>
          <div class="sc-sub">All registered</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="sc-ico i3">✅</div>
        <div>
          <div class="sc-lbl">Active Students</div>
          <div class="sc-num" data-n="<?=$activeStudents?>">0</div>
          <div class="sc-sub">Currently enrolled</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="sc-ico i2">📋</div>
        <div>
          <div class="sc-lbl">This Year</div>
          <div class="sc-num" data-n="<?=$thisYearCount?>">0</div>
          <div class="sc-sub"><?=$currentYear?></div>
        </div>
      </div>
      <div class="stat-card">
        <div class="sc-ico i4">📄</div>
        <div>
          <div class="sc-lbl">Docs Pending</div>
          <div class="sc-num" data-n="<?=$pendingDocs?>">0</div>
          <div class="sc-sub">Need verification</div>
        </div>
      </div>
    </div>

    <!-- STAT CARDS ROW 2 -->
    <div class="stats-grid cols-3" style="margin-bottom:24px">
      <div class="stat-card">
        <div class="sc-ico i3">💚</div>
        <div>
          <div class="sc-lbl">Fees Paid</div>
          <div class="sc-num" style="font-size:18px;color:#16a34a">LKR <span data-lkr="<?=$paidFees?>"><?=number_format($paidFees,0)?></span></div>
          <div class="sc-sub">Total collected</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="sc-ico i4">⏳</div>
        <div>
          <div class="sc-lbl">Fees Pending</div>
          <div class="sc-num" style="font-size:18px;color:#dc2626">LKR <span><?=number_format($pendingFees,0)?></span></div>
          <div class="sc-sub">Outstanding</div>
        </div>
      </div>
      <div class="stat-card">
        <div class="sc-ico i5">📉</div>
        <div>
          <div class="sc-lbl">Dropouts</div>
          <div class="sc-num" data-n="<?=$dropoutCount?>">0</div>
          <div class="sc-sub">Total recorded</div>
        </div>
      </div>
    </div>

    <!-- BOTTOM GRID -->
    <div style="display:grid;grid-template-columns:1.65fr 1fr;gap:18px">

      <!-- Recent Admissions Table -->
      <div class="table-card">
        <div class="tc-head">
          <h3>📋 Recent Admissions</h3>
          <div style="display:flex;align-items:center;gap:9px">
            <span class="tc-count"><?=count($recent)?> latest</span>
            <a href="modules/students.php" style="font-size:11.5px;color:#4f46e5;text-decoration:none;font-weight:600">View all →</a>
          </div>
        </div>
        <?php if(count($recent)>0): ?>
        <table>
          <thead><tr><th>Student</th><th>Grade</th><th>Year</th><th>Doc</th></tr></thead>
          <tbody>
          <?php foreach($recent as $r):
            $dv=$r['doc_verified']??'Pending';
            $dcls=['Verified'=>'b-verified','Pending'=>'b-pverify','Rejected'=>'b-rejected'][$dv]??'b-gray';
            $dicon=['Verified'=>'✅','Pending'=>'⏳','Rejected'=>'❌'][$dv]??'';
          ?>
          <tr>
            <td style="display:flex;align-items:center;gap:10px">
              <div class="ava"><?=strtoupper(substr($r['full_name'],0,1))?></div>
              <div>
                <div style="font-weight:600;color:var(--text);font-size:12.5px"><?=htmlspecialchars($r['full_name'])?></div>
                <div style="font-size:10.5px;color:var(--muted)"><?=$r['admission_no']?></div>
              </div>
            </td>
            <td><span class="badge b-gold"><?=$r['grade']?></span></td>
            <td style="color:var(--muted);font-size:11px"><?=$r['academic_year']?></td>
            <td><span class="badge <?=$dcls?>"><?=$dicon?> <?=$dv?></span></td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>
        <div class="no-data">No admissions yet.<br>
          <a href="modules/students.php" style="color:#4f46e5;font-size:12px;font-weight:600">Add first student →</a>
        </div>
        <?php endif; ?>
      </div>

      <!-- Right Column -->
      <div style="display:flex;flex-direction:column;gap:16px">

        <!-- Grade Distribution -->
        <div class="table-card">
          <div class="tc-head"><h3>📊 Grade Distribution</h3></div>
          <div style="padding:14px 18px 16px">
          <?php if(count($gradeStats)>0):
            $maxG=max(array_column($gradeStats,'cnt'));
            foreach($gradeStats as $g):
              $pct=$maxG>0?($g['cnt']/$maxG)*100:0;
          ?>
          <div style="display:flex;align-items:center;gap:9px;margin-bottom:9px">
            <div style="width:48px;font-size:10.5px;color:var(--muted);text-align:right;flex-shrink:0"><?=$g['grade']?></div>
            <div style="flex:1;height:7px;background:#eef0fa;border-radius:5px;overflow:hidden;border:1px solid #e4e8f2">
              <div class="bar-anim" data-w="<?=$pct?>%" style="width:0;height:100%;background:linear-gradient(90deg,#6366f1,#8b5cf6);border-radius:5px;transition:width 1.1s cubic-bezier(.22,1,.36,1)"></div>
            </div>
            <div style="width:20px;font-size:11px;color:var(--text);font-weight:600"><?=$g['cnt']?></div>
          </div>
          <?php endforeach; else: ?>
          <div class="no-data" style="padding:18px">No data yet</div>
          <?php endif; ?>
          </div>
        </div>

        <!-- Fee Progress -->
        <div class="table-card">
          <div class="tc-head"><h3>💰 Fee Summary</h3></div>
          <div style="padding:14px 18px">
          <?php $tot=max((float)($paidFees+$pendingFees),1); $pp=round($paidFees/$tot*100); $rp=round($pendingFees/$tot*100); ?>
          <div style="margin-bottom:14px">
            <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px">
              <span style="color:var(--text2)">✅ Paid</span>
              <span style="color:#16a34a;font-weight:600">LKR <?=number_format($paidFees,0)?></span>
            </div>
            <div style="height:7px;background:#dcfce7;border-radius:5px;overflow:hidden;border:1px solid #bbf7d0">
              <div class="bar-anim" data-w="<?=$pp?>%" style="width:0;height:100%;background:linear-gradient(90deg,#22c55e,#4ade80);border-radius:5px;transition:width 1.3s"></div>
            </div>
          </div>
          <div>
            <div style="display:flex;justify-content:space-between;font-size:12px;margin-bottom:6px">
              <span style="color:var(--text2)">⏳ Pending</span>
              <span style="color:#dc2626;font-weight:600">LKR <?=number_format($pendingFees,0)?></span>
            </div>
            <div style="height:7px;background:#fee2e2;border-radius:5px;overflow:hidden;border:1px solid #fecaca">
              <div class="bar-anim" data-w="<?=$rp?>%" style="width:0;height:100%;background:linear-gradient(90deg,#ef4444,#f87171);border-radius:5px;transition:width 1.3s"></div>
            </div>
          </div>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="table-card">
          <div class="tc-head"><h3>⚡ Quick Actions</h3></div>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:9px;padding:12px">
            <?php
            $qas=[
              ['modules/students.php',  '➕', 'i1', 'Add Student',   'Registration'],
              ['modules/payments.php',  '💳', 'i3', 'Payment',       'Record fee'],
              ['modules/admissions.php','📋', 'i2', 'Admissions',    'View & manage'],
              ['modules/reports.php',   '📊', 'i5', 'Reports',       'Generate'],
            ];
            foreach($qas as $q): ?>
            <a href="<?=$q[0]?>" class="qa-btn">
              <div class="qa-ico <?=$q[2]?>"><?=$q[1]?></div>
              <div>
                <span class="qa-lbl"><?=$q[3]?></span>
                <span class="qa-sub"><?=$q[4]?></span>
              </div>
            </a>
            <?php endforeach; ?>
          </div>
        </div>

      </div><!-- /right col -->
    </div><!-- /grid -->

  </div><!-- /content -->
</div><!-- /main -->

<script>
// Clock — same as original
function tick(){var n=new Date();document.getElementById('clock').textContent=String(n.getHours()).padStart(2,'0')+':'+String(n.getMinutes()).padStart(2,'0')+':'+String(n.getSeconds()).padStart(2,'0')}
tick();setInterval(tick,1000);

// Animated counters — same as original
document.querySelectorAll('[data-n]').forEach(function(el,i){
  setTimeout(function(){
    var t=parseInt(el.dataset.n),st=null;
    function step(ts){if(!st)st=ts;var p=Math.min((ts-st)/1100,1),e=1-Math.pow(1-p,3);el.textContent=Math.round(e*t);if(p<1)requestAnimationFrame(step);}
    requestAnimationFrame(step);
  },i*90+300);
});

// Bar animations — same as original
setTimeout(function(){
  document.querySelectorAll('.bar-anim').forEach(function(el,i){
    setTimeout(function(){el.style.width=el.dataset.w;},i*60+400);
  });
},500);

// Stat card stagger entrance — same as original
document.querySelectorAll('.stat-card').forEach(function(el,i){
  el.style.opacity='0';el.style.transform='translateY(16px)';
  setTimeout(function(){
    el.style.transition='all .5s cubic-bezier(.22,1,.36,1)';
    el.style.opacity='1';el.style.transform='translateY(0)';
  },100+i*70);
});
</script>
</body>
</html>