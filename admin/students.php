<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }
require_once '../includes/db.php';

$msg = $err = '';

// Handle actions
if (isset($_GET['action'])) {
    $id = (int)($_GET['id'] ?? 0);
    if ($_GET['action'] === 'block' && $id) {
        $conn->query("UPDATE students SET status='blocked' WHERE id=$id");
        $msg = 'Student account blocked.';
    } elseif ($_GET['action'] === 'activate' && $id) {
        $conn->query("UPDATE students SET status='active' WHERE id=$id");
        $msg = 'Student account activated.';
    } elseif ($_GET['action'] === 'delete' && $id) {
        $conn->query("DELETE FROM students WHERE id=$id");
        $msg = 'Student deleted.';
    }
}

$search   = isset($_GET['q'])      ? sanitize($conn, $_GET['q'])      : '';
$category = isset($_GET['cat'])    ? sanitize($conn, $_GET['cat'])    : '';
$status   = isset($_GET['status']) ? sanitize($conn, $_GET['status']) : '';
$view_id  = isset($_GET['view'])   ? (int)$_GET['view']              : 0;

$where = "WHERE 1=1";
if ($search)   $where .= " AND (full_name LIKE '%$search%' OR mobile LIKE '%$search%' OR email LIKE '%$search%')";
if ($category) $where .= " AND category='$category'";
if ($status)   $where .= " AND status='$status'";

$students = $conn->query("SELECT * FROM students $where ORDER BY created_at DESC");
$total    = $students->num_rows;

