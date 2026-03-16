<?php
require_once '../includes/auth.php';
$msg=''; $msgType='';

if($role==='Principal' && isset($_GET['delete'])){
    $pdo->prepare("DELETE FROM payments WHERE payment_id=?")->execute([(int)$_GET['delete']]);
    $msg='Payment deleted.'; $msgType='success';
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    $editId=(int)($_POST['edit_id']??0);
    $data=[$_POST['admission_id'],$_POST['amount'],$_POST['payment_date'],$_POST['payment_status'],$_POST['notes']??''];
    if($editId>0){ $data[]=$editId; $pdo->prepare("UPDATE payments SET admission_id=?,amount=?,payment_date=?,payment_status=?,notes=? WHERE payment_id=?")->execute($data); $msg='Payment updated!'; }
    else{ $pdo->prepare("INSERT INTO payments(admission_id,amount,payment_date,payment_status,notes) VALUES(?,?,?,?,?)")->execute($data); $msg='Payment recorded!'; }
    $msgType='success';
}

$search=trim($_GET['search']??''); $filterStatus=$_GET['status']??''; $filterYear=$_GET['year']??'';
$where=[]; $params=[];
if($search){ $where[]="(s.full_name LIKE ? OR s.admission_no LIKE ?)"; $params[]="%$search%"; $params[]="%$search%"; }
if($filterStatus){ $where[]="p.payment_status=?"; $params[]=$filterStatus; }
if($filterYear){ $where[]="a.academic_year=?"; $params[]=$filterYear; }
$wSQL=count($where)?'WHERE '.implode(' AND ',$where):'';

$payments=$pdo->prepare("SELECT p.*,s.full_name,s.admission_no,a.grade,a.academic_year FROM payments p JOIN admissions a ON p.admission_id=a.admission_id JOIN students s ON a.student_id=s.student_id $wSQL ORDER BY p.payment_date DESC");
$payments->execute($params); $payments=$payments->fetchAll();

$totals=$pdo->query("SELECT SUM(amount) as total,SUM(CASE WHEN payment_status='Paid' THEN amount ELSE 0 END) as paid,SUM(CASE WHEN payment_status='Pending' THEN amount ELSE 0 END) as pending,SUM(CASE WHEN payment_status='Partial' THEN amount ELSE 0 END) as partial FROM payments")->fetch();

$editPay=null;
if(isset($_GET['edit'])){ $editPay=$pdo->prepare("SELECT * FROM payments WHERE payment_id=?"); $editPay->execute([(int)$_GET['edit']]); $editPay=$editPay->fetch(); }

$printReceipt=null;
if(isset($_GET['receipt'])){
    $printReceipt=$pdo->prepare("SELECT p.*,s.full_name,s.admission_no,s.contact_number,s.address,a.grade,a.academic_year FROM payments p JOIN admissions a ON p.admission_id=a.admission_id JOIN students s ON a.student_id=s.student_id WHERE p.payment_id=?");
    $printReceipt->execute([(int)$_GET['receipt']]); $printReceipt=$printReceipt->fetch();
}

