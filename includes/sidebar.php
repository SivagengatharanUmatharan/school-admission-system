<?php
// includes/sidebar.php — used by all module pages
// Determine depth: modules/ = '../' , root = ''
$depth = (strpos($_SERVER['PHP_SELF'], '/modules/') !== false) ? '../' : '';
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? '';
if (!function_exists('isActive')) {
    function isActive($page){ return basename($_SERVER['PHP_SELF']) === $page ? 'active' : ''; }
}
?>
<aside class="sidebar">
  <div class="s-logo">
    <div class="logo-ball">
      <?php if(file_exists($depth.'assets/images/logo.avif')): ?>
        <img src="<?=$depth?>assets/images/logo.avif" alt="Logo">
      <?php else: ?>S<?php endif; ?>
    </div>
    <div class="logo-txt">
      <strong>School Admission</strong>
      <span>Management System</span>
    </div>
  </div>

  <nav class="s-nav">
    <div class="s-sec">Overview</div>
    <a href="<?=$depth?>dashboard.php" class="s-link <?=isActive('dashboard.php')?>">
      <div class="s-ico">🏠</div> Dashboard
    </a>

    <div class="s-sec">Manage</div>
    <a href="<?=$depth?>modules/students.php" class="s-link <?=isActive('students.php')?>">
      <div class="s-ico">👨‍🎓</div> Students
    </a>
    <a href="<?=$depth?>modules/admissions.php" class="s-link <?=isActive('admissions.php')?>">
      <div class="s-ico">📋</div> Admissions
    </a>
    <a href="<?=$depth?>modules/payments.php" class="s-link <?=isActive('payments.php')?>">
      <div class="s-ico">💰</div> Payments
    </a>
    <a href="<?=$depth?>modules/reports.php" class="s-link <?=isActive('reports.php')?>">
      <div class="s-ico">📊</div> Reports
    </a>

    <?php if($role === 'Principal'): ?>
    <div class="s-sec">Admin</div>
    <a href="<?=$depth?>modules/users.php" class="s-link <?=isActive('users.php')?>">
      <div class="s-ico">👥</div> Manage Users
    </a>
    <?php endif; ?>

    <div class="s-sec">Account</div>
    <a href="<?=$depth?>logout.php" class="s-link logout">
      <div class="s-ico">🚪</div> Sign Out
    </a>
  </nav>

  <div class="s-foot">
    <div class="u-card">
      <div class="u-ava"><?=strtoupper(substr($_SESSION['username']??'U',0,1))?></div>
      <div>
        <div class="u-name"><?=htmlspecialchars($_SESSION['username']??'')?></div>
        <div class="u-sub">Logged in</div>
      </div>
      <span class="u-badge ub-<?=strtolower($role)?>"><?=$role?></span>
    </div>
  </div>
</aside>
