<?php
// admin/partials/admin_layout_start.php
// Outputs the shared admin sidebar + opens the portal-layout div
// Must be called AFTER <body> tag in each admin page
$current_admin_page = basename($_SERVER['PHP_SELF']);

// Pending app count for badge
$pending_apps_count = $conn->query("SELECT COUNT(*) as c FROM applications WHERE status IN ('Submitted','Under_Review')")->fetch_assoc()['c'];
?>
<header class="header" style="background:linear-gradient(135deg,#1a0030 0%,#8b0000 100%);">
  <div class="header-top"><div class="container">
    <span><i class="fas fa-shield-alt"></i> METI Admin Panel — Cochin Shipyard Limited</span>
    <span><i class="fas fa-user-shield"></i> <?=htmlspecialchars($_SESSION['admin_name'])?> &nbsp;|&nbsp;
      <a href="logout.php" style="color:rgba(255,255,255,.8)"><i class="fas fa-sign-out-alt"></i> Logout</a></span>
  </div></div>
  <div class="header-main"><div class="container">
    <div class="logo-section">
      <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="fas fa-bars"></i></button>
      <div class="logo-img" style="background:rgba(255,255,255,.1);color:white;border-color:#c8102e;font-size:22px;"><i class="fas fa-shield-alt"></i></div>
      <div class="logo-text"><h1>METI Admin Panel</h1><p>Marine Engineering Training Institute — Administration</p></div>
    </div>
    <nav class="header-nav" style="gap:5px;">
      <a href="../index.php" style="color:rgba(255,255,255,.8);padding:8px 14px;"><i class="fas fa-globe"></i> Main Site</a>
      <a href="logout.php" style="color:rgba(255,255,255,.7);padding:8px 12px;"><i class="fas fa-sign-out-alt"></i></a>
    </nav>
  </div></div>
</header>

<div class="portal-layout">
<aside class="sidebar" id="sidebar" style="background:linear-gradient(180deg,#1a0030 0%,#4a0040 100%);">
  <div class="sidebar-user" style="background:rgba(0,0,0,.3);">
    <div class="avatar-placeholder" style="background:rgba(200,16,46,.8);font-size:22px;"><i class="fas fa-user-shield"></i></div>
    <h3><?=htmlspecialchars($_SESSION['admin_name'])?></h3>
    <small><?=ucfirst(str_replace('_',' ',$_SESSION['admin_role']))?></small>
  </div>
  <nav class="sidebar-menu" style="--accent-color:#c8102e;">
    <style>.sidebar .sidebar-menu a:hover,.sidebar .sidebar-menu a.active{background:rgba(200,16,46,.2);border-left-color:#c8102e;}</style>
    <div class="menu-section-title">Main</div>
    <a href="index.php" class="<?=$current_admin_page==='index.php'?'active':''?>"><span class="menu-icon"><i class="fas fa-tachometer-alt"></i></span> Dashboard</a>

    <div class="menu-section-title">Admissions</div>
    <a href="applications.php" class="<?=$current_admin_page==='applications.php'?'active':''?>">
      <span class="menu-icon"><i class="fas fa-file-alt"></i></span> Applications
      <?php if($pending_apps_count>0): ?><span class="badge"><?=$pending_apps_count?></span><?php endif; ?>
    </a>
    <a href="students.php" class="<?=$current_admin_page==='students.php'?'active':''?>"><span class="menu-icon"><i class="fas fa-user-graduate"></i></span> Students</a>
    <a href="enrollments.php" class="<?=$current_admin_page==='enrollments.php'?'active':''?>"><span class="menu-icon"><i class="fas fa-id-badge"></i></span> Enrollments</a>

    <div class="menu-section-title">Academic</div>
    <a href="courses_admin.php" class="<?=$current_admin_page==='courses_admin.php'?'active':''?>"><span class="menu-icon"><i class="fas fa-book"></i></span> Courses</a>
    <a href="attendance_admin.php" class="<?=$current_admin_page==='attendance_admin.php'?'active':''?>"><span class="menu-icon"><i class="fas fa-user-check"></i></span> Attendance</a>
    <a href="exams_admin.php" class="<?=$current_admin_page==='exams_admin.php'?'active':''?>"><span class="menu-icon"><i class="fas fa-clipboard-list"></i></span> Exams & Results</a>
    <a href="materials_admin.php" class="<?=$current_admin_page==='materials_admin.php'?'active':''?>"><span class="menu-icon"><i class="fas fa-book-open"></i></span> Study Materials</a>

    <div class="menu-section-title">Finance</div>
    <a href="fees_admin.php" class="<?=$current_admin_page==='fees_admin.php'?'active':''?>"><span class="menu-icon"><i class="fas fa-rupee-sign"></i></span> Fee Management</a>
    <a href="payments_admin.php" class="<?=$current_admin_page==='payments_admin.php'?'active':''?>"><span class="menu-icon"><i class="fas fa-credit-card"></i></span> Payments</a>

    <div class="menu-section-title">System</div>
    <a href="send_notification.php" class="<?=$current_admin_page==='send_notification.php'?'active':''?>"><span class="menu-icon"><i class="fas fa-bell"></i></span> Notifications</a>
    <a href="reports.php" class="<?=$current_admin_page==='reports.php'?'active':''?>"><span class="menu-icon"><i class="fas fa-chart-bar"></i></span> Reports</a>
    <a href="logout.php"><span class="menu-icon"><i class="fas fa-sign-out-alt"></i></span> Logout</a>
  </nav>
</aside>
