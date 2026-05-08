<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }
require_once '../includes/db.php';

$msg = $err = '';

// Handle enroll / update / delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'enroll') {
        $student_id = (int)$_POST['student_id'];
        $course_id  = (int)$_POST['course_id'];
        $app_id     = (int)$_POST['application_id'];
        $batch      = sanitize($conn, $_POST['batch']);
        $roll       = 'METI/' . date('Y') . '/' . str_pad(rand(1,9999),4,'0',STR_PAD_LEFT);
        $stmt = $conn->prepare("INSERT INTO enrollments (student_id,course_id,application_id,roll_number,enrollment_date,batch,status) VALUES (?,?,?,?,CURDATE(),?,'active')");
        $stmt->bind_param("iiiss", $student_id, $course_id, $app_id, $roll, $batch);
        if ($stmt->execute()) {
            $conn->query("UPDATE applications SET status='Accepted' WHERE id=$app_id");
            $conn->query("INSERT INTO notifications (student_id,title,message,type) VALUES ($student_id,'Enrollment Confirmed','You have been enrolled. Roll No: $roll. Welcome to METI!','success')");
            $msg = "Student enrolled successfully. Roll No: <strong>$roll</strong>";
        } else { $err = 'Enrollment failed: ' . $conn->error; }
    } elseif ($_POST['action'] === 'update_status') {
        $enr_id = (int)$_POST['enr_id'];
        $status = sanitize($conn, $_POST['status']);
        $conn->query("UPDATE enrollments SET status='$status' WHERE id=$enr_id");
        $msg = 'Enrollment status updated.';
    }
}

if (isset($_GET['action']) && $_GET['action'] === 'delete') {
    $id = (int)$_GET['id'];
    $conn->query("DELETE FROM enrollments WHERE id=$id");
    $msg = 'Enrollment removed.';
}

// Filters
$search    = isset($_GET['q'])      ? sanitize($conn,$_GET['q'])      : '';
$status_f  = isset($_GET['status']) ? sanitize($conn,$_GET['status']) : '';
$course_f  = isset($_GET['course']) ? (int)$_GET['course']            : 0;

$where = "WHERE 1=1";
if ($search)   $where .= " AND (s.full_name LIKE '%$search%' OR e.roll_number LIKE '%$search%' OR s.mobile LIKE '%$search%')";
if ($status_f) $where .= " AND e.status='$status_f'";
if ($course_f) $where .= " AND e.course_id=$course_f";

$enrollments = $conn->query("SELECT e.*,s.full_name,s.mobile,s.email,s.photo,c.course_name,c.course_code FROM enrollments e JOIN students s ON e.student_id=s.id JOIN courses c ON e.course_id=c.id $where ORDER BY e.created_at DESC");

// Get accepted-but-not-enrolled applications for quick enroll
$pending_enroll = $conn->query("SELECT a.*,s.full_name,s.mobile,c.course_name FROM applications a JOIN students s ON a.student_id=s.id JOIN courses c ON a.course_id=c.id WHERE a.status='Accepted' AND a.id NOT IN (SELECT application_id FROM enrollments WHERE application_id IS NOT NULL) ORDER BY a.reviewed_at DESC LIMIT 20");

