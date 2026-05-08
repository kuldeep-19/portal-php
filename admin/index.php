<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }
require_once '../includes/db.php';

// Dashboard stats
$total_students    = $conn->query("SELECT COUNT(*) as c FROM students")->fetch_assoc()['c'];
$total_apps        = $conn->query("SELECT COUNT(*) as c FROM applications")->fetch_assoc()['c'];
$pending_apps      = $conn->query("SELECT COUNT(*) as c FROM applications WHERE status IN ('Submitted','Under_Review')")->fetch_assoc()['c'];
$total_enrollments = $conn->query("SELECT COUNT(*) as c FROM enrollments WHERE status='active'")->fetch_assoc()['c'];
$total_courses     = $conn->query("SELECT COUNT(*) as c FROM courses WHERE status='active'")->fetch_assoc()['c'];
$pending_fees      = $conn->query("SELECT COALESCE(SUM(amount),0) as t FROM fees WHERE status='Pending'")->fetch_assoc()['t'];
$total_revenue     = $conn->query("SELECT COALESCE(SUM(amount),0) as t FROM fee_payments WHERE status='Success'")->fetch_assoc()['t'];

$recent_apps = $conn->query("SELECT a.*, s.full_name, s.mobile, c.course_name FROM applications a JOIN students s ON a.student_id=s.id JOIN courses c ON a.course_id=c.id ORDER BY a.created_at DESC LIMIT 8");
$recent_students = $conn->query("SELECT * FROM students ORDER BY created_at DESC LIMIT 6");

