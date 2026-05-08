<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<header class="header" style="background: linear-gradient(135deg, #1a0030 0%, #8b0000 100%);">
    <div class="header-top">
        <div class="container">
            <span><i class="fas fa-shield-alt"></i> METI Admin Panel — Cochin Shipyard Limited</span>
            <span>
                <i class="fas fa-user-shield"></i> <?= htmlspecialchars($_SESSION['admin_name']) ?>
                (<?= ucfirst(str_replace('_',' ',$_SESSION['admin_role'])) ?>)
                &nbsp;|&nbsp;
                <a href="logout.php" style="color:rgba(255,255,255,0.8);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </span>
        </div>
    </div>
    <div class="header-main">
        <div class="container">
            <div class="logo-section">
                <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="fas fa-bars"></i></button>
                <div class="logo-img" style="background:rgba(255,255,255,0.1); color:white; border-color:#c8102e; font-size:22px;">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="logo-text">
                    <h1>METI Admin Panel</h1>
                    <p>Marine Engineering Training Institute — Administration</p>
                </div>
            </div>
            <nav class="header-nav" style="gap:5px;">
                <a href="../index.php" style="color:rgba(255,255,255,0.8); padding:8px 14px;"><i class="fas fa-globe"></i> Main Site</a>
                <a href="logout.php" style="color:rgba(255,255,255,0.7); padding:8px 12px;"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </div>
    </div>
</header>
<script>
document.getElementById('mobileMenuBtn')?.addEventListener('click', () => {
    document.getElementById('sidebar')?.classList.toggle('open');
});
</script>