$courses_list = $conn->query("SELECT id,course_name,course_code FROM courses WHERE status='active' ORDER BY course_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Enrollments - METI Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include 'partials/admin_layout_start.php'; ?>
<main class="portal-content">

<?php if($msg): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?=$msg?> <button class="close-btn" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>
<?php if($err): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?=$err?> <button class="close-btn" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>

<div class="page-header">
  <div class="page-title"><div class="page-icon" style="background:linear-gradient(135deg,#8b0000,#c8102e);"><i class="fas fa-id-badge"></i></div> Enrollment Management</div>
  <button class="btn btn-accent btn-sm" onclick="document.getElementById('enrollModal').classList.add('open')"><i class="fas fa-plus"></i> Enroll Student</button>
</div>

<!-- Stats -->
<?php
$total_enr    = $conn->query("SELECT COUNT(*) as c FROM enrollments")->fetch_assoc()['c'];
$active_enr   = $conn->query("SELECT COUNT(*) as c FROM enrollments WHERE status='active'")->fetch_assoc()['c'];
$completed_enr= $conn->query("SELECT COUNT(*) as c FROM enrollments WHERE status='completed'")->fetch_assoc()['c'];
$pending_enr  = $pending_enroll->num_rows;
?>
<div class="stats-grid mb-3">
  <div class="stat-card"><div class="stat-icon"><i class="fas fa-users"></i></div><div class="stat-info"><h3><?=$total_enr?></h3><p>Total Enrollments</p></div></div>
  <div class="stat-card success"><div class="stat-icon"><i class="fas fa-check-circle"></i></div><div class="stat-info"><h3><?=$active_enr?></h3><p>Active</p></div></div>
  <div class="stat-card info"><div class="stat-icon"><i class="fas fa-graduation-cap"></i></div><div class="stat-info"><h3><?=$completed_enr?></h3><p>Completed</p></div></div>
  <div class="stat-card warning"><div class="stat-icon"><i class="fas fa-clock"></i></div><div class="stat-info"><h3><?=$pending_enr?></h3><p>Pending Enrollment</p></div></div>
</div>

<!-- Pending Enrollment Alert -->
<?php if($pending_enr > 0):
  $pending_enroll->data_seek(0); ?>
<div class="card mb-3">
  <div class="card-header" style="background:linear-gradient(135deg,#f5a623,#e6951f);"><i class="fas fa-clock"></i> Accepted Applications Awaiting Enrollment (<?=$pending_enr?>)</div>
  <div class="card-body" style="padding:0;">
    <div class="table-responsive">
      <table>
        <thead><tr><th>App ID</th><th>Student</th><th>Mobile</th><th>Course</th><th>Accepted On</th><th>Action</th></tr></thead>
        <tbody>
        <?php while($pa=$pending_enroll->fetch_assoc()): ?>
        <tr>
          <td><strong style="color:var(--primary);font-size:11px;"><?=htmlspecialchars($pa['application_id'])?></strong></td>
          <td><strong><?=htmlspecialchars($pa['full_name'])?></strong></td>
          <td><?=htmlspecialchars($pa['mobile'])?></td>
          <td style="font-size:12px;"><?=htmlspecialchars($pa['course_name'])?></td>
          <td style="font-size:12px;"><?=$pa['reviewed_at']?date('d M Y',strtotime($pa['reviewed_at'])):'N/A'?></td>
          <td>
            <button class="btn btn-sm btn-success" onclick="quickEnroll(<?=$pa['student_id']?>,<?=$pa['course_id']?>,<?=$pa['id']?>,'<?=addslashes($pa['full_name'])?>','<?=addslashes($pa['course_name'])?>')">
              <i class="fas fa-id-badge"></i> Enroll Now
            </button>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Filters -->
<div class="card mb-3">
  <div class="card-body">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
      <div class="form-group" style="flex:1;min-width:200px;margin-bottom:0;">
        <label class="form-label">Search</label>
        <input type="text" name="q" class="form-control" placeholder="Name, Roll No, Mobile..." value="<?=htmlspecialchars($search)?>">
      </div>
      <div class="form-group" style="min-width:160px;margin-bottom:0;">
        <label class="form-label">Course</label>
        <select name="course" class="form-control">
          <option value="0">All Courses</option>
          <?php $courses_list->data_seek(0); while($c=$courses_list->fetch_assoc()): ?>
          <option value="<?=$c['id']?>" <?=$course_f===$c['id']?'selected':''?>><?=htmlspecialchars($c['course_code'])?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group" style="min-width:140px;margin-bottom:0;">
        <label class="form-label">Status</label>
        <select name="status" class="form-control">
          <option value="">All</option>
          <?php foreach(['active','completed','dropped','suspended'] as $st): ?>
          <option <?=$status_f===$st?'selected':''?>><?=$st?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="margin-bottom:0;display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
        <a href="enrollments.php" class="btn btn-sm" style="background:#f0f0f0;color:var(--dark);display:flex;align-items:center;"><i class="fas fa-times"></i></a>
      </div>
    </form>
  </div>
</div>

<!-- Enrollments Table -->
<div class="card">
  <div class="card-header" style="justify-content:space-between;">
    <span><i class="fas fa-list"></i> Enrolled Students (<?=$enrollments->num_rows?>)</span>
  </div>
  <div class="table-responsive">
    <table>
      <thead><tr><th>#</th><th>Student</th><th>Roll No</th><th>Course</th><th>Enrolled</th><th>Batch</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if($enrollments->num_rows===0): ?>
      <tr><td colspan="8" style="text-align:center;padding:40px;color:var(--gray);">No enrollments found.</td></tr>
      <?php else: $i=1; while($e=$enrollments->fetch_assoc()): ?>
      <tr>
        <td><?=$i++?></td>
        <td>
          <div style="display:flex;align-items:center;gap:8px;">
            <?php if($e['photo']): ?>
            <img src="../<?=htmlspecialchars($e['photo'])?>" style="width:32px;height:32px;border-radius:50%;object-fit:cover;">
            <?php else: ?>
            <div style="width:32px;height:32px;border-radius:50%;background:var(--primary);color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;flex-shrink:0;"><?=strtoupper(substr($e['full_name'],0,1))?></div>
            <?php endif; ?>
            <div>
              <strong style="font-size:13px;"><?=htmlspecialchars($e['full_name'])?></strong><br>
              <small style="color:var(--gray);font-size:11px;"><?=htmlspecialchars($e['mobile'])?></small>
            </div>
          </div>
        </td>
        <td><strong style="color:var(--primary);"><?=htmlspecialchars($e['roll_number'])?></strong></td>
        <td style="font-size:12px;"><?=htmlspecialchars($e['course_name'])?><br><small style="color:var(--gray);"><?=htmlspecialchars($e['course_code'])?></small></td>
        <td style="font-size:12px;"><?=$e['enrollment_date']?date('d M Y',strtotime($e['enrollment_date'])):'N/A'?></td>
        <td><?=htmlspecialchars($e['batch']??'-')?></td>
        <td>
          <span class="badge badge-<?=$e['status']==='active'?'success':($e['status']==='completed'?'info':($e['status']==='dropped'?'danger':'warning'))?>"><?=ucfirst($e['status'])?></span>
        </td>
        <td style="white-space:nowrap;">
          <button class="btn btn-sm btn-primary" onclick="editStatus(<?=$e['id']?>,'<?=$e['status']?>')" title="Update Status"><i class="fas fa-edit"></i></button>
          <a href="students.php?view=<?=$e['student_id']?>" class="btn btn-sm btn-accent" title="View Student"><i class="fas fa-user"></i></a>
          <a href="?action=delete&id=<?=$e['id']?>" class="btn btn-sm btn-danger" title="Remove" onclick="return confirm('Remove this enrollment?')"><i class="fas fa-trash"></i></a>
        </td>
      </tr>
      <?php endwhile; endif; ?>
      </tbody>
    </table>
  </div>
</div>
</main>
</div>

<!-- Manual Enroll Modal -->
<div class="modal-overlay" id="enrollModal">
  <div class="modal" style="max-width:520px;">
    <div class="modal-header">
      <h3><i class="fas fa-id-badge"></i> Enroll Student</h3>
      <button class="modal-close" onclick="document.getElementById('enrollModal').classList.remove('open')">×</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="enroll">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Select Student <span class="required">*</span></label>
          <select name="student_id" id="enrollStudentId" class="form-control" required>
            <option value="">-- Select Student --</option>
            <?php $stu_list=$conn->query("SELECT id,full_name,mobile FROM students WHERE status='active' ORDER BY full_name");
            while($s=$stu_list->fetch_assoc()): ?>
            <option value="<?=$s['id']?>"><?=htmlspecialchars($s['full_name'])?> (<?=htmlspecialchars($s['mobile'])?>)</option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Select Course <span class="required">*</span></label>
          <select name="course_id" id="enrollCourseId" class="form-control" required>
            <option value="">-- Select Course --</option>
            <?php $courses_list->data_seek(0); while($c=$courses_list->fetch_assoc()): ?>
            <option value="<?=$c['id']?>"><?=htmlspecialchars($c['course_name'])?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Application ID (optional)</label>
          <select name="application_id" id="enrollAppId" class="form-control">
            <option value="0">None / Direct Enrollment</option>
            <?php $app_list=$conn->query("SELECT id,application_id,course_id FROM applications WHERE status='Accepted' ORDER BY application_id");
            while($a=$app_list->fetch_assoc()): ?>
            <option value="<?=$a['id']?>" data-course="<?=$a['course_id']?>"><?=htmlspecialchars($a['application_id'])?></option>
            <?php endwhile; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Batch (e.g. 2024-A)</label>
          <input type="text" name="batch" class="form-control" placeholder="e.g. 2024-Batch-A" value="<?=date('Y').'-A'?>">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm" style="background:#f0f0f0;" onclick="document.getElementById('enrollModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-success btn-sm"><i class="fas fa-id-badge"></i> Enroll Student</button>
      </div>
    </form>
  </div>
</div>

<!-- Edit Status Modal -->
<div class="modal-overlay" id="statusModal">
  <div class="modal" style="max-width:400px;">
    <div class="modal-header">
      <h3><i class="fas fa-edit"></i> Update Enrollment Status</h3>
      <button class="modal-close" onclick="document.getElementById('statusModal').classList.remove('open')">×</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="update_status">
      <input type="hidden" name="enr_id" id="statusEnrId">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Status</label>
          <select name="status" id="statusSelect" class="form-control" required>
            <option value="active">Active</option>
            <option value="completed">Completed</option>
            <option value="dropped">Dropped</option>
            <option value="suspended">Suspended</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm" style="background:#f0f0f0;" onclick="document.getElementById('statusModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-save"></i> Update Status</button>
      </div>
    </form>
  </div>
</div>

<footer class="footer" style="background:#1a0030;"><strong>METI Admin</strong> — Cochin Shipyard Limited | © <?=date('Y')?></footer>
<script>
document.getElementById('mobileMenuBtn')?.addEventListener('click',()=>document.getElementById('sidebar')?.classList.toggle('open'));
document.querySelectorAll('.modal-overlay').forEach(el=>el.addEventListener('click',e=>{if(e.target===el)el.classList.remove('open');}));

function quickEnroll(sid,cid,aid,name,course){
  document.getElementById('enrollStudentId').value=sid;
  document.getElementById('enrollCourseId').value=cid;
  document.getElementById('enrollAppId').value=aid;
  document.getElementById('enrollModal').classList.add('open');
}
function editStatus(id,currentStatus){
  document.getElementById('statusEnrId').value=id;
  document.getElementById('statusSelect').value=currentStatus;
  document.getElementById('statusModal').classList.add('open');
}
</script>
</body>
</html>
