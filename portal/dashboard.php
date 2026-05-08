<?php
require_once '../includes/db.php';
requireLogin();

$student_id = $_SESSION['student_id'];
$student = $conn->query("SELECT * FROM students WHERE id = $student_id")->fetch_assoc();

// Get enrollment
$enrollment = $conn->query("SELECT e.*, c.course_name, c.course_code, c.duration FROM enrollments e JOIN courses c ON e.course_id=c.id WHERE e.student_id=$student_id AND e.status='active' LIMIT 1")->fetch_assoc();

// Get applications
$applications = $conn->query("SELECT a.*, c.course_name FROM applications a JOIN courses c ON a.course_id=c.id WHERE a.student_id=$student_id ORDER BY a.created_at DESC LIMIT 5");

// Stats
$att_data = $enrollment ? $conn->query("SELECT COUNT(*) as total, SUM(status='Present') as present FROM attendance WHERE student_id=$student_id")->fetch_assoc() : null;
$att_pct = $att_data && $att_data['total'] > 0 ? round(($att_data['present'] / $att_data['total']) * 100) : 0;

$pending_fees = $enrollment ? $conn->query("SELECT SUM(amount) as total FROM fees WHERE student_id=$student_id AND status='Pending'")->fetch_assoc()['total'] ?? 0 : 0;
$notif_count  = $conn->query("SELECT COUNT(*) as c FROM notifications WHERE student_id=$student_id AND is_read=0")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - METI Student Portal</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include 'partials/header.php'; ?>

