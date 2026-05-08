<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }
require_once '../includes/db.php';

// Stats for reports
$total_students    = $conn->query("SELECT COUNT(*) as c FROM students")->fetch_assoc()['c'];
$total_apps        = $conn->query("SELECT COUNT(*) as c FROM applications")->fetch_assoc()['c'];
$accepted_apps     = $conn->query("SELECT COUNT(*) as c FROM applications WHERE status='Accepted'")->fetch_assoc()['c'];
$rejected_apps     = $conn->query("SELECT COUNT(*) as c FROM applications WHERE status='Rejected'")->fetch_assoc()['c'];
$total_revenue     = $conn->query("SELECT SUM(amount) as t FROM fee_payments WHERE status='Success'")->fetch_assoc()['t'] ?? 0;
$pending_fees      = $conn->query("SELECT SUM(amount) as t FROM fees WHERE status='Pending'")->fetch_assoc()['t'] ?? 0;
$total_enrollments = $conn->query("SELECT COUNT(*) as c FROM enrollments WHERE status='active'")->fetch_assoc()['c'];

// Applications by course
$by_course = $conn->query("SELECT c.course_name, COUNT(a.id) as count FROM courses c LEFT JOIN applications a ON c.id=a.course_id GROUP BY c.id ORDER BY count DESC LIMIT 8");

// Monthly registrations (last 6 months)
$monthly_reg = $conn->query("SELECT DATE_FORMAT(created_at,'%b %Y') as month, COUNT(*) as count FROM students WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY created_at ASC");
$months = []; $month_counts = [];
while($row = $monthly_reg->fetch_assoc()) { $months[] = $row['month']; $month_counts[] = $row['count']; }

// Fee collection by month
$monthly_fees = $conn->query("SELECT DATE_FORMAT(payment_date,'%b %Y') as month, SUM(amount) as total FROM fee_payments WHERE status='Success' AND payment_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY DATE_FORMAT(payment_date,'%Y-%m') ORDER BY payment_date ASC");
$fee_months = []; $fee_amounts = [];
while($row = $monthly_fees->fetch_assoc()) { $fee_months[] = $row['month']; $fee_amounts[] = $row['total']; }

