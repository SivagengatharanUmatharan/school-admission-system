<?php
// ── Security Headers ──
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('X-XSS-Protection: 1; mode=block');
header('Referrer-Policy: strict-origin-when-cross-origin');

// ── Secure session cookie settings ──
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => false,   // Change to TRUE on HTTPS
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();
if(isset($_SESSION['user_id'])){ header("Location: dashboard.php"); exit(); }
$error='';
// Show messages for session timeout or logout
$info='';
if(isset($_GET['timeout'])) $info='Your session expired due to inactivity. Please log in again.';
if(isset($_GET['logout']))  $info='You have been signed out successfully.';

if($_SERVER['REQUEST_METHOD']==='POST'){
    require_once 'config/db.php';
    $u=trim($_POST['username']??''); $p=trim($_POST['password']??'');
    if(!$u||!$p){ $error='Please enter both username and password.'; }
    else{
        $st=$pdo->prepare("SELECT * FROM users WHERE username=?"); $st->execute([$u]);
        $user=$st->fetch();
        if($user && password_verify($p,$user['password'])){
            // Regenerate session ID to prevent session fixation attack
            session_regenerate_id(true);
            $_SESSION['user_id']=$user['user_id'];
            $_SESSION['username']=$user['username'];
            $_SESSION['role']=$user['role'];
            $_SESSION['_last_activity']=time();
            header("Location: dashboard.php"); exit();
        } else { $error='Invalid username or password.'; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>School Admission Management — Login</title>
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#080d1a;
  --navy:#0d1428;
  --navy2:#111827;
  --panel-l:rgba(255,255,255,.04);
  --panel-r:rgba(10,14,30,.85);
  --border:rgba(255,255,255,.08);
  --blue:#4f8ef7;
  --purple:#7c3aed;
  --cyan:#06b6d4;
  --white:#ffffff;
  --text:#e2e8f0;
  --muted:#94a3b8;
  --input-bg:rgba(255,255,255,.05);
  --input-border:rgba(255,255,255,.1);
}
html,body{height:100%;overflow:hidden}
body{font-family:'Outfit',sans-serif;background:var(--bg);display:flex;align-items:center;justify-content:center;position:relative}

/* ── BACKGROUND ── */
.bg-base{position:fixed;inset:0;z-index:0;
  background:
    radial-gradient(ellipse 80% 60% at 15% 40%, rgba(79,142,247,.12) 0%, transparent 55%),
    radial-gradient(ellipse 60% 50% at 85% 20%, rgba(124,58,237,.10) 0%, transparent 50%),
    radial-gradient(ellipse 50% 40% at 60% 85%, rgba(6,182,212,.08) 0%, transparent 50%),
    linear-gradient(135deg,#080d1a 0%,#0d1428 40%,#080d1a 100%)}

/* dot grid */
.bg-grid{position:fixed;inset:0;z-index:0;
  background-image:radial-gradient(circle,rgba(255,255,255,.06) 1px,transparent 1px);
  background-size:32px 32px;animation:gridPulse 8s ease-in-out infinite}
@keyframes gridPulse{0%,100%{opacity:.4}50%{opacity:.7}}

/* Orbs */
.orb{position:fixed;border-radius:50%;filter:blur(90px);pointer-events:none;z-index:0;animation:floatOrb ease-in-out infinite}
.o1{width:520px;height:520px;background:rgba(79,142,247,.09);top:-180px;left:-180px;animation-duration:10s;animation-delay:0s}
.o2{width:420px;height:420px;background:rgba(124,58,237,.07);bottom:-120px;right:-120px;animation-duration:12s;animation-delay:-4s}
.o3{width:300px;height:300px;background:rgba(6,182,212,.06);top:35%;right:10%;animation-duration:9s;animation-delay:-7s}
@keyframes floatOrb{0%,100%{transform:translate(0,0)}33%{transform:translate(25px,-20px)}66%{transform:translate(-15px,25px)}}

/* Canvas for particles */
#particles{position:fixed;inset:0;z-index:0;pointer-events:none}

/* ── PAGE WRAP ── */
.wrap{position:relative;z-index:10;display:grid;grid-template-columns:1fr 1fr;width:min(980px,96vw);height:min(610px,88vh);border-radius:26px;overflow:hidden;
  box-shadow:0 0 0 1px rgba(255,255,255,.07),0 40px 120px rgba(0,0,0,.8),0 0 100px rgba(79,142,247,.08);
  animation:wrapIn .7s cubic-bezier(.22,1,.36,1) both}
@keyframes wrapIn{from{opacity:0;transform:translateY(30px) scale(.97)}to{opacity:1;transform:none}}

/* ── LEFT PANEL ── */
.left{
  background:linear-gradient(145deg,rgba(15,22,45,.9) 0%,rgba(10,16,35,.95) 100%);
  backdrop-filter:blur(20px);
  border-right:1px solid var(--border);
  display:flex;flex-direction:column;align-items:center;justify-content:center;
  padding:38px 36px;position:relative;overflow:hidden}
.left::before{content:'';position:absolute;inset:0;
  background:linear-gradient(135deg,rgba(79,142,247,.05) 0%,rgba(124,58,237,.04) 50%,rgba(6,182,212,.03) 100%);pointer-events:none}
.left::after{content:'';position:absolute;bottom:-80px;right:-80px;width:260px;height:260px;
  border:1px solid rgba(255,255,255,.04);border-radius:50%;pointer-events:none}

/* Logo sphere */
.logo-sphere{width:100px;height:100px;border-radius:50%;margin-bottom:22px;position:relative;
  background:linear-gradient(135deg,rgba(79,142,247,.3),rgba(124,58,237,.3));
  box-shadow:0 0 0 1px rgba(255,255,255,.15),0 0 40px rgba(79,142,247,.3),0 0 80px rgba(124,58,237,.15);
  display:flex;align-items:center;justify-content:center;overflow:hidden;
  animation:logoFloat 4s ease-in-out infinite}
.logo-sphere::before{content:'';position:absolute;inset:0;border-radius:50%;
  background:radial-gradient(circle at 30% 25%,rgba(255,255,255,.25) 0%,transparent 55%)}
.logo-sphere img{width:65%;height:65%;object-fit:contain;position:relative;z-index:1;filter:drop-shadow(0 4px 12px rgba(0,0,0,.5))}
.logo-sphere-txt{font-family:'Syne',sans-serif;font-size:38px;font-weight:800;color:#fff;position:relative;z-index:1;text-shadow:0 4px 15px rgba(0,0,0,.5)}
@keyframes logoFloat{0%,100%{transform:translateY(0);box-shadow:0 0 0 1px rgba(255,255,255,.15),0 0 40px rgba(79,142,247,.3)}50%{transform:translateY(-10px);box-shadow:0 0 0 1px rgba(255,255,255,.2),0 15px 50px rgba(79,142,247,.4),0 0 80px rgba(124,58,237,.2)}}

.l-title{font-family:'Syne',sans-serif;font-size:22px;font-weight:800;color:#fff;text-align:center;line-height:1.3;margin-bottom:4px}
.l-title span{color:var(--blue)}
.l-tagline{font-size:10.5px;color:var(--muted);letter-spacing:3px;text-transform:uppercase;margin-bottom:28px;
  display:flex;align-items:center;gap:8px}
.l-tagline::before,.l-tagline::after{content:'✦';font-size:8px;color:var(--blue);opacity:.6}

/* Feature cards */
.feat-list{width:100%;display:flex;flex-direction:column;gap:9px}
.feat-card{display:flex;align-items:center;gap:13px;padding:12px 16px;border-radius:12px;
  background:rgba(255,255,255,.04);border:1px solid rgba(255,255,255,.06);
  transition:all .3s;cursor:default;position:relative;overflow:hidden}
.feat-card::before{content:'';position:absolute;left:0;top:0;bottom:0;width:2px;
  background:linear-gradient(180deg,var(--blue),var(--purple));border-radius:2px;opacity:0;transition:.3s}
.feat-card:hover{background:rgba(79,142,247,.08);border-color:rgba(79,142,247,.2);transform:translateX(4px)}
.feat-card:hover::before{opacity:1}
.feat-ico{width:32px;height:32px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:14px;flex-shrink:0}
.fi1{background:rgba(79,142,247,.18)}  .fi2{background:rgba(124,58,237,.18)}
.fi3{background:rgba(245,158,11,.18)}  .fi4{background:rgba(6,182,212,.18)}
.feat-txt{font-size:13px;color:rgba(255,255,255,.75);font-weight:400}
.feat-card:hover .feat-txt{color:#fff}

/* ── RIGHT PANEL ── */
.right{
  background:linear-gradient(160deg,rgba(8,13,26,.97) 0%,rgba(12,18,38,.98) 100%);
  backdrop-filter:blur(30px);
  display:flex;flex-direction:column;justify-content:center;
  padding:46px 50px;position:relative;overflow:hidden}
.right::before{content:'';position:absolute;top:-100px;right:-100px;width:280px;height:280px;
  border-radius:50%;border:1px solid rgba(124,58,237,.08);pointer-events:none}

/* Secure access badge */
.sec-badge{display:inline-flex;align-items:center;gap:7px;margin-bottom:22px;
  background:rgba(255,255,255,.06);border:1px solid rgba(255,255,255,.1);
  border-radius:20px;padding:5px 14px;font-size:10.5px;color:var(--muted);letter-spacing:2px;text-transform:uppercase;font-weight:500;width:fit-content}
.sec-dot{width:6px;height:6px;border-radius:50%;background:#10b981;box-shadow:0 0 8px rgba(16,185,129,.8);animation:dotBlink 2s ease-in-out infinite}
@keyframes dotBlink{0%,100%{opacity:1;box-shadow:0 0 8px rgba(16,185,129,.8)}50%{opacity:.4;box-shadow:0 0 4px rgba(16,185,129,.3)}}

/* Title */
.r-title{font-family:'Syne',sans-serif;line-height:1.1;margin-bottom:8px}
.r-title .t1{display:block;font-size:38px;font-weight:800;color:#fff}
.r-title .t2{display:block;font-size:38px;font-weight:800;
  background:linear-gradient(135deg,var(--blue),var(--purple));
  -webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text}
.r-sub{font-size:13.5px;color:var(--muted);line-height:1.7;margin-bottom:26px}

/* Error */
.info-box{background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.2);border-radius:11px;padding:11px 15px;
  font-size:13px;color:#6ee7b7;margin-bottom:18px;display:flex;align-items:center;gap:9px}
.err-box{background:rgba(239,68,68,.1);border:1px solid rgba(239,68,68,.2);border-radius:11px;padding:11px 15px;
  font-size:13px;color:#fca5a5;margin-bottom:18px;display:flex;align-items:center;gap:9px;animation:shake .35s ease}
@keyframes shake{0%,100%{transform:translateX(0)}25%{transform:translateX(-6px)}75%{transform:translateX(6px)}}

/* Form */
.field{margin-bottom:18px}
.field label{display:block;font-size:10.5px;font-weight:600;color:var(--muted);letter-spacing:2px;text-transform:uppercase;margin-bottom:9px}
.inp-wrap{position:relative}
.inp-ico{position:absolute;left:15px;top:50%;transform:translateY(-50%);font-size:15px;pointer-events:none;opacity:.5}
input[type=text],input[type=password]{
  width:100%;padding:14px 46px;
  background:rgba(255,255,255,.05);
  border:1.5px solid rgba(255,255,255,.09);
  border-radius:12px;
  font-family:'Outfit',sans-serif;font-size:14px;color:var(--white);outline:none;transition:all .25s}
input::placeholder{color:rgba(255,255,255,.25);font-size:13.5px}
input:focus{border-color:rgba(79,142,247,.5);background:rgba(79,142,247,.06);box-shadow:0 0 0 3px rgba(79,142,247,.1)}
.eye-btn{position:absolute;right:14px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;opacity:.4;color:#fff;transition:.2s;padding:4px}
.eye-btn:hover{opacity:.8}

/* Submit button */
.btn-sign{width:100%;padding:15px;margin-top:4px;border:none;border-radius:12px;cursor:pointer;
  font-family:'Syne',sans-serif;font-size:15px;font-weight:700;color:#fff;letter-spacing:.5px;
  background:linear-gradient(135deg,#4f8ef7 0%,#7c3aed 100%);
  box-shadow:0 4px 20px rgba(124,58,237,.4),0 1px 0 rgba(255,255,255,.1) inset;
  transition:all .25s;position:relative;overflow:hidden}
.btn-sign::before{content:'';position:absolute;inset:0;background:linear-gradient(135deg,rgba(255,255,255,.1),transparent);opacity:0;transition:.25s}
.btn-sign:hover{transform:translateY(-2px);box-shadow:0 8px 30px rgba(124,58,237,.55);letter-spacing:1px}
.btn-sign:hover::before{opacity:1}
.btn-sign:active{transform:translateY(0)}

.r-foot{text-align:center;margin-top:18px;font-size:10.5px;color:rgba(255,255,255,.2);letter-spacing:1.5px;text-transform:uppercase;display:flex;align-items:center;justify-content:center;gap:7px}

@media(max-width:640px){.wrap{grid-template-columns:1fr}.left{display:none}.right{padding:34px 28px}}
</style>
</head>
<body>

<!-- Background layers -->
<div class="bg-base"></div>
<div class="bg-grid"></div>
<div class="orb o1"></div>
<div class="orb o2"></div>
<div class="orb o3"></div>
<canvas id="particles"></canvas>

<!-- Main layout -->
<div class="wrap">

  <!-- LEFT PANEL -->
  <div class="left">
    <div class="logo-sphere">
      <?php if(file_exists('assets/images/logo.avif')): ?>
        <img src="assets/images/logo.avif" alt="Logo">
      <?php else: ?>
        <span class="logo-sphere-txt">S</span>
      <?php endif; ?>
    </div>

    <div class="l-title">School <span>Admission</span><br>Management</div>
    <div class="l-tagline">Knowledge Is The Light</div>

    <div class="feat-list">
      <div class="feat-card">
        <div class="feat-ico fi1">👨‍🎓</div>
        <span class="feat-txt">Student Registration & Records</span>
      </div>
      <div class="feat-card">
        <div class="feat-ico fi2">📋</div>
        <span class="feat-txt">Grade 1–13 Admission Tracking</span>
      </div>
      <div class="feat-card">
        <div class="feat-ico fi3">💰</div>
        <span class="feat-txt">Payment Ledger & Receipts</span>
      </div>
      <div class="feat-card">
        <div class="feat-ico fi4">📊</div>
        <span class="feat-txt">Reports & Analytics</span>
      </div>
    </div>
  </div>

  <!-- RIGHT PANEL -->
  <div class="right">
    <div class="sec-badge"><div class="sec-dot"></div> Secure Access</div>

    <div class="r-title">
      <span class="t1">Welcome</span>
      <span class="t2">Back!</span>
    </div>
    <div class="r-sub">Sign in to access your school<br>admission management system</div>

    <?php if($info): ?>
    <div class="info-box"><?=htmlspecialchars($info)?></div>
    <?php endif; ?>
    <?php if($error): ?>
    <div class="err-box">⚠ <?=htmlspecialchars($error)?></div>
    <?php endif; ?>

    <form method="POST" id="loginForm">
      <div class="field">
        <label>Username</label>
        <div class="inp-wrap">
          <span class="inp-ico">👤</span>
          <input type="text" name="username" id="uname" placeholder="Enter your username"
            value="<?=htmlspecialchars($_POST['username']??'')?>" autocomplete="username" required>
        </div>
      </div>
      <div class="field">
        <label>Password</label>
        <div class="inp-wrap">
          <span class="inp-ico">🔑</span>
          <input type="password" name="password" id="pw" placeholder="Enter your password" autocomplete="current-password" required>
          <button type="button" class="eye-btn" id="eyeBtn">👁</button>
        </div>
      </div>
      <button type="submit" class="btn-sign" id="signBtn">Sign In →</button>
    </form>

    <div class="r-foot">🔒 Authorized Access Only · <?=date('Y')?></div>
  </div>

</div>

<script>
/* ── PARTICLE SYSTEM ── */
(function(){
  var c=document.getElementById('particles'),ctx=c.getContext('2d');
  var W,H,pts=[];
  function resize(){W=c.width=window.innerWidth;H=c.height=window.innerHeight}
  resize();window.addEventListener('resize',resize);

  // Create particles
  var colors=['rgba(79,142,247,','rgba(124,58,237,','rgba(6,182,212,'];
  for(var i=0;i<70;i++){
    pts.push({
      x:Math.random()*W, y:Math.random()*H+H,
      vx:(Math.random()-.5)*.3, vy:-(Math.random()*.4+.2),
      r:Math.random()*1.5+.5,
      o:0, maxO:Math.random()*.7+.15,
      col:colors[Math.floor(Math.random()*colors.length)],
      life:0, maxLife:Math.random()*300+200
    });
  }

  function draw(){
    ctx.clearRect(0,0,W,H);
    pts.forEach(function(p){
      p.x+=p.vx; p.y+=p.vy; p.life++;
      var prog=p.life/p.maxLife;
      if(prog<.1) p.o=p.maxO*(prog/.1);
      else if(prog>.8) p.o=p.maxO*((1-prog)/.2);
      else p.o=p.maxO;
      if(p.life>=p.maxLife){p.x=Math.random()*W;p.y=H+10;p.life=0;p.o=0;}
      ctx.beginPath();ctx.arc(p.x,p.y,p.r,0,Math.PI*2);
      ctx.fillStyle=p.col+p.o+')';ctx.fill();
      // Add glow to some
      if(p.r>1.5){ctx.beginPath();ctx.arc(p.x,p.y,p.r*3,0,Math.PI*2);ctx.fillStyle=p.col+(p.o*.15)+')';ctx.fill();}
    });
    requestAnimationFrame(draw);
  }
  draw();

  // Twinkling static dots
  var stars=[];
  for(var j=0;j<80;j++) stars.push({x:Math.random()*W,y:Math.random()*H,r:Math.random()*.8+.2,phase:Math.random()*Math.PI*2});
  var t2=document.createElement('canvas');t2.style.cssText='position:fixed;inset:0;z-index:0;pointer-events:none';
  document.body.insertBefore(t2,document.getElementById('particles'));
  var ctx2=t2.getContext('2d');
  t2.width=W;t2.height=H;
  var tick=0;
  (function twinkle(){
    tick+=.015;ctx2.clearRect(0,0,W,H);
    stars.forEach(function(s){
      var alpha=(.3+.3*Math.sin(tick+s.phase));
      ctx2.beginPath();ctx2.arc(s.x,s.y,s.r,0,Math.PI*2);
      ctx2.fillStyle='rgba(255,255,255,'+alpha+')';ctx2.fill();
    });
    requestAnimationFrame(twinkle);
  })();
})();

/* ── PASSWORD TOGGLE ── */
document.getElementById('eyeBtn').addEventListener('click',function(){
  var i=document.getElementById('pw');
  i.type=i.type==='password'?'text':'password';
  this.style.opacity=i.type==='text'?'.8':'.4';
});

/* ── SIGN IN BUTTON ANIMATION ── */
document.getElementById('loginForm').addEventListener('submit',function(){
  var b=document.getElementById('signBtn');
  b.textContent='Signing in...';
  b.style.background='linear-gradient(135deg,#3b7de0,#6d28d9)';
});

/* ── FEATURE CARD STAGGER ANIMATION ── */
document.querySelectorAll('.feat-card').forEach(function(el,i){
  el.style.opacity='0';el.style.transform='translateX(-20px)';
  setTimeout(function(){
    el.style.transition='all .5s cubic-bezier(.22,1,.36,1)';
    el.style.opacity='1';el.style.transform='translateX(0)';
  },300+i*100);
});
</script>
</body>
</html>