<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>METI Student Portal - Cochin Shipyard Limited</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- HEADER -->
<header class="header">
    <div class="header-top">
        <div class="container">
            <span><i class="fas fa-anchor"></i> Marine Engineering Training Institute (METI) - Cochin Shipyard Limited</span>
            <span><i class="fas fa-phone"></i> +91-484-2501234 &nbsp;|&nbsp; <i class="fas fa-envelope"></i> meti@csl.in</span>
        </div>
    </div>
    <div class="header-main">
        <div class="container">
            <div class="logo-section">
                <div class="logo-img">⚓</div>
                <div class="logo-text">
                    <h1>METI - Cochin Shipyard Limited</h1>
                    <p>A Government of India Enterprise | DG Shipping Approved</p>
                </div>
            </div>
            <nav class="header-nav">
                <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="fas fa-bars"></i></button>
                <a href="index.php"><i class="fas fa-home"></i> Home</a>
                <a href="courses.php"><i class="fas fa-book"></i> Courses</a>
                <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                <a href="register.php" class="btn-accent"><i class="fas fa-user-plus"></i> Register</a>
            </nav>
        </div>
    </div>
</header>

<!-- HERO -->
<section class="hero">
    <div class="container">
        <h2><i class="fas fa-ship"></i> Welcome to METI Student Portal</h2>
        <p>Marine Engineering Training Institute — Cochin Shipyard Limited<br>
           DG Shipping Approved | IMO Compliant Courses | World-Class Training Facility</p>
        <div class="hero-btns">
            <a href="courses.php" class="btn btn-accent btn-lg"><i class="fas fa-search"></i> Explore Courses</a>
            <a href="register.php" class="btn btn-outline btn-lg"><i class="fas fa-user-plus"></i> Apply Now</a>
            <a href="login.php" class="btn btn-outline btn-lg"><i class="fas fa-sign-in-alt"></i> Student Login</a>
        </div>
    </div>
</section>

<!-- STATS -->
<section style="background: var(--white); padding: 40px 0; border-bottom: 1px solid var(--border);">
    <div class="container">
        <div class="stats-grid" style="max-width:900px; margin:0 auto;">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-graduation-cap"></i></div>
                <div class="stat-info"><h3>5000+</h3><p>Students Trained</p></div>
            </div>
            <div class="stat-card success">
                <div class="stat-icon"><i class="fas fa-book-open"></i></div>
                <div class="stat-info"><h3>20+</h3><p>DG Approved Courses</p></div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon"><i class="fas fa-award"></i></div>
                <div class="stat-info"><h3>30+</h3><p>Years of Excellence</p></div>
            </div>
            <div class="stat-card info">
                <div class="stat-icon"><i class="fas fa-anchor"></i></div>
                <div class="stat-info"><h3>100%</h3><p>Placement Support</p></div>
            </div>
        </div>
    </div>
</section>