// Course-wise data
$course_data = [];
while($row = $by_course->fetch_assoc()) $course_data[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - METI Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<?php include 'partials/admin_header.php'; ?>
<div class="portal-layout">
<?php include 'partials/admin_sidebar.php'; ?>
<main class="portal-content">

    <div class="page-header">
        <div class="page-title">
            <div class="page-icon" style="background:linear-gradient(135deg,#8b0000,#c8102e);"><i class="fas fa-chart-bar"></i></div>
            Reports & Analytics
        </div>
        <div style="display:flex; gap:10px;">
            <button onclick="window.print()" class="btn btn-sm btn-primary"><i class="fas fa-print"></i> Print</button>
            <button onclick="exportReport()" class="btn btn-sm btn-accent"><i class="fas fa-download"></i> Export</button>
        </div>
    </div>

    <!-- Overview Stats -->
    <div class="stats-grid mb-3">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
            <div class="stat-info"><h3><?= $total_students ?></h3><p>Total Registered</p></div>
        </div>
        <div class="stat-card success">
            <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
            <div class="stat-info"><h3><?= $accepted_apps ?></h3><p>Accepted Applications</p></div>
        </div>
        <div class="stat-card danger">
            <div class="stat-icon"><i class="fas fa-times-circle"></i></div>
            <div class="stat-info"><h3><?= $rejected_apps ?></h3><p>Rejected Applications</p></div>
        </div>
        <div class="stat-card warning">
            <div class="stat-icon"><i class="fas fa-id-badge"></i></div>
            <div class="stat-info"><h3><?= $total_enrollments ?></h3><p>Active Enrollments</p></div>
        </div>
        <div class="stat-card" style="border-left-color:#8b0000;">
            <div class="stat-icon" style="background:rgba(139,0,0,0.1); color:#8b0000;"><i class="fas fa-rupee-sign"></i></div>
            <div class="stat-info"><h3>₹<?= number_format($total_revenue) ?></h3><p>Total Revenue</p></div>
        </div>
        <div class="stat-card info">
            <div class="stat-icon"><i class="fas fa-clock"></i></div>
            <div class="stat-info"><h3>₹<?= number_format($pending_fees) ?></h3><p>Pending Fees</p></div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:25px; margin-bottom:25px;">

        <!-- Monthly Registrations Chart -->
        <div class="card">
            <div class="card-header" style="background:linear-gradient(135deg,#1a0030,#8b0000);">
                <i class="fas fa-chart-line"></i> Monthly Student Registrations
            </div>
            <div class="card-body">
                <?php if(!empty($months)): ?>
                <canvas id="regChart" height="200"></canvas>
                <?php else: ?>
                <div style="text-align:center; padding:40px; color:var(--gray);">No data available yet.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Monthly Revenue Chart -->
        <div class="card">
            <div class="card-header" style="background:linear-gradient(135deg,#1a0030,#8b0000);">
                <i class="fas fa-chart-bar"></i> Monthly Fee Collection (₹)
            </div>
            <div class="card-body">
                <?php if(!empty($fee_months)): ?>
                <canvas id="feeChart" height="200"></canvas>
                <?php else: ?>
                <div style="text-align:center; padding:40px; color:var(--gray);">No payment data available yet.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:25px;">

        <!-- Course-wise Applications -->
        <div class="card">
            <div class="card-header" style="background:linear-gradient(135deg,#1a0030,#8b0000);">
                <i class="fas fa-chart-pie"></i> Applications by Course
            </div>
            <div class="card-body">
                <?php if(!empty($course_data)): ?>
                <canvas id="courseChart" height="200"></canvas>
                <?php else: ?>
                <div style="text-align:center; padding:40px; color:var(--gray);">No data available.</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Application Funnel -->
        <div class="card">
            <div class="card-header" style="background:linear-gradient(135deg,#1a0030,#8b0000);">
                <i class="fas fa-filter"></i> Application Funnel
            </div>
            <div class="card-body">
                <?php
                $funnel_data = [
                    ['Registered',    $total_students,    '#003087', 100],
                    ['Applied',       $total_apps,        '#17a2b8', $total_students > 0 ? ($total_apps/$total_students)*100 : 0],
                    ['Accepted',      $accepted_apps,     '#28a745', $total_apps > 0 ? ($accepted_apps/$total_apps)*100 : 0],
                    ['Enrolled',      $total_enrollments, '#f5a623', $accepted_apps > 0 ? ($total_enrollments/max($accepted_apps,1))*100 : 0],
                ];
                foreach($funnel_data as $f):
                ?>
                <div style="margin-bottom:18px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:6px; font-size:13px;">
                        <span style="font-weight:600; color:var(--dark);"><?= $f[0] ?></span>
                        <strong style="color:<?= $f[2] ?>;"><?= $f[1] ?></strong>
                    </div>
                    <div style="height:12px; background:#f0f0f0; border-radius:6px; overflow:hidden;">
                        <div style="height:100%; width:<?= min(100,$f[3]) ?>%; background:<?= $f[2] ?>; border-radius:6px; transition:width 1s ease;"></div>
                    </div>
                    <div style="font-size:11px; color:var(--gray); text-align:right; margin-top:2px;"><?= round($f[3]) ?>%</div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</main>
</div>
<footer class="footer" style="background:#1a0030;"><strong>METI Admin Panel</strong> — © <?= date('Y') ?></footer>

<script>
<?php if(!empty($months)): ?>
new Chart(document.getElementById('regChart'), {
    type: 'line',
    data: {
        labels: <?= json_encode($months) ?>,
        datasets: [{
            label: 'Students',
            data: <?= json_encode($month_counts) ?>,
            borderColor: '#003087',
            backgroundColor: 'rgba(0,48,135,0.1)',
            fill: true, tension: 0.4, pointRadius: 5,
            pointBackgroundColor: '#003087'
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
<?php endif; ?>

<?php if(!empty($fee_months)): ?>
new Chart(document.getElementById('feeChart'), {
    type: 'bar',
    data: {
        labels: <?= json_encode($fee_months) ?>,
        datasets: [{
            label: '₹ Collected',
            data: <?= json_encode($fee_amounts) ?>,
            backgroundColor: 'rgba(139,0,0,0.7)',
            borderColor: '#8b0000',
            borderWidth: 2,
            borderRadius: 6
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
<?php endif; ?>

<?php if(!empty($course_data)): ?>
new Chart(document.getElementById('courseChart'), {
    type: 'bar',
    indexAxis: 'y',
    data: {
        labels: <?= json_encode(array_map(fn($c) => strlen($c['course_name'])>30 ? substr($c['course_name'],0,30).'...' : $c['course_name'], $course_data)) ?>,
        datasets: [{
            label: 'Applications',
            data: <?= json_encode(array_column($course_data,'count')) ?>,
            backgroundColor: ['#003087','#c8102e','#f5a623','#28a745','#17a2b8','#6c757d','#8b0000','#4a0040'],
            borderRadius: 6
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { x: { beginAtZero: true } } }
});
<?php endif; ?>

function exportReport() {
    window.print();
}
</script>
</body>
</html>
