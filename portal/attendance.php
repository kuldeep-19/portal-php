<?php
require_once '../includes/db.php';
requireLogin();

$student_id = $_SESSION['student_id'];

// Get enrollment
$enrollment = $conn->query("SELECT e.*, c.course_name, c.course_code FROM enrollments e JOIN courses c ON e.course_id=c.id WHERE e.student_id=$student_id AND e.status='active' LIMIT 1")->fetch_assoc();

// Attendance summary
$att_summary = null;
$att_monthly = [];
$att_records = [];

if ($enrollment) {
    $enr_id = $enrollment['id'];
    $att_summary = $conn->query("
        SELECT 
            COUNT(*) as total_days,
            SUM(status='Present') as present,
            SUM(status='Absent') as absent,
            SUM(status='Late') as late,
            SUM(status='Excused') as excused
        FROM attendance WHERE student_id=$student_id AND enrollment_id=$enr_id
    ")->fetch_assoc();

    // Monthly breakdown
    $monthly_res = $conn->query("
        SELECT DATE_FORMAT(date,'%Y-%m') as month, DATE_FORMAT(date,'%b %Y') as label,
               COUNT(*) as total, SUM(status='Present') as present
        FROM attendance WHERE student_id=$student_id AND enrollment_id=$enr_id
        GROUP BY DATE_FORMAT(date,'%Y-%m') ORDER BY month DESC LIMIT 6
    ");
    while($row = $monthly_res->fetch_assoc()) $att_monthly[] = $row;

    // Recent records
    $att_records_res = $conn->query("
        SELECT * FROM attendance WHERE student_id=$student_id AND enrollment_id=$enr_id
        ORDER BY date DESC LIMIT 30
    ");
    while($row = $att_records_res->fetch_assoc()) $att_records[] = $row;
}

$total   = $att_summary['total_days'] ?? 0;
$present = $att_summary['present'] ?? 0;
$pct     = $total > 0 ? round(($present / $total) * 100, 1) : 0;
$color   = $pct >= 75 ? '#28a745' : ($pct >= 60 ? '#ffc107' : '#dc3545');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance - METI Portal</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<?php include 'partials/header.php'; ?>
<div class="portal-layout">
<?php include 'partials/sidebar.php'; ?>
<main class="portal-content">

    <div class="page-header">
        <div class="page-title">
            <div class="page-icon"><i class="fas fa-user-check"></i></div>
            Attendance Record
        </div>
    </div>

    <?php if (!$enrollment): ?>
    <div class="alert alert-info"><i class="fas fa-info-circle"></i> You are not currently enrolled in any course. <a href="../courses.php">Apply for a course</a> to view attendance.</div>
    <?php else: ?>

    <div class="alert alert-info" style="margin-bottom:20px;">
        <i class="fas fa-book"></i> Course: <strong><?= htmlspecialchars($enrollment['course_name']) ?></strong>
        &nbsp;|&nbsp; Roll No: <strong><?= htmlspecialchars($enrollment['roll_number']) ?></strong>
    </div>

    <!-- Summary Cards -->
    <div class="stats-grid mb-3">
        <div class="stat-card" style="border-left-color:<?= $color ?>;">
            <div class="stat-icon" style="background:<?= $color ?>22; color:<?= $color ?>;"><i class="fas fa-percent"></i></div>
            <div class="stat-info"><h3 style="color:<?= $color ?>;"><?= $pct ?>%</h3><p>Overall Attendance</p></div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon"><i class="fas fa-check"></i></div>
            <div class="stat-info"><h3><?= $present ?></h3><p>Days Present</p></div>
        </div>
        <div class="stat-card danger">
            <div class="stat-icon"><i class="fas fa-times"></i></div>
            <div class="stat-info"><h3><?= $att_summary['absent'] ?? 0 ?></h3><p>Days Absent</p></div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon"><i class="fas fa-clock"></i></div>
            <div class="stat-info"><h3><?= $total ?></h3><p>Total Working Days</p></div>
        </div>
    </div>

    <!-- Attendance Meter + Chart -->
    <div style="display:grid; grid-template-columns:1fr 1.5fr; gap:25px; margin-bottom:25px; flex-wrap:wrap;">

        <!-- Donut Chart -->
        <div class="card">
            <div class="card-header"><i class="fas fa-chart-pie"></i> Attendance Overview</div>
            <div class="card-body" style="display:flex; flex-direction:column; align-items:center; justify-content:center;">
                <div style="position:relative; width:200px; height:200px;">
                    <canvas id="attDonut"></canvas>
                    <div style="position:absolute; top:50%; left:50%; transform:translate(-50%,-50%); text-align:center;">
                        <div style="font-size:28px; font-weight:800; color:<?= $color ?>;"><?= $pct ?>%</div>
                        <div style="font-size:11px; color:var(--gray); font-weight:600;">ATTENDANCE</div>
                    </div>
                </div>
                <?php if($pct < 75): ?>
                <div class="alert alert-danger mt-2" style="width:100%; text-align:center; padding:10px;">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Warning!</strong> Attendance below 75%. Risk of exam bar.
                </div>
                <?php elseif($pct >= 75 && $pct < 85): ?>
                <div class="alert alert-warning mt-2" style="width:100%; text-align:center; padding:10px;">
                    <i class="fas fa-exclamation-circle"></i> Attendance is satisfactory. Aim for 85%+.
                </div>
                <?php else: ?>
                <div class="alert alert-success mt-2" style="width:100%; text-align:center; padding:10px;">
                    <i class="fas fa-check-circle"></i> Excellent attendance! Keep it up.
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Monthly Bar Chart -->
        <div class="card">
            <div class="card-header"><i class="fas fa-chart-bar"></i> Monthly Attendance</div>
            <div class="card-body">
                <?php if(empty($att_monthly)): ?>
                <div style="text-align:center; padding:40px; color:var(--gray);">
                    <i class="fas fa-calendar-times" style="font-size:40px; opacity:0.3; display:block; margin-bottom:10px;"></i>
                    No attendance records yet.
                </div>
                <?php else: ?>
                <canvas id="monthlyChart" height="160"></canvas>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Detailed Records -->
    <div class="card">
        <div class="card-header" style="justify-content:space-between;">
            <span><i class="fas fa-calendar-alt"></i> Recent Attendance Records</span>
            <a href="attendance_correction.php" class="btn btn-sm btn-outline" style="color:white; border-color:rgba(255,255,255,0.4);">
                <i class="fas fa-edit"></i> Request Correction
            </a>
        </div>
        <div class="card-body" style="padding:0;">
            <?php if(empty($att_records)): ?>
            <div style="text-align:center; padding:40px; color:var(--gray);">
                <i class="fas fa-calendar-check" style="font-size:40px; opacity:0.3; display:block; margin-bottom:10px;"></i>
                No attendance data available yet.
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Date</th>
                            <th>Day</th>
                            <th>Subject</th>
                            <th>Status</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($att_records as $i => $rec):
                            $sc = ['Present'=>'success','Absent'=>'danger','Late'=>'warning','Excused'=>'info'];
                            $badge_c = $sc[$rec['status']] ?? 'secondary';
                        ?>
                        <tr>
                            <td><?= $i+1 ?></td>
                            <td><strong><?= date('d M Y', strtotime($rec['date'])) ?></strong></td>
                            <td><?= date('D', strtotime($rec['date'])) ?></td>
                            <td><?= htmlspecialchars($rec['subject'] ?? 'General') ?></td>
                            <td><span class="badge badge-<?= $badge_c ?>"><?= $rec['status'] ?></span></td>
                            <td style="color:var(--gray); font-size:12px;"><?= htmlspecialchars($rec['remarks'] ?? '-') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</main>
</div>
<?php include 'partials/footer.php'; ?>

<script>
// Donut Chart
const ctx = document.getElementById('attDonut');
if(ctx) {
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            datasets: [{
                data: [<?= $present ?>, <?= max(0, $total - $present) ?>],
                backgroundColor: ['<?= $color ?>', '#e9ecef'],
                borderWidth: 0,
                cutout: '75%'
            }]
        },
        options: { plugins: { legend: { display: false } }, animation: { animateRotate: true } }
    });
}

// Monthly Bar Chart
<?php if(!empty($att_monthly)): ?>
const mLabels = <?= json_encode(array_reverse(array_column($att_monthly,'label'))) ?>;
const mPresent = <?= json_encode(array_reverse(array_column($att_monthly,'present'))) ?>;
const mTotal   = <?= json_encode(array_reverse(array_column($att_monthly,'total'))) ?>;

const mCtx = document.getElementById('monthlyChart');
if(mCtx) {
    new Chart(mCtx, {
        type: 'bar',
        data: {
            labels: mLabels,
            datasets: [
                { label: 'Present', data: mPresent, backgroundColor: '#28a745aa', borderColor: '#28a745', borderWidth: 2, borderRadius: 6 },
                { label: 'Total',   data: mTotal,   backgroundColor: '#003087aa', borderColor: '#003087', borderWidth: 2, borderRadius: 6 }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true, grid: { color: '#f0f0f0' } } }
        }
    });
}
<?php endif; ?>
</script>
</body>
</html>
