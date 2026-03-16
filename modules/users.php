<?php
require_once '../includes/auth.php';
if($role!=='Principal'){ header("Location: ../dashboard.php"); exit(); }
$msg=''; $msgType='';

if(isset($_GET['delete'])){
    $delId=(int)$_GET['delete'];
    if($delId===$_SESSION['user_id']){ $msg='You cannot delete your own account!'; $msgType='error'; }
    else{ $pdo->prepare("DELETE FROM users WHERE user_id=?")->execute([$delId]); $msg='User deleted.'; $msgType='success'; }
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    $editId=(int)($_POST['edit_id']??0);
    $uname=trim($_POST['username']); $fname=trim($_POST['full_name']); $rNew=$_POST['role']; $pw=trim($_POST['password']??'');
    $check=$pdo->prepare("SELECT user_id FROM users WHERE username=? AND user_id!=?"); $check->execute([$uname,$editId]);
    if($check->fetch()){ $msg='Username already exists!'; $msgType='error'; }
    else{
        if($editId>0){
            if(!empty($pw)){ $hash=password_hash($pw,PASSWORD_BCRYPT); $pdo->prepare("UPDATE users SET username=?,full_name=?,role=?,password=? WHERE user_id=?")->execute([$uname,$fname,$rNew,$hash,$editId]); }
            else{ $pdo->prepare("UPDATE users SET username=?,full_name=?,role=? WHERE user_id=?")->execute([$uname,$fname,$rNew,$editId]); }
            $msg='User updated!';
        } else {
            if(empty($pw)){ $msg='Password required for new users!'; $msgType='error'; }
            elseif(strlen($pw)<8){ $msg='Password must be at least 8 characters!'; $msgType='error'; }
            else{ $hash=password_hash($pw,PASSWORD_BCRYPT); $pdo->prepare("INSERT INTO users(username,full_name,password,role) VALUES(?,?,?,?)")->execute([$uname,$fname,$hash,$rNew]); $msg="User <strong>$uname</strong> created!"; }
        }
        if(!$msgType) $msgType='success';
    }
}

$users=$pdo->query("SELECT * FROM users ORDER BY role,username")->fetchAll();
$editUser=null;
if(isset($_GET['edit'])){ $editUser=$pdo->prepare("SELECT * FROM users WHERE user_id=?"); $editUser->execute([(int)$_GET['edit']]); $editUser=$editUser->fetch(); }

