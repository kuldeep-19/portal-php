<?php
require_once 'includes/db.php';

$course_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$search    = isset($_GET['q'])  ? sanitize($conn, $_GET['q']) : '';
$filter    = isset($_GET['type']) ? sanitize($conn, $_GET['type']) : '';

// Single course detail view
if ($course_id) {
    $course = $conn->query("SELECT * FROM courses WHERE id=$course_id")->fetch_assoc();
}
// All courses list
$where = "WHERE status='active'";
if ($search) $where .= " AND (course_name LIKE '%$search%' OR course_code LIKE '%$search%' OR description LIKE '%$search%')";
$courses_res = $conn->query("SELECT * FROM courses $where ORDER BY created_at DESC");
$courses = [];
while($row = $courses_res->fetch_assoc()) $courses[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $course_id && isset($course) ? htmlspecialchars($course['course_name']).' - ' : '' ?>Courses - METI Portal</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<!-- HEADER -->
<header class="header">
    <div class="header-top">
        <div class="container">
            <span><i class="fas fa-anchor"></i> Marine Engineering Training Institute (METI) - Cochin Shipyard Limited</span>
            <span><i class="fas fa-phone"></i> +91-484-2501234</span>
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
                <a href="index.php"><i class="fas fa-home"></i> Home</a>
                <a href="courses.php"><i class="fas fa-book"></i> Courses</a>
                <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                <a href="register.php" class="btn-accent"><i class="fas fa-user-plus"></i> Register</a>
            </nav>
        </div>
    </div>
</header>

<?php if ($course_id && isset($course)): ?>
<!-- ===================== SINGLE COURSE DETAIL ===================== -->
<div style="background:linear-gradient(135deg,var(--primary-dark),var(--primary)); color:white; padding:40px 0;">
    <div class="container">
        <a href="courses.php" style="color:rgba(255,255,255,0.7); font-size:13px; display:inline-flex; align-items:center; gap:6px; margin-bottom:15px;">
            <i class="fas fa-arrow-left"></i> Back to Courses
        </a>
        <h1 style="font-size:28px; font-weight:800; margin-bottom:8px;"><?= htmlspecialchars($course['course_name']) ?></h1>
        <div style="display:flex; gap:15px; flex-wrap:wrap; font-size:13px; opacity:0.85;">
            <span><i class="fas fa-tag"></i> <?= htmlspecialchars($course['course_code']) ?></span>
            <span><i class="fas fa-clock"></i> <?= htmlspecialchars($course['duration']) ?></span>
            <span><i class="fas fa-users"></i> <?= $course['available_seats'] ?> seats available</span>
            <?php if($course['reg_end_date']): ?>
            <span><i class="fas fa-calendar-times"></i> Apply by <?= date('d M Y', strtotime($course['reg_end_date'])) ?></span>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="container" style="padding:40px 20px;">
    <div style="display:grid; grid-template-columns:1fr 340px; gap:30px; align-items:start; flex-wrap:wrap;">

        <!-- Course Details -->
        <div>
            <div class="card mb-3">
                <div class="card-header"><i class="fas fa-info-circle"></i> Course Overview</div>
                <div class="card-body">
                    <p style="font-size:14px; line-height:1.8; color:#444;"><?= nl2br(htmlspecialchars($course['description'] ?? 'Detailed course description will be available soon.')) ?></p>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header"><i class="fas fa-graduation-cap"></i> Eligibility Criteria</div>
                <div class="card-body">
                    <p style="font-size:14px; line-height:1.8; color:#444;"><?= nl2br(htmlspecialchars($course['eligibility'] ?? 'Please contact METI for detailed eligibility criteria.')) ?></p>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="fas fa-calendar-alt"></i> Important Dates</div>
                <div class="card-body">
                    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(200px,1fr)); gap:15px;">
                        <?php
                        $dates = [
                            ['Registration Opens', $course['reg_start_date'],  'fas fa-door-open',    'success'],
                            ['Registration Closes',$course['reg_end_date'],    'fas fa-door-closed',  'danger'],
                            ['Course Starts',      $course['course_start_date'],'fas fa-play-circle', 'primary'],
                        ];
                        foreach($dates as $d): if(!$d[1]) continue; ?>
                        <div style="background:#f8f9fa; border-radius:8px; padding:15px; border-left:3px solid var(--<?= $d[3] ?>);">
                            <div style="font-size:11px; color:var(--gray); font-weight:600; margin-bottom:5px;">
                                <i class="<?= $d[2] ?>"></i> <?= $d[0] ?>
                            </div>
                            <div style="font-size:16px; font-weight:700; color:var(--dark);"><?= date('d M Y', strtotime($d[1])) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Apply Sidebar -->
        <div>
            <div class="card" style="position:sticky; top:90px;">
                <div style="background:linear-gradient(135deg,var(--primary),var(--primary-dark)); color:white; padding:25px; text-align:center;">
                    <div style="font-size:36px; font-weight:800; margin-bottom:5px;">₹<?= number_format($course['fees'],2) ?></div>
                    <div style="font-size:13px; opacity:0.8;">Total Course Fee</div>
                </div>
                <div class="card-body">
                    <div style="margin-bottom:15px;">
                        <?php
                        $infos = [
                            ['fas fa-clock','Duration', $course['duration']],
                            ['fas fa-users','Total Seats', $course['total_seats']],
                            ['fas fa-chair','Available Seats', $course['available_seats']],
                        ];
                        foreach($infos as $info): ?>
                        <div style="display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px solid #f0f0f0; font-size:13px;">
                            <span style="color:var(--gray);"><i class="<?= $info[0] ?>"></i> <?= $info[1] ?></span>
                            <strong><?= htmlspecialchars($info[2]) ?></strong>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="seats-bar" style="margin-bottom:15px;">
                        <div class="seats-bar-fill" style="width:<?= $course['total_seats']>0 ? ($course['available_seats']/$course['total_seats'])*100 : 0 ?>%"></div>
                    </div>
                    <a href="apply.php?course=<?= $course['id'] ?>" class="btn btn-accent btn-block btn-lg" style="margin-bottom:12px;">
                        <i class="fas fa-paper-plane"></i> Apply Now
                    </a>
                    <a href="register.php" class="btn btn-primary btn-block" style="margin-bottom:8px;">
                        <i class="fas fa-user-plus"></i> Register First
                    </a>
                    <p style="font-size:12px; color:var(--gray); text-align:center; margin-top:10px;">
                        <i class="fas fa-info-circle"></i> Register an account before applying.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ===================== COURSES LIST ===================== -->