$admissionList=$pdo->query("SELECT a.admission_id,s.full_name,s.admission_no,a.grade FROM admissions a JOIN students s ON a.student_id=s.student_id ORDER BY s.full_name")->fetchAll();
$years=[]; for($y=date('Y');$y>=2015;$y--) $years[]=$y.'/'.($y+1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Payments — School Admission System</title>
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
.alert{padding:12px 18px;border-radius:10px;margin-bottom:18px;font-size:13.5px;font-weight:500}
.alert.success{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
.alert.error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.stats-grid{display:grid;gap:14px;margin-bottom:22px}
.cols-4{grid-template-columns:repeat(4,1fr)}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:18px 20px;display:flex;align-items:center;gap:14px;transition:all .22s;text-decoration:none;cursor:default}
.stat-card:hover{border-color:var(--border-h);transform:translateY(-3px);box-shadow:0 6px 20px rgba(99,102,241,.1)}
.stat-card.active-f{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1)}
.sc-ico{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.i1{background:#eff0ff}.i2{background:#fef9ec}.i3{background:#f0fdf4}.i4{background:#fff1f2}
.sc-num{font-family:'Syne',sans-serif;font-size:20px;font-weight:800;color:var(--text);line-height:1;margin-bottom:2px}
.sc-lbl{font-size:11px;color:var(--muted);font-weight:500;text-transform:uppercase;letter-spacing:.8px}
.sec-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.sec-head h2{font-size:16px;font-weight:700;color:var(--text)}
.sec-head span{font-size:12px;color:var(--muted);margin-left:8px}
.search-bar{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;align-items:center}
.search-bar input,.search-bar select{padding:9px 14px;border-radius:9px;border:1px solid var(--border);background:#fff;color:var(--text);font-family:'Outfit',sans-serif;font-size:13px;outline:none;transition:.2s}
.search-bar input{flex:1;min-width:200px}
.search-bar input:focus,.search-bar select:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.08)}
.btn{display:inline-flex;align-items:center;gap:6px;padding:9px 18px;border-radius:9px;font-family:'Outfit',sans-serif;font-size:13px;font-weight:600;cursor:pointer;border:none;text-decoration:none;transition:all .18s;white-space:nowrap}
.btn-primary{background:#4f46e5;color:#fff}
.btn-primary:hover{background:#4338ca;box-shadow:0 4px 12px rgba(79,70,229,.3)}
.btn-ghost{background:#f1f5f9;color:var(--text2);border:1px solid var(--border)}
.btn-ghost:hover{background:#e2e8f0}
.btn-sm{padding:5px 11px;font-size:12px;border-radius:7px}
.btn-warn{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.btn-warn:hover{background:#fde68a}
.btn-danger{background:#fee2e2;color:#991b1b;border:1px solid #fecaca}
.btn-danger:hover{background:#fecaca}
.btn-info{background:#e0e7ff;color:#3730a3;border:1px solid #c7d2fe}
.btn-info:hover{background:#c7d2fe}
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.04)}
.tc-head{padding:14px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:#fafbff}
.tc-head h3{font-size:14px;font-weight:600;color:var(--text)}
.tc-count{font-size:11px;color:var(--muted);background:var(--bg);padding:2px 10px;border-radius:20px;border:1px solid var(--border)}
table{width:100%;border-collapse:collapse}
thead th{padding:10px 14px;text-align:left;font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:1.3px;font-weight:600;background:#f8f9ff;white-space:nowrap}
tbody td{padding:11px 14px;font-size:12.5px;border-top:1px solid #f0f2fa;color:var(--text2);vertical-align:middle}
tbody tr:hover td{background:#f5f7ff}
tfoot td{padding:10px 14px;font-size:13px;font-weight:700;color:var(--text);background:#f8f9ff;border-top:2px solid var(--border)}
.no-data{padding:40px;text-align:center;color:var(--muted);font-size:13px}
.badge{font-size:10.5px;padding:3px 9px;border-radius:20px;font-weight:500;display:inline-block;white-space:nowrap}
.b-blue{background:#e0e7ff;color:#3730a3;border:1px solid #c7d2fe}
.b-gold{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.b-gray{background:#f1f5f9;color:var(--text2);border:1px solid var(--border)}
.b-green{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
.b-paid{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
.b-pending{background:#fff1f2;color:#991b1b;border:1px solid #fecaca}
.b-partial{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.modal-overlay{position:fixed;inset:0;background:rgba(15,20,40,.45);backdrop-filter:blur(4px);z-index:1000;display:none;align-items:center;justify-content:center;padding:20px}
.modal-overlay.open{display:flex}
.modal{background:#fff;border-radius:18px;width:100%;max-width:600px;max-height:90vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.15);border:1px solid var(--border)}
.modal-header{padding:18px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:#fafbff}
.modal-header h3{font-size:15px;font-weight:700;color:var(--text)}
.modal-close{background:none;border:none;font-size:18px;cursor:pointer;color:var(--muted);width:30px;height:30px;border-radius:7px;display:flex;align-items:center;justify-content:center;transition:.18s;text-decoration:none}
.modal-close:hover{background:#f1f5f9;color:var(--text)}
.modal-body{padding:22px;overflow-y:auto;flex:1}
.modal-footer{padding:14px 22px;border-top:1px solid var(--border);display:flex;justify-content:flex-end;gap:10px;background:#fafbff}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.form-group{display:flex;flex-direction:column;gap:6px}
.form-group.full{grid-column:1/-1}
.form-group label{font-size:11.5px;font-weight:600;color:var(--text2);text-transform:uppercase;letter-spacing:.8px}
.form-group input,.form-group select,.form-group textarea{padding:9px 13px;border-radius:9px;border:1px solid var(--border);background:#fff;font-family:'Outfit',sans-serif;font-size:13px;color:var(--text);outline:none;transition:.2s}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.08)}
.form-group textarea{resize:vertical;min-height:70px}
/* Receipt */
.receipt-box{border:2px solid #4f46e5;border-radius:14px;padding:22px;position:relative;overflow:hidden}
.receipt-title{text-align:center;margin-bottom:18px;padding-bottom:14px;border-bottom:1px dashed var(--border)}
.receipt-grid{display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13px;margin-bottom:16px}
.receipt-lbl{font-size:11px;color:var(--muted);display:block;margin-bottom:3px}
.receipt-amount{background:#eff0ff;border:1px solid #c7d2fe;border-radius:12px;padding:16px;text-align:center}
@media print{.modal-overlay{position:relative;background:none;display:block}.modal{box-shadow:none;border:none;max-height:none}.modal-header,.modal-footer{display:none}}
</style>
</head>
<body>
<!-- DARK SIDEBAR -->
<?php require_once '../includes/sidebar.php'; ?>

<!-- LIGHT MAIN -->
<div class="main">
<div class="topbar">
  <h1>💰 Payments</h1>
  <div class="tb-right">
    <div class="tb-date">📅 <?=date('d M Y')?></div>
    <span class="role-chip rc-<?=strtolower($role)?>"><?=$role?></span>
  </div>
</div>
<div class="content">
<?php if($msg): ?><div class="alert <?=$msgType?>"><?=$msg?></div><?php endif; ?>

<!-- Stats -->
<div class="stats-grid cols-4">
  <div class="stat-card"><div class="sc-ico i1">💰</div><div><div class="sc-num">LKR <?=number_format($totals['total']??0,0)?></div><div class="sc-lbl">Total Fees</div></div></div>
  <a href="?status=Paid"    class="stat-card <?=$filterStatus==='Paid'   ?'active-f':''?>"><div class="sc-ico i3">✅</div><div><div class="sc-num">LKR <?=number_format($totals['paid']??0,0)?></div><div class="sc-lbl">Paid</div></div></a>
  <a href="?status=Pending" class="stat-card <?=$filterStatus==='Pending' ?'active-f':''?>"><div class="sc-ico i4">⏳</div><div><div class="sc-num">LKR <?=number_format($totals['pending']??0,0)?></div><div class="sc-lbl">Pending</div></div></a>
  <a href="?status=Partial" class="stat-card <?=$filterStatus==='Partial' ?'active-f':''?>"><div class="sc-ico i2">🔄</div><div><div class="sc-num">LKR <?=number_format($totals['partial']??0,0)?></div><div class="sc-lbl">Partial</div></div></a>
</div>

<div class="sec-head">
  <div><h2>Payment Records</h2><span><?=count($payments)?> records</span></div>
  <button class="btn btn-primary" onclick="document.getElementById('payModal').classList.add('open')">＋ Record Payment</button>
</div>

<form method="GET" class="search-bar">
  <input type="text" name="search" placeholder="🔍 Search student name or admission no..." value="<?=htmlspecialchars($search)?>">
  <select name="status">
    <option value="">All Status</option>
    <option value="Paid"    <?=$filterStatus==='Paid'   ?'selected':''?>>✅ Paid</option>
    <option value="Pending" <?=$filterStatus==='Pending' ?'selected':''?>>⏳ Pending</option>
    <option value="Partial" <?=$filterStatus==='Partial' ?'selected':''?>>🔄 Partial</option>
  </select>
  <select name="year"><option value="">All Years</option><?php foreach($years as $y) echo "<option value='$y'".($filterYear===$y?' selected':'').">$y</option>"; ?></select>
  <button type="submit" class="btn btn-primary">Search</button>
  <a href="payments.php" class="btn btn-ghost">Reset</a>
</form>

<div class="table-card">
  <div class="tc-head"><h3>Payment Ledger</h3><span class="tc-count"><?=count($payments)?> records</span></div>
  <?php if(count($payments)>0): ?>
  <table>
    <thead><tr><th>#</th><th>Adm. No</th><th>Student</th><th>Grade</th><th>Year</th><th>Amount (LKR)</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($payments as $i=>$p):
      $sbadge=['Paid'=>'b-paid','Pending'=>'b-pending','Partial'=>'b-partial'][$p['payment_status']]??'b-gray';
      $sicon =['Paid'=>'✅','Pending'=>'⏳','Partial'=>'🔄'][$p['payment_status']]??'';
    ?>
    <tr>
      <td style="color:var(--muted);font-size:12px"><?=$i+1?></td>
      <td><span class="badge b-blue"><?=$p['admission_no']?></span></td>
      <td style="font-weight:600;color:var(--text)"><?=htmlspecialchars($p['full_name'])?></td>
      <td><span class="badge b-gold"><?=$p['grade']?></span></td>
      <td style="font-size:12px;color:var(--muted)"><?=$p['academic_year']?></td>
      <td style="font-weight:700;color:var(--text)"><?=number_format($p['amount'],2)?></td>
      <td style="font-size:12px;color:var(--muted)"><?=date('d M Y',strtotime($p['payment_date']))?></td>
      <td><span class="badge <?=$sbadge?>"><?=$sicon?> <?=$p['payment_status']?></span></td>
      <td>
        <div style="display:flex;gap:5px;flex-wrap:wrap">
          <a href="?receipt=<?=$p['payment_id']?>" class="btn btn-sm btn-info">Print</a>
          <a href="?edit=<?=$p['payment_id']?>" class="btn btn-sm btn-warn">Edit</a>
          <?php if($role==='Principal'): ?>
          <a href="?delete=<?=$p['payment_id']?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this payment?')">Delete</a>
          <?php endif; ?>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr><td colspan="5" style="font-weight:600">Total</td><td>LKR <?=number_format($totals['total']??0,2)?></td><td colspan="3"></td></tr></tfoot>
  </table>
  <?php else: ?><div class="no-data">No payment records found.</div><?php endif; ?>
</div>

</div></div>

<!-- ADD PAYMENT MODAL -->
<div class="modal-overlay" id="payModal">
<div class="modal">
  <div class="modal-header"><h3>➕ Record Payment</h3><button class="modal-close" onclick="document.getElementById('payModal').classList.remove('open')">✕</button></div>
  <form method="POST">
  <div class="modal-body"><div class="form-grid">
    <div class="form-group full"><label>Student / Admission *</label>
      <select name="admission_id" required>
        <option value="">-- Select Student --</option>
        <?php foreach($admissionList as $a) echo "<option value='{$a['admission_id']}'>{$a['full_name']} ({$a['admission_no']}) — {$a['grade']}</option>"; ?>
      </select>
    </div>
    <div class="form-group"><label>Amount (LKR) *</label><input type="number" name="amount" step="0.01" min="0" required placeholder="0.00"></div>
    <div class="form-group"><label>Payment Date *</label><input type="date" name="payment_date" required value="<?=date('Y-m-d')?>"></div>
    <div class="form-group full"><label>Payment Status</label>
      <select name="payment_status">
        <option value="Paid">✅ Paid</option>
        <option value="Pending">⏳ Pending</option>
        <option value="Partial">🔄 Partial</option>
      </select>
    </div>
    <div class="form-group full"><label>Notes (Optional)</label><textarea name="notes" placeholder="Any additional notes..."></textarea></div>
  </div></div>
  <div class="modal-footer">
    <button type="button" class="btn btn-ghost" onclick="document.getElementById('payModal').classList.remove('open')">Cancel</button>
    <button type="submit" class="btn btn-primary">💾 Save Payment</button>
  </div>
  </form>
</div></div>

<!-- EDIT MODAL -->
<?php if($editPay): ?>
<div class="modal-overlay open">
<div class="modal">
  <div class="modal-header"><h3>✏ Edit Payment</h3><a href="payments.php" class="modal-close">✕</a></div>
  <form method="POST">
  <input type="hidden" name="edit_id" value="<?=$editPay['payment_id']?>">
  <div class="modal-body"><div class="form-grid">
    <div class="form-group full"><label>Student / Admission *</label>
      <select name="admission_id" required>
        <?php foreach($admissionList as $a) echo "<option value='{$a['admission_id']}'"
          .($editPay['admission_id']==$a['admission_id']?' selected':'')
          ."> {$a['full_name']} ({$a['admission_no']}) — {$a['grade']}</option>"; ?>
      </select>
    </div>
    <div class="form-group"><label>Amount (LKR)</label><input type="number" name="amount" step="0.01" value="<?=$editPay['amount']?>"></div>
    <div class="form-group"><label>Payment Date</label><input type="date" name="payment_date" value="<?=$editPay['payment_date']?>"></div>
    <div class="form-group full"><label>Status</label>
      <select name="payment_status">
        <?php foreach(['Paid','Pending','Partial'] as $s) echo "<option value='$s'".($editPay['payment_status']===$s?' selected':'').">$s</option>"; ?>
      </select>
    </div>
    <div class="form-group full"><label>Notes</label><textarea name="notes"><?=htmlspecialchars($editPay['notes']??'')?></textarea></div>
  </div></div>
  <div class="modal-footer"><a href="payments.php" class="btn btn-ghost">Cancel</a><button type="submit" class="btn btn-primary">💾 Update</button></div>
  </form>
</div></div>
<?php endif; ?>

<!-- RECEIPT MODAL -->
<?php if($printReceipt): ?>
<div class="modal-overlay open" id="receiptModal">
<div class="modal">
  <div class="modal-header"><h3>🧾 Payment Receipt</h3><button class="modal-close" onclick="window.location='payments.php'">✕</button></div>
  <div class="modal-body">
    <div class="receipt-box">
      <div class="receipt-title">
        <div style="font-size:18px;font-weight:800;color:#4f46e5">🏫 School Admission System</div>
        <div style="font-size:12px;color:var(--muted);margin-top:3px">Official Payment Receipt</div>
      </div>
      <div class="receipt-grid">
        <div><span class="receipt-lbl">Student Name</span><strong><?=htmlspecialchars($printReceipt['full_name'])?></strong></div>
        <div><span class="receipt-lbl">Admission No</span><strong><?=$printReceipt['admission_no']?></strong></div>
        <div><span class="receipt-lbl">Grade</span><strong><?=$printReceipt['grade']?></strong></div>
        <div><span class="receipt-lbl">Academic Year</span><strong><?=$printReceipt['academic_year']?></strong></div>
        <div><span class="receipt-lbl">Payment Date</span><strong><?=date('d M Y',strtotime($printReceipt['payment_date']))?></strong></div>
        <div><span class="receipt-lbl">Status</span>
          <span class="badge <?=['Paid'=>'b-paid','Pending'=>'b-pending','Partial'=>'b-partial'][$printReceipt['payment_status']]??'b-gray'?>"><?=$printReceipt['payment_status']?></span>
        </div>
      </div>
      <div class="receipt-amount">
        <div style="font-size:11px;color:var(--muted);margin-bottom:5px">AMOUNT PAID</div>
        <div style="font-size:30px;font-weight:800;color:#4f46e5">LKR <?=number_format($printReceipt['amount'],2)?></div>
      </div>
      <?php if($printReceipt['notes']): ?><div style="margin-top:12px;font-size:12px;color:var(--muted)"><strong>Notes:</strong> <?=htmlspecialchars($printReceipt['notes'])?></div><?php endif; ?>
      <div style="text-align:center;margin-top:16px;font-size:10.5px;color:var(--muted);border-top:1px dashed var(--border);padding-top:10px">
        Generated: <?=date('d M Y H:i')?> · Payment ID: #<?=$printReceipt['payment_id']?>
      </div>
    </div>
  </div>
  <div class="modal-footer">
    <a href="payments.php" class="btn btn-ghost">✕ Close</a>
    <button class="btn btn-primary" onclick="window.print()">🖨 Print Receipt</button>
  </div>
</div></div>
<?php endif; ?>
</body>
</html>