$cPrincipal=count(array_filter($users,fn($u)=>$u['role']==='Principal'));
$cStaff    =count(array_filter($users,fn($u)=>$u['role']==='Staff'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Users — School Admission System</title>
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
.content{padding:24px 26px}
.alert{padding:12px 18px;border-radius:10px;margin-bottom:18px;font-size:13.5px;font-weight:500}
.alert.success{background:#f0fdf4;color:#166534;border:1px solid #bbf7d0}
.alert.error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca}
.stats-grid{display:grid;gap:14px;margin-bottom:22px;grid-template-columns:repeat(3,1fr)}
.stat-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;padding:18px 20px;display:flex;align-items:center;gap:14px;transition:all .22s}
.stat-card:hover{border-color:var(--border-h);transform:translateY(-3px);box-shadow:0 6px 20px rgba(99,102,241,.1)}
.sc-ico{width:44px;height:44px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0}
.i1{background:#eff0ff}.i2{background:#fef9ec}.i6{background:#f5f3ff}
.sc-num{font-family:'Syne',sans-serif;font-size:24px;font-weight:800;color:var(--text);line-height:1;margin-bottom:2px}
.sc-lbl{font-size:11px;color:var(--muted);font-weight:500;text-transform:uppercase;letter-spacing:.8px}
.sec-head{display:flex;align-items:center;justify-content:space-between;margin-bottom:16px}
.sec-head h2{font-size:16px;font-weight:700;color:var(--text)}
.sec-head span{font-size:12px;color:var(--muted);margin-left:8px}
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
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;box-shadow:0 1px 4px rgba(0,0,0,.04)}
.tc-head{padding:14px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:#fafbff}
.tc-head h3{font-size:14px;font-weight:600;color:var(--text)}
.tc-count{font-size:11px;color:var(--muted);background:var(--bg);padding:2px 10px;border-radius:20px;border:1px solid var(--border)}
table{width:100%;border-collapse:collapse}
thead th{padding:10px 14px;text-align:left;font-size:10px;color:var(--muted);text-transform:uppercase;letter-spacing:1.3px;font-weight:600;background:#f8f9ff;white-space:nowrap}
tbody td{padding:13px 14px;font-size:12.5px;border-top:1px solid #f0f2fa;color:var(--text2);vertical-align:middle}
tbody tr:hover td{background:#f5f7ff}
.badge{font-size:10.5px;padding:3px 9px;border-radius:20px;font-weight:500;display:inline-block;white-space:nowrap}
.b-blue{background:#e0e7ff;color:#3730a3;border:1px solid #c7d2fe}
.b-gold{background:#fef3c7;color:#92400e;border:1px solid #fde68a}
.b-green{background:#dcfce7;color:#166534;border:1px solid #bbf7d0}
.modal-overlay{position:fixed;inset:0;background:rgba(15,20,40,.45);backdrop-filter:blur(4px);z-index:1000;display:none;align-items:center;justify-content:center;padding:20px}
.modal-overlay.open{display:flex}
.modal{background:#fff;border-radius:18px;width:100%;max-width:520px;max-height:90vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.15);border:1px solid var(--border)}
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
.form-group input,.form-group select{padding:9px 13px;border-radius:9px;border:1px solid var(--border);background:#fff;font-family:'Outfit',sans-serif;font-size:13px;color:var(--text);outline:none;transition:.2s}
.form-group input:focus,.form-group select:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.08)}
.form-group .hint{font-size:10.5px;color:var(--muted);font-weight:400;text-transform:none;margin-top:1px}
/* Security notice banner */
.security-banner{background:#eff0ff;border:1px solid #c7d2fe;border-radius:12px;padding:14px 18px;margin-bottom:20px;display:flex;align-items:flex-start;gap:12px}
.security-banner .sb-ico{font-size:18px;flex-shrink:0;margin-top:1px}
.security-banner h4{font-size:13px;font-weight:700;color:#3730a3;margin-bottom:3px}
.security-banner p{font-size:11.5px;color:#4338ca;line-height:1.5}
</style>
</head>
<body>
<!-- DARK SIDEBAR -->
<?php require_once '../includes/sidebar.php'; ?>

<!-- LIGHT MAIN -->
<div class="main">
<div class="topbar">
  <h1>👥 Manage Users</h1>
  <div class="tb-right">
    <div class="tb-date">📅 <?=date('d M Y')?></div>
    <span class="role-chip rc-principal">Principal</span>
  </div>
</div>
<div class="content">
<?php if($msg): ?><div class="alert <?=$msgType?>"><?=$msg?></div><?php endif; ?>

<!-- Security Banner -->
<div class="security-banner">
  <div class="sb-ico">🔐</div>
  <div>
    <h4>Principal-Only Area</h4>
    <p>User management is restricted to Principals only. All passwords are encrypted with bcrypt hashing. Staff members cannot access this module.</p>
  </div>
</div>

<!-- Stats -->
<div class="stats-grid">
  <div class="stat-card"><div class="sc-ico i1">👥</div><div><div class="sc-num"><?=count($users)?></div><div class="sc-lbl">Total Users</div></div></div>
  <div class="stat-card"><div class="sc-ico i2">👑</div><div><div class="sc-num"><?=$cPrincipal?></div><div class="sc-lbl">Principals</div></div></div>
  <div class="stat-card"><div class="sc-ico i6">🧑‍💼</div><div><div class="sc-num"><?=$cStaff?></div><div class="sc-lbl">Staff Members</div></div></div>
</div>

<div class="sec-head">
  <div><h2>System Users</h2><span><?=count($users)?> users</span></div>
  <button class="btn btn-primary" onclick="document.getElementById('userModal').classList.add('open')">＋ Add User</button>
</div>

<div class="table-card">
  <div class="tc-head"><h3>All Users</h3><span class="tc-count"><?=count($users)?> total</span></div>
  <table>
    <thead><tr><th>#</th><th>Username</th><th>Full Name</th><th>Role</th><th>Created</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($users as $i=>$u): ?>
    <tr>
      <td style="color:var(--muted);font-size:12px"><?=$i+1?></td>
      <td>
        <div style="display:flex;align-items:center;gap:9px">
          <div style="width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,#4f46e5,#6366f1);display:flex;align-items:center;justify-content:center;font-size:13px;font-weight:700;color:#fff;flex-shrink:0"><?=strtoupper(substr($u['username'],0,1))?></div>
          <div>
            <div style="font-weight:600;color:var(--text)"><?=htmlspecialchars($u['username'])?></div>
            <?php if($u['user_id']==$_SESSION['user_id']): ?><span class="badge b-green" style="font-size:9px">You</span><?php endif; ?>
          </div>
        </div>
      </td>
      <td style="color:var(--text2)"><?=htmlspecialchars($u['full_name']??'—')?></td>
      <td><span class="badge <?=$u['role']==='Principal'?'b-gold':'b-blue'?>"><?=$u['role']==='Principal'?'👑 ':''?><?=$u['role']?></span></td>
      <td style="font-size:12px;color:var(--muted)"><?=date('d M Y',strtotime($u['created_at']))?></td>
      <td>
        <div style="display:flex;gap:5px">
          <a href="?edit=<?=$u['user_id']?>" class="btn btn-sm btn-warn">Edit</a>
          <?php if($u['user_id']!=$_SESSION['user_id']): ?>
          <a href="?delete=<?=$u['user_id']?>" class="btn btn-sm btn-danger"
             onclick="return confirm('Delete user <?=htmlspecialchars($u['username'])?>?')">Delete</a>
          <?php endif; ?>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

</div></div>

<!-- ADD USER MODAL -->
<div class="modal-overlay" id="userModal">
<div class="modal">
  <div class="modal-header"><h3>➕ Add New User</h3><button class="modal-close" onclick="document.getElementById('userModal').classList.remove('open')">✕</button></div>
  <form method="POST">
  <div class="modal-body"><div class="form-grid">
    <div class="form-group"><label>Username *</label><input type="text" name="username" required placeholder="e.g. staff2"></div>
    <div class="form-group"><label>Full Name *</label><input type="text" name="full_name" required placeholder="e.g. John Doe"></div>
    <div class="form-group"><label>Role *</label>
      <select name="role"><option value="Staff">🧑‍💼 Staff</option><option value="Principal">👑 Principal</option></select>
    </div>
    <div class="form-group">
      <label>Password *</label>
      <input type="password" name="password" required placeholder="Minimum 6 characters">
    </div>
  </div></div>
  <div class="modal-footer">
    <button type="button" class="btn btn-ghost" onclick="document.getElementById('userModal').classList.remove('open')">Cancel</button>
    <button type="submit" class="btn btn-primary">➕ Create User</button>
  </div>
  </form>
</div></div>

<!-- EDIT USER MODAL -->
<?php if($editUser): ?>
<div class="modal-overlay open">
<div class="modal">
  <div class="modal-header"><h3>✏ Edit User</h3><a href="users.php" class="modal-close">✕</a></div>
  <form method="POST">
  <input type="hidden" name="edit_id" value="<?=$editUser['user_id']?>">
  <div class="modal-body"><div class="form-grid">
    <div class="form-group"><label>Username *</label><input type="text" name="username" required value="<?=htmlspecialchars($editUser['username'])?>"></div>
    <div class="form-group"><label>Full Name</label><input type="text" name="full_name" value="<?=htmlspecialchars($editUser['full_name']??'')?>"></div>
    <div class="form-group"><label>Role</label>
      <select name="role">
        <option value="Staff"      <?=$editUser['role']==='Staff'     ?'selected':''?>>🧑‍💼 Staff</option>
        <option value="Principal"  <?=$editUser['role']==='Principal'  ?'selected':''?>>👑 Principal</option>
      </select>
    </div>
    <div class="form-group">
      <label>New Password <span class="hint">(leave blank = no change)</span></label>
      <input type="password" name="password" placeholder="Leave blank to keep current">
    </div>
  </div></div>
  <div class="modal-footer"><a href="users.php" class="btn btn-ghost">Cancel</a><button type="submit" class="btn btn-primary">💾 Update User</button></div>
  </form>
</div></div>
<?php endif; ?>
</body>
</html>
