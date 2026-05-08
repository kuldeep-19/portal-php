<?php
$current_page = basename($_SERVER['PHP_SELF']);
$pending_apps = $conn->query("SELECT COUNT(*) as c FROM applications WHERE status IN ('Submitted','Under_Review')")->fetch_assoc()['c'];
$menu = [
    ['index.php',        'fas fa-tachometer-alt', 'Dashboard'],
    ['applications.php', 'fas fa-file-alt',       'Applications', $pending_apps],
    ['students.php',     'fas fa-user-graduate',  'Students'],
    ['enrollments.php',  'fas fa-id-badge',       'Enrollments'],
    ['courses.php',      'fas fa-book',           'Courses'],
    ['attendance.php',   'fas fa-user-check',     'Attendance'],
    ['exams.php',        'fas fa-clipboard-list', 'Exams & Results'],
    ['materials.php',    'fas fa-book-open',      'Study Materials'],
    ['fees.php',         'fas fa-rupee-sign',     'Fee Management'],
    ['payments.php',     'fas fa-credit-card',    'Payments'],
    ['notifications.php','fas fa-bell',           'Notifications'],
    ['reports.php',      'fas fa-chart-bar',      'Reports'],
];
?>
<aside class="sidebar" id="sidebar" style="background: linear-gradient(180deg, #1a0030 0%, #4a0040 100%);">
    <div class="sidebar-user">
        <div class="avatar-placeholder" style="background: linear-gradient(135deg,#8b0000,#c8102e);">
            <i class="fas fa-user-shield" style="font-size:24px;"></i>
        </div>
        <h3><?= htmlspecialchars($_SESSION['admin_name']) ?></h3>
        <small><?= ucfirst(str_replace('_',' ',$_SESSION['admin_role'])) ?></small>
    </div>
    <nav class="sidebar-menu">
        <div class="menu-section-title">Dashboard</div>
        <?php foreach(array_slice($menu,0,1) as $item): ?>
        <a href="<?= $item[0] ?>" class="<?= $current_page===$item[0]?'active':'' ?>">
            <span class="menu-icon"><i class="<?= $item[1] ?>"></i></span><?= $item[2] ?>
        </a>
        <?php endforeach; ?>

        <div class="menu-section-title">Admissions</div>
        <?php foreach(array_slice($menu,1,3) as $item): ?>
        <a href="<?= $item[0] ?>" class="<?= $current_page===$item[0]?'active':'' ?>">
            <span class="menu-icon"><i class="<?= $item[1] ?>"></i></span><?= $item[2] ?>
            <?php if(!empty($item[3])): ?><span class="badge"><?= $item[3] ?></span><?php endif; ?>
        </a>
        <?php endforeach; ?>

        <div class="menu-section-title">Academic</div>
        <?php foreach(array_slice($menu,4,4) as $item): ?>
        <a href="<?= $item[0] ?>" class="<?= $current_page===$item[0]?'active':'' ?>">
            <span class="menu-icon"><i class="<?= $item[1] ?>"></i></span><?= $item[2] ?>
        </a>
        <?php endforeach; ?>

        <div class="menu-section-title">Finance</div>
        <?php foreach(array_slice($menu,8,2) as $item): ?>
        <a href="<?= $item[0] ?>" class="<?= $current_page===$item[0]?'active':'' ?>">
            <span class="menu-icon"><i class="<?= $item[1] ?>"></i></span><?= $item[2] ?>
        </a>
        <?php endforeach; ?>

        <div class="menu-section-title">System</div>
        <?php foreach(array_slice($menu,10,2) as $item): ?>
        <a href="<?= $item[0] ?>" class="<?= $current_page===$item[0]?'active':'' ?>">
            <span class="menu-icon"><i class="<?= $item[1] ?>"></i></span><?= $item[2] ?>
        </a>
        <?php endforeach; ?>
        <a href="logout.php"><span class="menu-icon"><i class="fas fa-sign-out-alt"></i></span> Logout</a>
    </nav>
</aside>