<!-- FEATURED COURSES -->
<section style="padding: 55px 0; background: #f0f4f8;">
    <div class="container">
        <div class="text-center mb-3">
            <h2 class="section-title">Current Open Courses</h2>
            <p class="section-subtitle">DG Shipping Approved Programs — Apply before registration closes</p>
        </div>

        <?php
        require_once 'includes/db.php';
        $result = $conn->query("SELECT * FROM courses WHERE status = 'active' ORDER BY created_at DESC LIMIT 6");
        if ($result && $result->num_rows > 0):
        ?>
        <div class="courses-grid">
            <?php while($course = $result->fetch_assoc()): ?>
            <div class="course-card">
                <div class="course-card-header">
                    <h3><?= htmlspecialchars($course['course_name']) ?></h3>
                    <p class="course-code"><?= htmlspecialchars($course['course_code']) ?></p>
                    <span class="course-card-badge"><i class="fas fa-circle" style="font-size:8px;"></i> Open</span>
                </div>
                <div class="course-card-body">
                    <div class="course-info-row">
                        <span class="course-info-item"><i class="fas fa-clock icon"></i><?= htmlspecialchars($course['duration']) ?></span>
                        <span class="course-info-item"><i class="fas fa-users icon"></i><?= $course['available_seats'] ?> Seats</span>
                        <?php if($course['reg_end_date']): ?>
                        <span class="course-info-item"><i class="fas fa-calendar icon"></i><?= date('d M Y', strtotime($course['reg_end_date'])) ?></span>
                        <?php endif; ?>
                    </div>
                    <p style="font-size:13px; color:var(--gray); margin-bottom:15px; line-height:1.7;"><?= htmlspecialchars(substr($course['description'],0,120)) ?>...</p>
                    <div class="course-fee">₹<?= number_format($course['fees'],2) ?> <span>/ Total</span></div>
                    <div class="course-seats">
                        <span>Available Seats: <strong><?= $course['available_seats'] ?> / <?= $course['total_seats'] ?></strong></span>
                        <div class="seats-bar">
                            <div class="seats-bar-fill" style="width:<?= ($course['available_seats']/$course['total_seats'])*100 ?>%"></div>
                        </div>
                    </div>
                    <div style="display:flex; gap:10px;">
                        <a href="courses.php?id=<?= $course['id'] ?>" class="btn btn-primary btn-sm" style="flex:1; justify-content:center;"><i class="fas fa-info-circle"></i> Details</a>
                        <a href="apply.php?course=<?= $course['id'] ?>" class="btn btn-accent btn-sm" style="flex:1; justify-content:center;"><i class="fas fa-paper-plane"></i> Apply Now</a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
        <?php else: ?>
        <div class="alert alert-info"><i class="fas fa-info-circle"></i> No courses currently available. Please check back later.</div>
        <?php endif; ?>

        <div class="text-center mt-3">
            <a href="courses.php" class="btn btn-primary btn-lg"><i class="fas fa-list"></i> View All Courses</a>
        </div>
    </div>
</section>

<!-- WHY METI -->
<section style="padding: 55px 0; background: var(--white);">
    <div class="container">
        <div class="text-center mb-3">
            <h2 class="section-title">Why Choose METI?</h2>
            <p class="section-subtitle">Backed by Cochin Shipyard Limited — India's Premier Shipbuilding Company</p>
        </div>
        <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(260px,1fr)); gap:25px;">
            <?php
            $features = [
                ['fas fa-certificate','DG Shipping Approved','All our courses are approved by Directorate General of Shipping, Government of India.'],
                ['fas fa-chalkboard-teacher','Expert Faculty','Learn from experienced mariners, engineers, and industry professionals.'],
                ['fas fa-tools','State-of-the-Art Facilities','Modern simulators, workshops, and laboratories for hands-on training.'],
                ['fas fa-anchor','Industry Connections','Strong ties with leading shipping companies for placement assistance.'],
                ['fas fa-globe','International Standards','IMO compliant training following STCW Convention guidelines.'],
                ['fas fa-shield-alt','Safe Learning Environment','Safe, inclusive, and conducive learning environment for all students.'],
            ];
            foreach($features as $f):
            ?>
            <div class="card" style="text-align:center; padding:30px 20px;">
                <div style="font-size:40px; color:var(--primary); margin-bottom:15px;"><i class="<?= $f[0] ?>"></i></div>
                <h3 style="font-size:16px; color:var(--primary-dark); margin-bottom:10px;"><?= $f[1] ?></h3>
                <p style="font-size:13px; color:var(--gray);"><?= $f[2] ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer">
    <strong>METI - Cochin Shipyard Limited</strong> | A Government of India Enterprise<br>
    Perumanoor P.O., Kochi - 682 015, Kerala, India | Phone: +91-484-2501234 | Email: meti@csl.in<br>
    <small>© <?= date('Y') ?> Cochin Shipyard Limited. All Rights Reserved.</small>
</footer>

<script>
document.getElementById('mobileMenuBtn')?.addEventListener('click', function(){
    document.querySelector('.header-nav').classList.toggle('open');
});
</script>
</body>
</html>
