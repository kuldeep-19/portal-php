<?php
$current_page = basename($_SERVER['PHP_SELF']);
$student_id   = $_SESSION['student_id'];

// Get enrollment for roll number
$enrollment = $conn->query("SELECT e.roll_number, c.course_name FROM enrollments e JOIN courses c ON e.course_id=c.id WHERE e.student_id=$student_id AND e.status='active' LIMIT 1")->fetch_assoc();

$menu = [
    ['dashboard.php',    'fas fa-tachometer-alt', 'Dashboard'],
    ['profile.php',      'fas fa-user',           'My Profile'],
    ['applications.php', 'fas fa-file-alt',       'Applications'],
    ['attendance.php',   'fas fa-user-check',     'Attendance'],
    ['results.php',      'fas fa-chart-bar',      'Exams & Results'],
    ['fees.php',         'fas fa-rupee-sign',     'Fee Payment'],
    ['certificates.php', 'fas fa-certificate',    'Certificates'],
    ['materials.php',    'fas fa-book-open',      'Study Materials'],
    ['notifications.php','fas fa-bell',           'Notifications'],
];
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-user">
        <?php if(!empty($_SESSION['student_photo'])): ?>
        <img src="../<?= htmlspecialchars($_SESSION['student_photo']) ?>" class="avatar" alt="Photo">
        <?php else: ?>
        <div class="avatar-placeholder"><?= strtoupper(substr($_SESSION['student_name'], 0, 1)) ?></div>
        <?php endif; ?>
        <h3><?= htmlspecialchars($_SESSION['student_name']) ?></h3>
        <?php if($enrollment): ?>
        <small><i class="fas fa-id-badge"></i> <?= htmlspecialchars($enrollment['roll_number'] ?? 'Not Enrolled') ?></small><br>
        <small style="font-size:10px; opacity:0.65; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:200px; display:block;"><?= htmlspecialchars($enrollment['course_name'] ?? '') ?></small>
        <?php else: ?>
        <small><i class="fas fa-info-circle"></i> Not Enrolled</small>
        <?php endif; ?>
    </div>

    <nav class="sidebar-menu">
        <div class="menu-section-title">Main Navigation</div>
        <?php foreach($menu as $item): ?>
        <a href="<?= $item[0] ?>" class="<?= $current_page === $item[0] ? 'active' : '' ?>">
            <span class="menu-icon"><i class="<?= $item[1] ?>"></i></span>
            <?= $item[2] ?>
        </a>
        <?php endforeach; ?>

        <div class="menu-section-title" style="margin-top:10px;">Account</div>
        <a href="change_password.php" class="<?= $current_page === 'change_password.php' ? 'active' : '' ?>">
            <span class="menu-icon"><i class="fas fa-lock"></i></span> Change Password
        </a>
        <a href="../logout.php">
            <span class="menu-icon"><i class="fas fa-sign-out-alt"></i></span> Logout
        </a>
    </nav>

    <div style="padding:15px 20px; border-top:1px solid rgba(255,255,255,0.1); margin-top:10px;">
        <a href="../courses.php" style="display:flex; align-items:center; gap:10px; background:var(--accent); color:var(--dark); padding:11px 15px; border-radius:25px; font-size:13px; font-weight:700; text-decoration:none; justify-content:center;">
            <i class="fas fa-plus-circle"></i> Apply for Course
        </a>
    </div>
</aside>