$status_data = [];
$sr = $conn->query("SELECT status, COUNT(*) as cnt FROM applications GROUP BY status");
while($row = $sr->fetch_assoc()) $status_data[$row['status']] = $row['cnt'];
$chart_labels = array_keys($status_data);
$chart_vals   = array_values($status_data);
$colors_map   = ['Saved'=>'#adb5bd','Payment_Pending'=>'#ffc107','Submitted'=>'#17a2b8','Under_Review'=>'#003087','Accepted'=>'#28a745','Rejected'=>'#dc3545','Withheld'=>'#f5a623'];
$chart_colors = array_map(fn($l) => $colors_map[$l] ?? '#999', $chart_labels);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard - METI Portal</title>
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .admin-header {
      background: linear-gradient(135deg, #1a0030 0%, #8b0000 100%) !important;
    }

    .admin-sb {
      background: linear-gradient(180deg, #1a0030 0%, #4a0040 100%) !important;
    }

    .admin-sb .sidebar-menu a:hover,
    .admin-sb .sidebar-menu a.active {
      background: rgba(200, 16, 46, .2);
      border-left-color: #c8102e;
    }

    .admin-sb .sidebar-user {
      background: rgba(0, 0, 0, .3);
    }

    .stat-card.rev {
      border-left-color: #8b0000;
    }

    .stat-card.rev .stat-icon {
      background: rgba(139, 0, 0, .1);
      color: #8b0000;
    }
  </style>
</head>

<body>
  <header class="header admin-header">
    <div class="header-top">
      <div class="container">
        <span><i class="fas fa-shield-alt"></i> METI Admin Panel — Cochin Shipyard Limited</span>
        <span><i class="fas fa-user-shield"></i>
          <?=htmlspecialchars($_SESSION['admin_name'])?> (
          <?=ucfirst(str_replace('_',' ',$_SESSION['admin_role']))?>) &nbsp;|&nbsp; <a href="logout.php"
            style="color:rgba(255,255,255,.8)"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </span>
      </div>
    </div>
    <div class="header-main">
      <div class="container">
        <div class="logo-section">
          <button class="mobile-menu-btn" id="mobileMenuBtn"><i class="fas fa-bars"></i></button>
          <div class="logo-img"
            style="background:rgba(255,255,255,.1);color:white;border-color:#c8102e;font-size:24px;"><i
              class="fas fa-shield-alt"></i></div>
          <div class="logo-text">
            <h1>METI Admin Panel</h1>
            <p>Marine Engineering Training Institute — Administration</p>
          </div>
        </div>
        <nav class="header-nav" style="gap:5px;">
          <a href="../index.php" style="color:rgba(255,255,255,.8);padding:8px 14px;"><i class="fas fa-globe"></i> Main
            Site</a>
          <a href="logout.php" style="color:rgba(255,255,255,.7);padding:8px 12px;"><i
              class="fas fa-sign-out-alt"></i></a>
        </nav>
      </div>
    </div>
  </header>

  <div class="portal-layout">
    <aside class="sidebar admin-sb" id="sidebar">
      <div class="sidebar-user">
        <div class="avatar-placeholder" style="background:rgba(200,16,46,.8);font-size:22px;"><i
            class="fas fa-user-shield"></i></div>
        <h3>
          <?=htmlspecialchars($_SESSION['admin_name'])?>
        </h3>
        <small>
          <?=ucfirst(str_replace('_',' ',$_SESSION['admin_role']))?>
        </small>
      </div>
      <nav class="sidebar-menu">
        <div class="menu-section-title">Main</div>
        <a href="index.php" class="active"><span class="menu-icon"><i class="fas fa-tachometer-alt"></i></span>
          Dashboard</a>
        <div class="menu-section-title">Admissions</div>
        <a href="applications.php"><span class="menu-icon"><i class="fas fa-file-alt"></i></span> Applications <span
            class="badge">
            <?=$pending_apps?>
          </span></a>
        <a href="students.php"><span class="menu-icon"><i class="fas fa-user-graduate"></i></span> Students</a>
        <a href="enrollments.php"><span class="menu-icon"><i class="fas fa-id-badge"></i></span> Enrollments</a>
        <div class="menu-section-title">Academic</div>
        <a href="courses_admin.php"><span class="menu-icon"><i class="fas fa-book"></i></span> Courses</a>
        <a href="attendance_admin.php"><span class="menu-icon"><i class="fas fa-user-check"></i></span> Attendance</a>
        <a href="exams_admin.php"><span class="menu-icon"><i class="fas fa-clipboard-list"></i></span> Exams &
          Results</a>
        <a href="materials_admin.php"><span class="menu-icon"><i class="fas fa-book-open"></i></span> Study
          Materials</a>
        <div class="menu-section-title">Finance</div>
        <a href="fees_admin.php"><span class="menu-icon"><i class="fas fa-rupee-sign"></i></span> Fee Management</a>
        <a href="payments_admin.php"><span class="menu-icon"><i class="fas fa-credit-card"></i></span> Payments</a>
        <div class="menu-section-title">System</div>
        <a href="send_notification.php"><span class="menu-icon"><i class="fas fa-bell"></i></span> Send Notification</a>
        <a href="reports.php"><span class="menu-icon"><i class="fas fa-chart-bar"></i></span> Reports</a>
        <a href="logout.php"><span class="menu-icon"><i class="fas fa-sign-out-alt"></i></span> Logout</a>
      </nav>
    </aside>

    <main class="portal-content">
      <div class="page-header">
        <div class="page-title">
          <div class="page-icon" style="background:linear-gradient(135deg,#8b0000,#c8102e);"><i
              class="fas fa-tachometer-alt"></i></div>
          Admin Dashboard
        </div>
        <div style="font-size:13px;color:var(--gray);"><i class="fas fa-calendar-alt"></i>
          <?=date('l, d F Y')?>
        </div>
      </div>

      <!-- Stats -->
      <div class="stats-grid mb-3">
        <div class="stat-card">
          <div class="stat-icon"><i class="fas fa-user-graduate"></i></div>
          <div class="stat-info">
            <h3>
              <?=$total_students?>
            </h3>
            <p>Total Students</p>
          </div>
        </div>
        <div class="stat-card warning">
          <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
          <div class="stat-info">
            <h3>
              <?=$pending_apps?>
            </h3>
            <p>Pending Apps</p>
          </div>
        </div>
        <div class="stat-card success">
          <div class="stat-icon"><i class="fas fa-id-badge"></i></div>
          <div class="stat-info">
            <h3>
              <?=$total_enrollments?>
            </h3>
            <p>Enrollments</p>
          </div>
        </div>
        <div class="stat-card info">
          <div class="stat-icon"><i class="fas fa-book"></i></div>
          <div class="stat-info">
            <h3>
              <?=$total_courses?>
            </h3>
            <p>Active Courses</p>
          </div>
        </div>
        <div class="stat-card rev">
          <div class="stat-icon"><i class="fas fa-rupee-sign"></i></div>
          <div class="stat-info">
            <h3>₹
              <?=number_format($total_revenue)?>
            </h3>
            <p>Revenue Collected</p>
          </div>
        </div>
        <div class="stat-card danger">
          <div class="stat-icon"><i class="fas fa-exclamation-circle"></i></div>
          <div class="stat-info">
            <h3>₹
              <?=number_format($pending_fees)?>
            </h3>
            <p>Pending Fees</p>
          </div>
        </div>
      </div>

      <div style="display:grid;grid-template-columns:1.5fr 1fr;gap:25px;margin-bottom:25px;">
        <!-- Doughnut Chart -->
        <div class="card">
          <div class="card-header"><i class="fas fa-chart-pie"></i> Application Status Overview</div>
          <div class="card-body" style="display:flex;align-items:center;gap:25px;flex-wrap:wrap;">
            <div style="position:relative;width:180px;height:180px;flex-shrink:0;">
              <canvas id="appChart"></canvas>
              <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);text-align:center;">
                <div style="font-size:24px;font-weight:800;color:var(--dark);">
                  <?=$total_apps?>
                </div>
                <div style="font-size:10px;color:var(--gray);font-weight:600;">TOTAL APPS</div>
              </div>
            </div>
            <div style="flex:1;min-width:150px;">
              <?php foreach($status_data as $s => $cnt): ?>
              <div style="display:flex;align-items:center;gap:10px;margin-bottom:9px;font-size:13px;">
                <div
                  style="width:12px;height:12px;border-radius:3px;background:<?=$colors_map[$s]??'#999'?>;flex-shrink:0;">
                </div>
                <span style="flex:1;color:var(--gray);">
                  <?=str_replace('_',' ',$s)?>
                </span>
                <strong>
                  <?=$cnt?>
                </strong>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
          <div class="card-header"><i class="fas fa-bolt"></i> Quick Actions</div>
          <div class="card-body" style="display:flex;flex-direction:column;gap:10px;">
            <a href="applications.php?status=Submitted" class="btn btn-primary btn-block">
              <i class="fas fa-eye"></i> Review Applications (
              <?=$pending_apps?>)
            </a>
            <a href="enrollments.php" class="btn btn-success btn-block">
              <i class="fas fa-id-badge"></i> Manage Enrollments
            </a>
            <a href="fees_admin.php" class="btn btn-accent btn-block">
              <i class="fas fa-rupee-sign"></i> Fee Management
            </a>
            <a href="send_notification.php" class="btn btn-sm btn-block"
              style="background:#f8f9fa;border:1px solid var(--border);color:var(--dark);">
              <i class="fas fa-bell"></i> Send Notification to Students
            </a>
            <a href="reports.php" class="btn btn-sm btn-block"
              style="background:#f8f9fa;border:1px solid var(--border);color:var(--dark);">
              <i class="fas fa-file-pdf"></i> Generate Reports
            </a>
          </div>
        </div>
      </div>

      <!-- Recent Applications -->
      <div class="card mb-3">
        <div class="card-header" style="justify-content:space-between;">
          <span><i class="fas fa-file-alt"></i> Recent Applications</span>
          <a href="applications.php" class="btn btn-sm btn-outline"
            style="color:white;border-color:rgba(255,255,255,.4);">View All</a>
        </div>
        <div class="table-responsive">
          <table>
            <thead>
              <tr>
                <th>App ID</th>
                <th>Student</th>
                <th>Mobile</th>
                <th>Course</th>
                <th>Date</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php
        $badge = ['Saved'=>'secondary','Payment_Pending'=>'warning','Submitted'=>'info','Under_Review'=>'primary','Accepted'=>'success','Rejected'=>'danger','Withheld'=>'warning'];
        while($app = $recent_apps->fetch_assoc()):
          $b = $badge[$app['status']] ?? 'secondary';
        ?>
              <tr>
                <td><strong style="color:var(--primary);font-size:11px;">
                    <?=htmlspecialchars($app['application_id'])?>
                  </strong></td>
                <td>
                  <?=htmlspecialchars($app['full_name'])?>
                </td>
                <td>
                  <?=htmlspecialchars($app['mobile'])?>
                </td>
                <td style="font-size:12px;max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                  <?=htmlspecialchars($app['course_name'])?>
                </td>
                <td style="font-size:12px;">
                  <?=date('d M Y',strtotime($app['created_at']))?>
                </td>
                <td><span class="badge badge-<?=$b?>">
                    <?=str_replace('_',' ',$app['status'])?>
                  </span></td>
                <td style="white-space:nowrap;">
                  <a href="applications.php?view=<?=$app['id']?>" class="btn btn-sm btn-primary" title="View"><i
                      class="fas fa-eye"></i></a>
                  <?php if(in_array($app['status'],['Submitted','Under_Review'])): ?>
                  <a href="applications.php?action=accept&id=<?=$app['id']?>" class="btn btn-sm btn-success"
                    title="Accept" onclick="return confirm('Accept this application?')"><i class="fas fa-check"></i></a>
                  <a href="applications.php?action=reject&id=<?=$app['id']?>" class="btn btn-sm btn-danger"
                    title="Reject" onclick="return confirm('Reject this application?')"><i class="fas fa-times"></i></a>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Recent Students -->
      <div class="card">
        <div class="card-header" style="justify-content:space-between;">
          <span><i class="fas fa-users"></i> Recent Student Registrations</span>
          <a href="students.php" class="btn btn-sm btn-outline"
            style="color:white;border-color:rgba(255,255,255,.4);">View All</a>
        </div>
        <div class="table-responsive">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Name</th>
                <th>Mobile</th>
                <th>Email</th>
                <th>Category</th>
                <th>Registered</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php $i=1; while($s=$recent_students->fetch_assoc()): ?>
              <tr>
                <td>
                  <?=$i++?>
                </td>
                <td>
                  <div style="display:flex;align-items:center;gap:8px;">
                    <?php if($s['photo']): ?>
                    <img src="../<?=htmlspecialchars($s['photo'])?>"
                      style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
                    <?php else: ?>
                    <div
                      style="width:32px;height:32px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:14px;flex-shrink:0;">
                      <?=strtoupper(substr($s['full_name'],0,1))?>
                    </div>
                    <?php endif; ?>
                    <strong>
                      <?=htmlspecialchars($s['full_name'])?>
                    </strong>
                  </div>
                </td>
                <td>
                  <?=htmlspecialchars($s['mobile'])?>
                </td>
                <td style="font-size:12px;">
                  <?=htmlspecialchars($s['email'])?>
                </td>
                <td><span class="badge badge-primary">
                    <?=$s['category']?>
                  </span></td>
                <td style="font-size:12px;">
                  <?=date('d M Y',strtotime($s['created_at']))?>
                </td>
                <td><span class="badge badge-<?=$s['status']==='active'?'success':'danger'?>">
                    <?=ucfirst($s['status'])?>
                  </span></td>
                <td>
                  <a href="students.php?view=<?=$s['id']?>" class="btn btn-sm btn-primary"><i
                      class="fas fa-eye"></i></a>
                </td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </main>
  </div>

  <footer class="footer" style="background:#1a0030;">
    <strong>METI Admin Panel</strong> — Cochin Shipyard Limited &nbsp;|&nbsp; ©
    <?=date('Y')?> All Rights Reserved.
  </footer>

  <script>
    document.getElementById('mobileMenuBtn')?.addEventListener('click', () => {
      document.getElementById('sidebar')?.classList.toggle('open');
    });
    new Chart(document.getElementById('appChart'), {
      type: 'doughnut',
      data: {
        labels:<?= json_encode($chart_labels) ?>,
        datasets: [{ data:<?= json_encode($chart_vals) ?>, backgroundColor:<?= json_encode($chart_colors) ?>, borderWidth: 3, borderColor: '#fff' }]
      },
      options: { cutout: '68%', plugins: { legend: { display: false } } }
    });
  </script>
</body>

</html>