$view_student = null;
if ($view_id) {
    $view_student = $conn->query("SELECT * FROM students WHERE id=$view_id")->fetch_assoc();
    $student_apps = $conn->query("SELECT a.*,c.course_name FROM applications a JOIN courses c ON a.course_id=c.id WHERE a.student_id=$view_id ORDER BY a.created_at DESC");
    $student_enr  = $conn->query("SELECT e.*,c.course_name FROM enrollments e JOIN courses c ON e.course_id=c.id WHERE e.student_id=$view_id");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Students - METI Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include 'partials/admin_layout_start.php'; ?>
<main class="portal-content">

<?php if($msg): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?=$msg?><button class="close-btn" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>
<?php if($err): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?=$err?><button class="close-btn" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>

<?php if ($view_student): ?>
<!-- ===== VIEW SINGLE STUDENT ===== -->
<div class="page-header">
  <div class="page-title"><div class="page-icon" style="background:linear-gradient(135deg,#8b0000,#c8102e);"><i class="fas fa-user-graduate"></i></div> Student Profile</div>
  <a href="students.php" class="btn btn-sm" style="background:#f0f0f0;color:var(--dark);"><i class="fas fa-arrow-left"></i> Back to Students</a>
</div>

<div style="display:grid;grid-template-columns:280px 1fr;gap:25px;align-items:start;">
  <!-- Profile Card -->
  <div class="card" style="text-align:center;">
    <div style="padding:30px 20px;background:linear-gradient(135deg,var(--primary),var(--primary-dark));">
      <?php if($view_student['photo']): ?>
      <img src="../<?=htmlspecialchars($view_student['photo'])?>" style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:4px solid rgba(255,255,255,.4);">
      <?php else: ?>
      <div style="width:100px;height:100px;border-radius:50%;background:rgba(255,255,255,.2);display:flex;align-items:center;justify-content:center;font-size:38px;font-weight:800;color:white;border:4px solid rgba(255,255,255,.4);margin:0 auto;"><?=strtoupper(substr($view_student['full_name'],0,1))?></div>
      <?php endif; ?>
      <h3 style="color:white;font-size:16px;font-weight:700;margin-top:12px;"><?=htmlspecialchars($view_student['full_name'])?></h3>
      <p style="color:rgba(255,255,255,.75);font-size:12px;"><?=htmlspecialchars($view_student['email'])?></p>
    </div>
    <div class="card-body" style="text-align:left;padding:15px;">
      <?php $pf=[['fas fa-mobile-alt','Mobile',$view_student['mobile']],['fas fa-venus-mars','Gender',$view_student['gender']],['fas fa-user-tag','Category',$view_student['category']],['fas fa-birthday-cake','DOB',$view_student['dob']?date('d M Y',strtotime($view_student['dob'])):'N/A'],['fas fa-map-marker-alt','Location',($view_student['city']??'').' '.($view_student['state']??'')],['fas fa-calendar','Registered',date('d M Y',strtotime($view_student['created_at']))]];
      foreach($pf as $f): ?>
      <div style="display:flex;gap:10px;align-items:center;padding:7px 0;border-bottom:1px solid #f5f5f5;font-size:12px;">
        <i class="<?=$f[0]?>" style="color:var(--primary);width:14px;"></i>
        <span style="color:var(--gray);min-width:80px;"><?=$f[1]?></span>
        <strong><?=htmlspecialchars($f[2]??'N/A')?></strong>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="card-footer" style="display:flex;flex-direction:column;gap:8px;">
      <?php if($view_student['status']==='active'): ?>
      <a href="?action=block&id=<?=$view_id?>" class="btn btn-sm btn-danger btn-block" onclick="return confirm('Block this student?')"><i class="fas fa-ban"></i> Block Account</a>
      <?php else: ?>
      <a href="?action=activate&id=<?=$view_id?>" class="btn btn-sm btn-success btn-block" onclick="return confirm('Activate this account?')"><i class="fas fa-check"></i> Activate Account</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Details Tabs -->
  <div>
    <!-- Applications -->
    <div class="card mb-3">
      <div class="card-header"><i class="fas fa-file-alt"></i> Applications (<?=$student_apps->num_rows?>)</div>
      <div class="card-body" style="padding:0;">
        <?php if($student_apps->num_rows===0): ?>
        <div style="padding:20px;text-align:center;color:var(--gray);">No applications yet.</div>
        <?php else: ?>
        <div class="table-responsive">
          <table>
            <thead><tr><th>App ID</th><th>Course</th><th>Applied</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
            <?php $bm=['Saved'=>'secondary','Payment_Pending'=>'warning','Submitted'=>'info','Under_Review'=>'primary','Accepted'=>'success','Rejected'=>'danger'];
            while($a=$student_apps->fetch_assoc()): $b=$bm[$a['status']]??'secondary'; ?>
            <tr>
              <td><strong style="color:var(--primary);font-size:11px;"><?=htmlspecialchars($a['application_id'])?></strong></td>
              <td style="font-size:12px;"><?=htmlspecialchars($a['course_name'])?></td>
              <td style="font-size:12px;"><?=date('d M Y',strtotime($a['created_at']))?></td>
              <td><span class="badge badge-<?=$b?>"><?=str_replace('_',' ',$a['status'])?></span></td>
              <td><a href="applications.php?view=<?=$a['id']?>" class="btn btn-sm btn-primary"><i class="fas fa-eye"></i></a></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Enrollments -->
    <div class="card">
      <div class="card-header"><i class="fas fa-id-badge"></i> Enrollments (<?=$student_enr->num_rows?>)</div>
      <div class="card-body" style="padding:0;">
        <?php if($student_enr->num_rows===0): ?>
        <div style="padding:20px;text-align:center;color:var(--gray);">Not enrolled in any course.</div>
        <?php else: ?>
        <div class="table-responsive">
          <table>
            <thead><tr><th>Roll No</th><th>Course</th><th>Enrolled</th><th>Batch</th><th>Status</th></tr></thead>
            <tbody>
            <?php while($e=$student_enr->fetch_assoc()): ?>
            <tr>
              <td><strong style="color:var(--primary);"><?=htmlspecialchars($e['roll_number'])?></strong></td>
              <td style="font-size:12px;"><?=htmlspecialchars($e['course_name'])?></td>
              <td style="font-size:12px;"><?=$e['enrollment_date']?date('d M Y',strtotime($e['enrollment_date'])):'N/A'?></td>
              <td><?=htmlspecialchars($e['batch']??'-')?></td>
              <td><span class="badge badge-<?=$e['status']==='active'?'success':'secondary'?>"><?=ucfirst($e['status'])?></span></td>
            </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php else: ?>
<!-- ===== STUDENTS LIST ===== -->
<div class="page-header">
  <div class="page-title"><div class="page-icon" style="background:linear-gradient(135deg,#8b0000,#c8102e);"><i class="fas fa-user-graduate"></i></div> Students Management</div>
  <span style="font-size:13px;color:var(--gray);"><?=$total?> students registered</span>
</div>

<!-- Filters -->
<div class="card mb-3">
  <div class="card-body">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
      <div class="form-group" style="flex:1;min-width:200px;margin-bottom:0;">
        <label class="form-label">Search</label>
        <input type="text" name="q" class="form-control" placeholder="Name, Mobile, Email..." value="<?=htmlspecialchars($search)?>">
      </div>
      <div class="form-group" style="min-width:140px;margin-bottom:0;">
        <label class="form-label">Category</label>
        <select name="cat" class="form-control">
          <option value="">All</option>
          <?php foreach(['General','OBC','SC','ST','EWS'] as $cat): ?>
          <option <?=$category===$cat?'selected':''?>><?=$cat?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="min-width:140px;margin-bottom:0;">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
          <option value="">All</option>
          <?php foreach(['active','inactive','blocked'] as $st): ?>
          <option <?=$status===$st?'selected':''?>><?=$st?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="margin-bottom:0;display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
        <a href="students.php" class="btn btn-sm" style="background:#f0f0f0;color:var(--dark);display:flex;align-items:center;"><i class="fas fa-times"></i></a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="table-responsive">
    <table>
      <thead><tr><th>#</th><th>Name</th><th>Mobile</th><th>Email</th><th>Category</th><th>Gender</th><th>Registered</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if($total===0): ?>
      <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--gray);">No students found.</td></tr>
      <?php else: $i=1; while($s=$students->fetch_assoc()): ?>
      <tr>
        <td><?=$i++?></td>
        <td>
          <div style="display:flex;align-items:center;gap:8px;">
            <?php if($s['photo']): ?>
            <img src="../<?=htmlspecialchars($s['photo'])?>" style="width:34px;height:34px;border-radius:50%;object-fit:cover;border:2px solid var(--border);">
            <?php else: ?>
            <div style="width:34px;height:34px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;"><?=strtoupper(substr($s['full_name'],0,1))?></div>
            <?php endif; ?>
            <div>
              <strong style="font-size:13px;"><?=htmlspecialchars($s['full_name'])?></strong><br>
              <small style="color:var(--gray);font-size:11px;"><?=htmlspecialchars($s['city']??'').''.($s['state']??'')?></small>
            </div>
          </div>
        </td>
        <td><?=htmlspecialchars($s['mobile'])?></td>
        <td style="font-size:12px;"><?=htmlspecialchars($s['email'])?></td>
        <td><span class="badge badge-primary"><?=$s['category']?></span></td>
        <td><?=$s['gender']??'-'?></td>
        <td style="font-size:12px;"><?=date('d M Y',strtotime($s['created_at']))?></td>
        <td>
          <span class="badge badge-<?=$s['status']==='active'?'success':($s['status']==='blocked'?'danger':'secondary')?>"><?=ucfirst($s['status'])?></span>
        </td>
        <td style="white-space:nowrap;">
          <a href="?view=<?=$s['id']?>" class="btn btn-sm btn-primary" title="View"><i class="fas fa-eye"></i></a>
          <?php if($s['status']==='active'): ?>
          <a href="?action=block&id=<?=$s['id']?>" class="btn btn-sm btn-danger" title="Block" onclick="return confirm('Block this student?')"><i class="fas fa-ban"></i></a>
          <?php else: ?>
          <a href="?action=activate&id=<?=$s['id']?>" class="btn btn-sm btn-success" title="Activate"><i class="fas fa-check"></i></a>
          <?php endif; ?>
        </td>
      </tr>
      <?php endwhile; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>
</main>
</div>
<footer class="footer" style="background:#1a0030;"><strong>METI Admin</strong> — Cochin Shipyard Limited | © <?=date('Y')?></footer>
<script>document.getElementById('mobileMenuBtn')?.addEventListener('click',()=>document.getElementById('sidebar')?.classList.toggle('open'));</script>
</body>
</html>
