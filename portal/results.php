<?php
require_once '../includes/db.php';
requireLogin();

$student_id = $_SESSION['student_id'];
$enrollment = $conn->query("SELECT e.*, c.course_name, c.course_code FROM enrollments e JOIN courses c ON e.course_id=c.id WHERE e.student_id=$student_id AND e.status='active' LIMIT 1")->fetch_assoc();

$exams   = [];
$results = [];

if ($enrollment) {
    $enr_id   = $enrollment['id'];
    $course_id = $enrollment['course_id'];

    // Upcoming exams
    $ex_res = $conn->query("SELECT * FROM exams WHERE course_id=$course_id AND status='upcoming' ORDER BY exam_date ASC");
    while($row = $ex_res->fetch_assoc()) $exams[] = $row;

    // Past results
    $res = $conn->query("
        SELECT er.*, ex.exam_name, ex.exam_type, ex.total_marks, ex.pass_marks, ex.exam_date
        FROM exam_results er
        JOIN exams ex ON er.exam_id = ex.id
        WHERE er.student_id=$student_id AND er.enrollment_id=$enr_id
        ORDER BY ex.exam_date DESC
    ");
    while($row = $res->fetch_assoc()) $results[] = $row;
}

// Calculate CGPA
$total_marks = 0; $obtained = 0; $count = 0;
foreach($results as $r) {
    if ($r['status'] !== 'Absent' && $r['marks_obtained'] !== null) {
        $total_marks += $r['total_marks'];
        $obtained    += $r['marks_obtained'];
        $count++;
    }
}
$overall_pct  = $total_marks > 0 ? round(($obtained / $total_marks) * 100, 1) : 0;
$pass_count   = count(array_filter($results, fn($r) => $r['status'] === 'Pass'));
$fail_count   = count(array_filter($results, fn($r) => $r['status'] === 'Fail'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exams & Results - METI Portal</title>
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
            <div class="page-icon"><i class="fas fa-chart-bar"></i></div>
            Exams & Results
        </div>
    </div>

    <?php if (!$enrollment): ?>
    <div class="alert alert-info"><i class="fas fa-info-circle"></i> You are not enrolled in any course. <a href="../courses.php">Apply now</a>.</div>
    <?php else: ?>

    <div class="alert alert-info mb-3">
        <i class="fas fa-book"></i> Course: <strong><?= htmlspecialchars($enrollment['course_name']) ?></strong>
        &nbsp;|&nbsp; Roll: <strong><?= htmlspecialchars($enrollment['roll_number']) ?></strong>
    </div>

    <!-- Stats -->
    <div class="stats-grid mb-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-percent"></i></div>
            <div class="stat-info"><h3><?= $overall_pct ?>%</h3><p>Overall Score</p></div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info"><h3><?= $pass_count ?></h3><p>Exams Passed</p></div>
        </div>
        <div class="stat-card danger">
            <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
            <div class="stat-info"><h3><?= $fail_count ?></h3><p>Exams Failed</p></div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
            <div class="stat-info"><h3><?= count($exams) ?></h3><p>Upcoming Exams</p></div>
        </div>
    </div>

    <!-- Upcoming Exams -->
    <div class="card mb-3">
        <div class="card-header"><i class="fas fa-calendar-alt"></i> Upcoming Exams</div>
        <div class="card-body" style="padding:0;">
            <?php if(empty($exams)): ?>
            <div style="text-align:center; padding:40px; color:var(--gray);">
                <i class="fas fa-calendar-check" style="font-size:40px; opacity:0.3; display:block; margin-bottom:10px;"></i>
                No upcoming exams scheduled.
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead><tr><th>#</th><th>Exam Name</th><th>Type</th><th>Date</th><th>Time</th><th>Venue</th><th>Total Marks</th></tr></thead>
                    <tbody>
                    <?php foreach($exams as $i => $ex):
                        $type_colors = ['Internal'=>'info','External'=>'primary','Practical'=>'success','Oral'=>'warning','Final'=>'danger'];
                        $tc = $type_colors[$ex['exam_type']] ?? 'secondary';
                    ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= htmlspecialchars($ex['exam_name']) ?></strong></td>
                        <td><span class="badge badge-<?= $tc ?>"><?= $ex['exam_type'] ?></span></td>
                        <td><strong><?= $ex['exam_date'] ? date('d M Y', strtotime($ex['exam_date'])) : 'TBA' ?></strong></td>
                        <td><?= $ex['exam_time'] ? date('h:i A', strtotime($ex['exam_time'])) : 'TBA' ?></td>
                        <td><?= htmlspecialchars($ex['venue'] ?? 'TBA') ?></td>
                        <td><?= $ex['total_marks'] ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Results History -->
    <div class="card">
        <div class="card-header"><i class="fas fa-poll"></i> Exam Results History</div>
        <div class="card-body" style="padding:0;">
            <?php if(empty($results)): ?>
            <div style="text-align:center; padding:40px; color:var(--gray);">
                <i class="fas fa-clipboard-list" style="font-size:40px; opacity:0.3; display:block; margin-bottom:10px;"></i>
                No results published yet.
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>#</th><th>Exam Name</th><th>Type</th><th>Date</th><th>Marks</th><th>Grade</th><th>Status</th><th>Remarks</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach($results as $i => $r):
                        $pct_r = $r['total_marks'] > 0 ? round(($r['marks_obtained'] / $r['total_marks']) * 100) : 0;
                        $grade = $r['grade'] ?? ($pct_r >= 90 ? 'O' : ($pct_r >= 80 ? 'A+' : ($pct_r >= 70 ? 'A' : ($pct_r >= 60 ? 'B+' : ($pct_r >= 50 ? 'B' : ($pct_r >= 40 ? 'C' : 'F'))))));
                        $sc = ['Pass'=>'success','Fail'=>'danger','Absent'=>'warning','Withheld'=>'secondary'];
                        $badge_c = $sc[$r['status']] ?? 'secondary';
                    ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong><?= htmlspecialchars($r['exam_name']) ?></strong></td>
                        <td><span class="badge badge-info"><?= $r['exam_type'] ?></span></td>
                        <td><?= $r['exam_date'] ? date('d M Y', strtotime($r['exam_date'])) : 'N/A' ?></td>
                        <td>
                            <strong><?= $r['marks_obtained'] ?? '—' ?></strong> / <?= $r['total_marks'] ?>
                            <?php if($r['marks_obtained'] !== null): ?>
                            <div style="height:4px; background:#e9ecef; border-radius:2px; margin-top:4px; width:80px;">
                                <div style="height:100%; border-radius:2px; width:<?= $pct_r ?>%; background:<?= $r['status']==='Pass' ? '#28a745' : '#dc3545' ?>;"></div>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span style="display:inline-block; width:34px; height:34px; border-radius:50%; background:<?= $r['status']==='Pass' ? '#28a74522' : '#dc354522' ?>; color:<?= $r['status']==='Pass' ? '#28a745' : '#dc3545' ?>; display:flex; align-items:center; justify-content:center; font-weight:800; font-size:13px;">
                                <?= $grade ?>
                            </span>
                        </td>
                        <td><span class="badge badge-<?= $badge_c ?>"><?= $r['status'] ?></span></td>
                        <td style="color:var(--gray); font-size:12px;"><?= htmlspecialchars($r['remarks'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Results Chart -->
            <?php if(count($results) > 1): ?>
            <div style="padding:25px;">
                <h4 style="font-size:14px; color:var(--primary-dark); margin-bottom:15px;"><i class="fas fa-chart-line"></i> Performance Trend</h4>
                <canvas id="resultsChart" height="100"></canvas>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</main>
</div>
<?php include 'partials/footer.php'; ?>
<script>
<?php if(count($results) > 1): 
    $chart_labels = array_reverse(array_column($results, 'exam_name'));
    $chart_marks  = array_reverse(array_map(fn($r) => $r['marks_obtained'] ?? 0, $results));
    $chart_pass   = array_reverse(array_column($results, 'pass_marks'));
?>
const rCtx = document.getElementById('resultsChart');
if(rCtx) {
    new Chart(rCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_map(fn($l) => strlen($l)>20 ? substr($l,0,20).'...' : $l, $chart_labels)) ?>,
            datasets: [
                {
                    label: 'Marks Obtained',
                    data: <?= json_encode($chart_marks) ?>,
                    borderColor: '#003087',
                    backgroundColor: 'rgba(0,48,135,0.1)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 6,
                    pointBackgroundColor: '#003087'
                },
                {
                    label: 'Pass Marks',
                    data: <?= json_encode($chart_pass) ?>,
                    borderColor: '#dc3545',
                    borderDash: [6,3],
                    backgroundColor: 'transparent',
                    pointRadius: 0,
                    tension: 0
                }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true, max: 100, grid: { color: '#f0f0f0' } } }
        }
    });
}
<?php endif; ?>
</script>
</body>
</html>
