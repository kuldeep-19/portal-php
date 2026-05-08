<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }
require_once '../includes/db.php';

$msg = $err = '';

// Handle add/edit/delete course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $course_name  = sanitize($conn, $_POST['course_name']);
    $course_code  = sanitize($conn, $_POST['course_code']);
    $duration     = sanitize($conn, $_POST['duration']);
    $total_seats  = (int)$_POST['total_seats'];
    $avail_seats  = (int)$_POST['available_seats'];
    $fees         = (float)$_POST['fees'];
    $description  = sanitize($conn, $_POST['description']);
    $eligibility  = sanitize($conn, $_POST['eligibility']);
    $reg_start    = sanitize($conn, $_POST['reg_start_date']);
    $reg_end      = sanitize($conn, $_POST['reg_end_date']);
    $course_start = sanitize($conn, $_POST['course_start_date']);
    $status       = sanitize($conn, $_POST['status']);

    if ($_POST['action'] === 'add') {
        $stmt = $conn->prepare("INSERT INTO courses (course_code,course_name,duration,total_seats,available_seats,fees,description,eligibility,reg_start_date,reg_end_date,course_start_date,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("sssiiidsssss", $course_code,$course_name,$duration,$total_seats,$avail_seats,$fees,$description,$eligibility,$reg_start,$reg_end,$course_start,$status);
        if ($stmt->execute()) $msg = 'Course added successfully.';
        else $err = 'Error: ' . $conn->error;
    } elseif ($_POST['action'] === 'edit') {
        $id = (int)$_POST['course_id'];
        $stmt = $conn->prepare("UPDATE courses SET course_code=?,course_name=?,duration=?,total_seats=?,available_seats=?,fees=?,description=?,eligibility=?,reg_start_date=?,reg_end_date=?,course_start_date=?,status=? WHERE id=?");
        $stmt->bind_param("sssiiidsssssi", $course_code,$course_name,$duration,$total_seats,$avail_seats,$fees,$description,$eligibility,$reg_start,$reg_end,$course_start,$status,$id);
        if ($stmt->execute()) $msg = 'Course updated successfully.';
        else $err = 'Error: ' . $conn->error;
    }
}

if (isset($_GET['action']) && $_GET['action']==='delete') {
    $id = (int)$_GET['id'];
    $conn->query("UPDATE courses SET status='inactive' WHERE id=$id");
    $msg = 'Course deactivated.';
}

$courses = $conn->query("SELECT c.*, (SELECT COUNT(*) FROM enrollments e WHERE e.course_id=c.id AND e.status='active') as enrolled FROM courses ORDER BY created_at DESC");