<div class="portal-layout">
    <?php include 'partials/sidebar.php'; ?>

    <main class="portal-content">
        <?php if(isset($_GET['welcome'])): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <div>
                <strong>Welcome to METI Student Portal!</strong><br>
                Your registration is complete. Browse our courses and apply now.
            </div>
            <button class="close-btn" onclick="this.parentElement.remove()">×</button>
        </div>
        <?php endif; ?>

        <div class="page-header">
            <div class="page-title">
                <div class="page-icon"><i class="fas fa-tachometer-alt"></i></div>
                Dashboard
            </div>
            <div style="font-size:13px; color:var(--gray);">
                <i class="fas fa-calendar-alt"></i> <?= date('l, d F Y') ?>
            </div>
        </div>

        <!-- WELCOME CARD -->
        <div class="card mb-3" style="background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%); color:white; border:none;">
            <div class="card-body" style="display:flex; align-items:center; gap:20px; flex-wrap:wrap;">
                <?php if($student['photo']): ?>
                <img src="../<?= htmlspecialchars($student['photo']) ?>" style="width:70px; height:70px; border-radius:50%; object-fit:cover; border:3px solid rgba(255,255,255,0.4);">
                <?php else: ?>
                <div style="width:70px; height:70px; border-radius:50%; background:rgba(255,255,255,0.2); display:flex; align-items:center; justify-content:center; font-size:28px; font-weight:800; border:3px solid rgba(255,255,255,0.4);">
                    <?= strtoupper(substr($student['full_name'], 0, 1)) ?>
                </div>
                <?php endif; ?>
                <div>
                    <h2 style="font-size:22px; font-weight:700; margin-bottom:4px;">
                        Hello, <?= htmlspecialchars(explode(' ', $student['full_name'])[0]) ?>! 👋
                    </h2>
                    <p style="opacity:0.85; font-size:13px; margin-bottom:2px;">
                        <i class="fas fa-mobile-alt"></i> <?= htmlspecialchars($student['mobile']) ?> &nbsp;|&nbsp;
                        <i class="fas fa-envelope"></i> <?= htmlspecialchars($student['email']) ?>
                    </p>
                    <?php if($enrollment): ?>
                    <p style="opacity:0.85; font-size:13px;">
                        <i class="fas fa-id-badge"></i> Roll: <strong><?= htmlspecialchars($enrollment['roll_number']) ?></strong> &nbsp;|&nbsp;
                        <i class="fas fa-book"></i> <?= htmlspecialchars($enrollment['course_name']) ?>
                    </p>
                    <?php else: ?>
                    <p style="opacity:0.85; font-size:13px;"><i class="fas fa-info-circle"></i> Not yet enrolled in any course.</p>
                    <?php endif; ?>
                </div>
                <?php if(!$enrollment): ?>
                <a href="../courses.php" class="btn btn-accent btn-sm" style="margin-left:auto;">
                    <i class="fas fa-plus-circle"></i> Apply for Course
                </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- STATS -->
        <div class="stats-grid mb-3">
            <div class="stat-card <?= $att_pct < 75 ? 'danger' : 'success' ?>">
                <div class="stat-icon"><i class="fas fa-user-check"></i></div>
                <div class="stat-info">
                    <h3><?= $att_pct ?>%</h3>
                    <p>Attendance</p>
                </div>
            </div>
            <div class="stat-card warning">
                <div class="stat-icon"><i class="fas fa-rupee-sign"></i></div>
                <div class="stat-info">
                    <h3>₹<?= number_format($pending_fees) ?></h3>
                    <p>Pending Fees</p>
                </div>
            </div>
            <div class="stat-card info">
                <div class="stat-icon"><i class="fas fa-bell"></i></div>
                <div class="stat-info">
                    <h3><?= $notif_count ?></h3>
                    <p>Notifications</p>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
                <div class="stat-info">
                    <h3><?= $applications->num_rows ?></h3>
                    <p>Applications</p>
                </div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:25px; flex-wrap:wrap;">

            <!-- MY APPLICATIONS -->
            <div class="card">
                <div class="card-header"><i class="fas fa-file-alt"></i> My Applications</div>
                <div class="card-body" style="padding:0;">
                    <?php if($applications->num_rows > 0):
                        $applications->data_seek(0);
                        while($app = $applications->fetch_assoc()):
                        $badge = ['Saved'=>'secondary','Payment_Pending'=>'warning','Submitted'=>'info','Under_Review'=>'primary','Accepted'=>'success','Rejected'=>'danger','Withheld'=>'warning'];
                        $b = $badge[$app['status']] ?? 'secondary';
                    ?>
                    <div style="padding:15px 20px; border-bottom:1px solid #f0f0f0; display:flex; justify-content:space-between; align-items:center;">
                        <div>
                            <strong style="font-size:13px;"><?= htmlspecialchars($app['course_name']) ?></strong><br>
                            <small class="text-muted"><?= htmlspecialchars($app['application_id']) ?></small>
                        </div>
                        <span class="badge badge-<?= $b ?>"><?= str_replace('_',' ',$app['status']) ?></span>
                    </div>
                    <?php endwhile; else: ?>
                    <div style="padding:30px; text-align:center; color:var(--gray);">
                        <i class="fas fa-folder-open" style="font-size:32px; margin-bottom:10px; opacity:0.4;"></i>
                        <p>No applications yet.</p>
                        <a href="../courses.php" class="btn btn-primary btn-sm mt-1"><i class="fas fa-plus"></i> Apply Now</a>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="card-footer">
                    <a href="applications.php" class="btn btn-primary btn-sm"><i class="fas fa-list"></i> View All</a>
                </div>
            </div>

            <!-- QUICK LINKS -->
            <div class="card">
                <div class="card-header"><i class="fas fa-th-large"></i> Quick Actions</div>
                <div class="card-body">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                        <?php
                        $links = [
                            ['attendance.php','fas fa-user-check','success','Attendance'],
                            ['fees.php','fas fa-rupee-sign','warning','Pay Fees'],
                            ['results.php','fas fa-chart-bar','info','Results'],
                            ['certificates.php','fas fa-certificate','primary','Certificates'],
                            ['materials.php','fas fa-book-open','secondary','Study Materials'],
                            ['profile.php','fas fa-user-edit','danger','Edit Profile'],
                        ];
                        foreach($links as $l):
                        ?>
                        <a href="<?= $l[0] ?>" style="display:flex; align-items:center; gap:12px; padding:14px; background:#f8f9fa; border-radius:10px; color:inherit; font-size:13px; font-weight:600; transition:all 0.2s; border:1px solid var(--border);"
                           onmouseover="this.style.background='#e8f0fe'; this.style.transform='translateY(-2px)'"
                           onmouseout="this.style.background='#f8f9fa'; this.style.transform='translateY(0)'">
                            <div style="width:38px; height:38px; border-radius:10px; background:rgba(0,48,135,0.1); color:var(--primary); display:flex; align-items:center; justify-content:center; font-size:16px; flex-shrink:0;">
                                <i class="<?= $l[1] ?>"></i>
                            </div>
                            <?= $l[3] ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

        </div>

        <!-- RECENT NOTIFICATIONS -->
        <?php
        $notifs = $conn->query("SELECT * FROM notifications WHERE student_id=$student_id ORDER BY created_at DESC LIMIT 5");
        if($notifs->num_rows > 0):
        ?>
        <div class="card mt-3">
            <div class="card-header"><i class="fas fa-bell"></i> Recent Notifications</div>
            <div class="card-body" style="padding:0;">
                <?php while($n = $notifs->fetch_assoc()):
                    $icons = ['info'=>'fas fa-info-circle','success'=>'fas fa-check-circle','warning'=>'fas fa-exclamation-triangle','danger'=>'fas fa-times-circle'];
                ?>
                <div style="padding:15px 20px; border-bottom:1px solid #f0f0f0; display:flex; gap:15px; align-items:flex-start; <?= !$n['is_read'] ? 'background:#f0f4ff;' : '' ?>">
                    <i class="<?= $icons[$n['type']] ?? 'fas fa-bell' ?>" style="color:var(--<?= $n['type'] == 'info' ? 'info' : $n['type'] ?>); margin-top:2px;"></i>
                    <div style="flex:1;">
                        <strong style="font-size:13px;"><?= htmlspecialchars($n['title']) ?></strong><br>
                        <span style="font-size:12px; color:var(--gray);"><?= htmlspecialchars($n['message']) ?></span>
                    </div>
                    <small class="text-muted"><?= date('d M', strtotime($n['created_at'])) ?></small>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
        <?php endif; ?>

    </main>
</div>

<?php include 'partials/footer.php'; ?>
</body>
</html>
