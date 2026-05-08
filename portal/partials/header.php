<?php
$current_page = basename($_SERVER['PHP_SELF']);
$student_id   = $_SESSION['student_id'];
$student_name = $_SESSION['student_name'];
$notif_count  = $conn->query("SELECT COUNT(*) as c FROM notifications WHERE student_id=$student_id AND is_read=0")->fetch_assoc()['c'];
?>
<header class="header">
    <div class="header-top">
        <div class="container">
            <span><i class="fas fa-anchor"></i> METI Student Portal — Cochin Shipyard Limited</span>
            <span>
                <i class="fas fa-user-circle"></i> <?= htmlspecialchars($student_name) ?> &nbsp;|&nbsp;
                <a href="../logout.php" style="color:rgba(255,255,255,0.8);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </span>
        </div>
    </div>
    <div class="header-main">
        <div class="container">
            <div class="logo-section">
                <button class="mobile-menu-btn" id="mobileMenuBtn" style="display:block; margin-right:10px;"><i class="fas fa-bars"></i></button>
                <div class="logo-img">⚓</div>
                <div class="logo-text">
                    <h1>METI - Cochin Shipyard Limited</h1>
                    <p>Marine Engineering Training Institute | Student Portal</p>
                </div>
            </div>
            <nav class="header-nav" style="gap:5px;">
                <a href="dashboard.php" style="color:white; padding:8px 14px;"><i class="fas fa-home"></i> Home</a>
                <a href="../courses.php" style="color:white; padding:8px 14px;"><i class="fas fa-book"></i> Courses</a>
                <a href="notifications.php" style="color:white; padding:8px 14px; position:relative;">
                    <i class="fas fa-bell"></i>
                    <?php if($notif_count > 0): ?>
                    <span style="position:absolute; top:2px; right:2px; background:var(--secondary); color:white; font-size:9px; font-weight:800; width:16px; height:16px; border-radius:50%; display:flex; align-items:center; justify-content:center;"><?= $notif_count ?></span>
                    <?php endif; ?>
                </a>
                <a href="profile.php" class="btn-accent" style="padding:8px 14px; border-radius:25px; color:var(--dark); font-weight:600;">
                    <i class="fas fa-user"></i> <?= htmlspecialchars(explode(' ', $student_name)[0]) ?>
                </a>
                <a href="../logout.php" style="color:rgba(255,255,255,0.7); padding:8px 12px;"><i class="fas fa-sign-out-alt"></i></a>
            </nav>
        </div>
    </div>
</header>
<script>
document.getElementById('mobileMenuBtn')?.addEventListener('click', function(){
    document.querySelector('.sidebar')?.classList.toggle('open');
});
</script>