<div style="background:linear-gradient(135deg,var(--primary-dark),var(--primary)); color:white; padding:45px 0; text-align:center;">
    <div class="container">
        <h2 style="font-size:32px; font-weight:800; margin-bottom:10px;"><i class="fas fa-book-open"></i> Available Courses</h2>
        <p style="opacity:0.85; font-size:15px;">DG Shipping Approved Programs at Marine Engineering Training Institute</p>
    </div>
</div>

<div class="container" style="padding:40px 20px;">
    <!-- Search -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
                <div class="form-group" style="flex:1; min-width:250px; margin-bottom:0;">
                    <label class="form-label"><i class="fas fa-search"></i> Search Courses</label>
                    <input type="text" name="q" class="form-control" placeholder="Search by course name or code..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div style="margin-bottom:0; display:flex; gap:8px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
                    <a href="courses.php" class="btn btn-sm" style="background:#f0f0f0; color:var(--dark); display:flex; align-items:center;"><i class="fas fa-times"></i></a>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($courses)): ?>
    <div class="card">
        <div class="card-body" style="text-align:center; padding:60px;">
            <i class="fas fa-search" style="font-size:50px; opacity:0.2; display:block; margin-bottom:15px;"></i>
            <h3 style="color:var(--gray);">No courses found<?= $search ? " for \"$search\"" : '' ?></h3>
        </div>
    </div>
    <?php else: ?>
    <p style="font-size:13px; color:var(--gray); margin-bottom:15px;"><?= count($courses) ?> course(s) found</p>
    <div class="courses-grid">
        <?php foreach($courses as $c): ?>
        <div class="course-card">
            <div class="course-card-header">
                <h3><?= htmlspecialchars($c['course_name']) ?></h3>
                <p class="course-code"><?= htmlspecialchars($c['course_code']) ?></p>
                <span class="course-card-badge"><i class="fas fa-circle" style="font-size:7px;"></i> Open</span>
            </div>
            <div class="course-card-body">
                <div class="course-info-row">
                    <span class="course-info-item"><i class="fas fa-clock icon"></i><?= htmlspecialchars($c['duration']) ?></span>
                    <span class="course-info-item"><i class="fas fa-users icon"></i><?= $c['available_seats'] ?> Seats</span>
                </div>
                <p style="font-size:13px; color:var(--gray); margin-bottom:12px; line-height:1.7;">
                    <?= htmlspecialchars(substr($c['description'] ?? '', 0, 110)) ?><?= strlen($c['description']??'')>110 ? '...' : '' ?>
                </p>
                <?php if($c['eligibility']): ?>
                <p style="font-size:12px; color:var(--primary); margin-bottom:12px;">
                    <i class="fas fa-graduation-cap"></i> <?= htmlspecialchars(substr($c['eligibility'],0,80)) ?>...
                </p>
                <?php endif; ?>
                <div class="course-fee">₹<?= number_format($c['fees'],2) ?> <span>/ Total</span></div>
                <div class="course-seats">
                    <span>Seats: <strong><?= $c['available_seats'] ?> / <?= $c['total_seats'] ?></strong></span>
                    <div class="seats-bar"><div class="seats-bar-fill" style="width:<?= $c['total_seats']>0 ? ($c['available_seats']/$c['total_seats'])*100 : 0 ?>%"></div></div>
                </div>
                <?php if($c['reg_end_date']): ?>
                <p style="font-size:12px; color:var(--danger); margin-bottom:12px;">
                    <i class="fas fa-clock"></i> Apply by <?= date('d M Y', strtotime($c['reg_end_date'])) ?>
                </p>
                <?php endif; ?>
                <div style="display:flex; gap:10px;">
                    <a href="courses.php?id=<?= $c['id'] ?>" class="btn btn-primary btn-sm" style="flex:1; justify-content:center;">
                        <i class="fas fa-info-circle"></i> Details
                    </a>
                    <a href="apply.php?course=<?= $c['id'] ?>" class="btn btn-accent btn-sm" style="flex:1; justify-content:center;">
                        <i class="fas fa-paper-plane"></i> Apply
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<footer class="footer">
    <strong>METI - Cochin Shipyard Limited</strong> | Perumanoor P.O., Kochi - 682 015 | Phone: +91-484-2501234<br>
    <small>© <?= date('Y') ?> Cochin Shipyard Limited. All Rights Reserved.</small>
</footer>
</body>
</html>