// Get course for edit
$edit_course = null;
if (isset($_GET['edit'])) {
    $edit_course = $conn->query("SELECT * FROM courses WHERE id=".(int)$_GET['edit'])->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Courses - METI Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include 'partials/admin_layout_start.php'; ?>
<main class="portal-content">
<?php if($msg): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?=$msg?><button class="close-btn" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>
<?php if($err): ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?=$err?><button class="close-btn" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>

<div class="page-header">
  <div class="page-title"><div class="page-icon" style="background:linear-gradient(135deg,#8b0000,#c8102e);"><i class="fas fa-book"></i></div> Course Management</div>
  <button class="btn btn-accent btn-sm" onclick="document.getElementById('courseModal').classList.add('open')"><i class="fas fa-plus"></i> Add Course</button>
</div>

<div class="card">
  <div class="table-responsive">
    <table>
      <thead><tr><th>#</th><th>Course Name</th><th>Code</th><th>Duration</th><th>Seats</th><th>Enrolled</th><th>Fee</th><th>Reg. Ends</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php $i=1; while($c=$courses->fetch_assoc()): ?>
      <tr>
        <td><?=$i++?></td>
        <td>
          <strong><?=htmlspecialchars($c['course_name'])?></strong><br>
          <small style="color:var(--gray);font-size:11px;"><?=htmlspecialchars($c['description']?substr($c['description'],0,60).'...':'')?></small>
        </td>
        <td><span class="badge badge-primary"><?=htmlspecialchars($c['course_code'])?></span></td>
        <td><?=htmlspecialchars($c['duration'])?></td>
        <td>
          <span style="color:var(--success);font-weight:700;"><?=$c['available_seats']?></span> / <?=$c['total_seats']?>
          <div class="seats-bar" style="width:80px;margin-top:4px;">
            <div class="seats-bar-fill" style="width:<?=$c['total_seats']>0?round($c['available_seats']/$c['total_seats']*100):0?>%;"></div>
          </div>
        </td>
        <td><strong><?=$c['enrolled']?></strong></td>
        <td><strong>₹<?=number_format($c['fees'],0)?></strong></td>
        <td style="font-size:12px;"><?=$c['reg_end_date']?date('d M Y',strtotime($c['reg_end_date'])):'N/A'?></td>
        <td><span class="badge badge-<?=$c['status']==='active'?'success':($c['status']==='closed'?'danger':'secondary')?>"><?=ucfirst($c['status'])?></span></td>
        <td style="white-space:nowrap;">
          <button class="btn btn-sm btn-primary" onclick='editCourse(<?=json_encode($c)?>)' title="Edit"><i class="fas fa-edit"></i></button>
          <a href="?action=delete&id=<?=$c['id']?>" class="btn btn-sm btn-danger" title="Deactivate" onclick="return confirm('Deactivate this course?')"><i class="fas fa-ban"></i></a>
        </td>
      </tr>
      <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>
</main>
</div>

<!-- Add/Edit Course Modal -->
<div class="modal-overlay" id="courseModal">
  <div class="modal" style="max-width:700px;max-height:90vh;overflow-y:auto;">
    <div class="modal-header">
      <h3 id="modalTitle"><i class="fas fa-book"></i> Add Course</h3>
      <button class="modal-close" onclick="closeCourseModal()">×</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" id="courseAction" value="add">
      <input type="hidden" name="course_id" id="courseId">
      <div class="modal-body">
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Course Name <span class="required">*</span></label>
            <input type="text" name="course_name" id="fCourseName" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label">Course Code <span class="required">*</span></label>
            <input type="text" name="course_code" id="fCourseCode" class="form-control" placeholder="e.g. METI-GP-2024" required>
          </div>
          <div class="form-group">
            <label class="form-label">Duration</label>
            <input type="text" name="duration" id="fDuration" class="form-control" placeholder="e.g. 6 Months">
          </div>
          <div class="form-group">
            <label class="form-label">Total Seats</label>
            <input type="number" name="total_seats" id="fTotalSeats" class="form-control" value="30" min="1">
          </div>
          <div class="form-group">
            <label class="form-label">Available Seats</label>
            <input type="number" name="available_seats" id="fAvailSeats" class="form-control" value="30" min="0">
          </div>
          <div class="form-group">
            <label class="form-label">Course Fee (₹) <span class="required">*</span></label>
            <input type="number" name="fees" id="fFees" class="form-control" step="0.01" min="0" required>
          </div>
          <div class="form-group">
            <label class="form-label">Registration Start</label>
            <input type="date" name="reg_start_date" id="fRegStart" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">Registration End</label>
            <input type="date" name="reg_end_date" id="fRegEnd" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">Course Start Date</label>
            <input type="date" name="course_start_date" id="fCourseStart" class="form-control">
          </div>
          <div class="form-group">
            <label class="form-label">Status</label>
            <select name="status" id="fStatus" class="form-control">
              <option value="active">Active</option>
              <option value="inactive">Inactive</option>
              <option value="closed">Closed</option>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" id="fDesc" class="form-control" rows="3"></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Eligibility Criteria</label>
          <textarea name="eligibility" id="fElig" class="form-control" rows="2"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm" style="background:#f0f0f0;" onclick="closeCourseModal()">Cancel</button>
        <button type="submit" class="btn btn-primary btn-sm" id="saveBtn"><i class="fas fa-save"></i> Save Course</button>
      </div>
    </form>
  </div>
</div>

<footer class="footer" style="background:#1a0030;"><strong>METI Admin</strong> | © <?=date('Y')?></footer>
<script>
document.getElementById('mobileMenuBtn')?.addEventListener('click',()=>document.getElementById('sidebar')?.classList.toggle('open'));
document.querySelectorAll('.modal-overlay').forEach(el=>el.addEventListener('click',e=>{if(e.target===el)el.classList.remove('open');}));

function closeCourseModal(){
  document.getElementById('courseModal').classList.remove('open');
  document.getElementById('courseAction').value='add';
  document.getElementById('courseId').value='';
  document.getElementById('modalTitle').innerHTML='<i class="fas fa-book"></i> Add Course';
  document.getElementById('saveBtn').innerHTML='<i class="fas fa-save"></i> Save Course';
}

function editCourse(c){
  document.getElementById('courseAction').value='edit';
  document.getElementById('courseId').value=c.id;
  document.getElementById('fCourseName').value=c.course_name||'';
  document.getElementById('fCourseCode').value=c.course_code||'';
  document.getElementById('fDuration').value=c.duration||'';
  document.getElementById('fTotalSeats').value=c.total_seats||30;
  document.getElementById('fAvailSeats').value=c.available_seats||30;
  document.getElementById('fFees').value=c.fees||0;
  document.getElementById('fRegStart').value=c.reg_start_date||'';
  document.getElementById('fRegEnd').value=c.reg_end_date||'';
  document.getElementById('fCourseStart').value=c.course_start_date||'';
  document.getElementById('fStatus').value=c.status||'active';
  document.getElementById('fDesc').value=c.description||'';
  document.getElementById('fElig').value=c.eligibility||'';
  document.getElementById('modalTitle').innerHTML='<i class="fas fa-edit"></i> Edit Course';
  document.getElementById('saveBtn').innerHTML='<i class="fas fa-save"></i> Update Course';
  document.getElementById('courseModal').classList.add('open');
}
</script>
</body>
</html>
