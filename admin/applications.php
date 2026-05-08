<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }
require_once '../includes/db.php';

// Handle actions
$msg = $err = '';
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    if ($_GET['action'] === 'accept') {
        $conn->query("UPDATE applications SET status='Accepted', reviewed_at=NOW() WHERE id=$id");
        // Enroll student
        $app = $conn->query("SELECT * FROM applications WHERE id=$id")->fetch_assoc();
        if ($app) {
            $roll = 'METI/' . date('Y') . '/' . str_pad(rand(1,9999),4,'0',STR_PAD_LEFT);
            $stmt = $conn->prepare("INSERT IGNORE INTO enrollments (student_id,course_id,application_id,roll_number,enrollment_date,status) VALUES (?,?,?,?,CURDATE(),'active')");
            $stmt->bind_param("iiis",$app['student_id'],$app['course_id'],$app['id'],$roll);
            $stmt->execute();
            // Add notification
            $conn->query("INSERT INTO notifications (student_id,title,message,type) VALUES ({$app['student_id']},'Application Accepted','Congratulations! Your application has been accepted. Roll No: $roll','success')");
        }
        $msg = 'Application accepted & student enrolled successfully.';
    } elseif ($_GET['action'] === 'reject') {
        $reason = sanitize($conn, $_GET['reason'] ?? 'Does not meet eligibility criteria.');
        $conn->query("UPDATE applications SET status='Rejected', rejection_reason='$reason', reviewed_at=NOW() WHERE id=$id");
        $app = $conn->query("SELECT student_id FROM applications WHERE id=$id")->fetch_assoc();
        if ($app) $conn->query("INSERT INTO notifications (student_id,title,message,type) VALUES ({$app['student_id']},'Application Rejected','Unfortunately your application has been rejected. Reason: $reason','danger')");
        $msg = 'Application rejected.';
    } elseif ($_GET['action'] === 'review') {
        $conn->query("UPDATE applications SET status='Under_Review' WHERE id=$id");
        $msg = 'Marked as Under Review.';
    } elseif ($_GET['action'] === 'delete') {
        $conn->query("DELETE FROM applications WHERE id=$id");
        $msg = 'Application deleted.';
    }
}

// Filters
$status_filter = isset($_GET['status']) ? sanitize($conn,$_GET['status']) : '';
$search        = isset($_GET['q'])      ? sanitize($conn,$_GET['q'])      : '';
$view_id       = isset($_GET['view'])   ? (int)$_GET['view']              : 0;

// Build query
$where = "WHERE 1=1";
if ($status_filter) $where .= " AND a.status='$status_filter'";
if ($search)        $where .= " AND (s.full_name LIKE '%$search%' OR a.application_id LIKE '%$search%' OR s.mobile LIKE '%$search%')";

$apps = $conn->query("SELECT a.*,s.full_name,s.mobile,s.email,s.category,s.gender,c.course_name,c.course_code FROM applications a JOIN students s ON a.student_id=s.id JOIN courses c ON a.course_id=c.id $where ORDER BY a.created_at DESC");
$total_count = $apps->num_rows;

// View single
$view_app = null;
if ($view_id) {
    $view_app = $conn->query("SELECT a.*,s.*,c.course_name,c.course_code,c.fees FROM applications a JOIN students s ON a.student_id=s.id JOIN courses c ON a.course_id=c.id WHERE a.id=$view_id")->fetch_assoc();
    $docs = $conn->query("SELECT * FROM application_documents WHERE application_id=$view_id");
}

$badge_map = ['Saved'=>'secondary','Payment_Pending'=>'warning','Submitted'=>'info','Under_Review'=>'primary','Accepted'=>'success','Rejected'=>'danger','Withheld'=>'warning'];

include 'partials/header.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Applications - METI Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include 'partials/admin_layout_start.php'; ?>

<main class="portal-content">
<?php if($msg): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?=$msg?><button class="close-btn" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>

<?php if ($view_app): ?>
<!-- ---- VIEW SINGLE APPLICATION ---- -->
<div class="page-header">
  <div class="page-title"><div class="page-icon" style="background:linear-gradient(135deg,#8b0000,#c8102e);"><i class="fas fa-file-alt"></i></div> Application Detail</div>
  <a href="applications.php" class="btn btn-sm" style="background:#f0f0f0;color:var(--dark);"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
  <!-- Student Info -->
  <div class="card">
    <div class="card-header"><i class="fas fa-user"></i> Student Information</div>
    <div class="card-body">
      <?php $fields=[['Name',$view_app['full_name']],['Mobile',$view_app['mobile']],['Email',$view_app['email']],['DOB',$view_app['dob']?date('d M Y',strtotime($view_app['dob'])):'N/A'],['Gender',$view_app['gender']],['Category',$view_app['category']],['Nationality',$view_app['nationality']],['Address',($view_app['address']??'').' '.($view_app['city']??'').' '.($view_app['state']??'')]];
      foreach($fields as $f): ?>
      <div style="display:flex;gap:10px;padding:8px 0;border-bottom:1px solid #f5f5f5;font-size:13px;">
        <span style="color:var(--gray);min-width:100px;"><?=$f[0]?></span>
        <strong><?=htmlspecialchars($f[1]??'N/A')?></strong>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <!-- Application Info -->
  <div class="card">
    <div class="card-header"><i class="fas fa-file-alt"></i> Application Info</div>
    <div class="card-body">
      <?php $afields=[['Application ID',$view_app['application_id']],['Course',$view_app['course_name']],['Code',$view_app['course_code']],['Status',str_replace('_',' ',$view_app['status'])],['Fee Calculated','₹'.number_format($view_app['calculated_fee']??0,2)],['Fee Waiver',str_replace('_',' ',$view_app['fee_waiver']??'None')],['Father Name',$view_app['father_name']??'N/A'],['Sponsor',$view_app['sponsorship_type']??'Self'],['Applied On',date('d M Y H:i',strtotime($view_app['created_at']))]];
      foreach($afields as $f): ?>
      <div style="display:flex;gap:10px;padding:8px 0;border-bottom:1px solid #f5f5f5;font-size:13px;">
        <span style="color:var(--gray);min-width:120px;"><?=$f[0]?></span>
        <strong><?=htmlspecialchars($f[1]??'N/A')?></strong>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<!-- Education -->
<div class="card mb-3">
  <div class="card-header"><i class="fas fa-graduation-cap"></i> Educational Qualifications</div>
  <div class="card-body">
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;">
      <div>
        <h4 style="color:var(--primary);font-size:13px;margin-bottom:10px;">10th Standard</h4>
        <p style="font-size:13px;"><strong>Board:</strong> <?=htmlspecialchars($view_app['tenth_board']??'N/A')?><br>
        <strong>Year:</strong> <?=htmlspecialchars($view_app['tenth_year']??'N/A')?><br>
        <strong>Score:</strong> <?=$view_app['tenth_percentage']??'N/A'?>%</p>
      </div>
      <div>
        <h4 style="color:var(--primary);font-size:13px;margin-bottom:10px;">12th Standard</h4>
        <p style="font-size:13px;"><strong>Board:</strong> <?=htmlspecialchars($view_app['twelfth_board']??'N/A')?><br>
        <strong>Year:</strong> <?=htmlspecialchars($view_app['twelfth_year']??'N/A')?><br>
        <strong>Score:</strong> <?=$view_app['twelfth_percentage']??'N/A'?>%</p>
      </div>
      <div>
        <h4 style="color:var(--primary);font-size:13px;margin-bottom:10px;">Degree / Diploma</h4>
        <p style="font-size:13px;"><strong>College:</strong> <?=htmlspecialchars($view_app['degree_college']??'N/A')?><br>
        <strong>Year:</strong> <?=htmlspecialchars($view_app['degree_year']??'N/A')?><br>
        <strong>Score:</strong> <?=$view_app['degree_percentage']??'N/A'?>%</p>
      </div>
    </div>
  </div>
</div>

<!-- Documents -->
<div class="card mb-3">
  <div class="card-header"><i class="fas fa-paperclip"></i> Uploaded Documents</div>
  <div class="card-body">
    <?php if($docs && $docs->num_rows > 0): ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:15px;">
      <?php while($doc=$docs->fetch_assoc()): ?>
      <div style="background:#f8f9fa;border-radius:8px;padding:15px;border:1px solid var(--border);">
        <div style="font-size:12px;font-weight:700;color:var(--primary);margin-bottom:8px;text-transform:capitalize;"><?=str_replace('_',' ',$doc['doc_type'])?></div>
        <div style="font-size:11px;color:var(--gray);margin-bottom:8px;"><?=htmlspecialchars($doc['file_name'])?></div>
        <a href="../<?=htmlspecialchars($doc['file_path'])?>" target="_blank" class="btn btn-sm btn-primary"><i class="fas fa-eye"></i> View</a>
      </div>
      <?php endwhile; ?>
    </div>
    <?php else: ?><p style="color:var(--gray);font-size:13px;">No documents uploaded.</p><?php endif; ?>
  </div>
</div>

<!-- Action Buttons -->
<div class="card">
  <div class="card-body" style="display:flex;gap:12px;flex-wrap:wrap;">
    <?php if(in_array($view_app['status'],['Submitted'])): ?>
    <a href="?action=review&id=<?=$view_id?>" class="btn btn-primary"><i class="fas fa-eye"></i> Mark Under Review</a>
    <?php endif; ?>
    <?php if(in_array($view_app['status'],['Submitted','Under_Review'])): ?>
    <a href="?action=accept&id=<?=$view_id?>" class="btn btn-success" onclick="return confirm('Accept this application and enroll student?')"><i class="fas fa-check-circle"></i> Accept & Enroll</a>
    <button class="btn btn-danger" onclick="rejectApp(<?=$view_id?>)"><i class="fas fa-times-circle"></i> Reject Application</button>
    <?php endif; ?>
    <?php if($view_app['status']==='Accepted'): ?>
    <div class="alert alert-success" style="margin:0;flex:1;"><i class="fas fa-check-circle"></i> Application <strong>Accepted</strong>. Student has been enrolled.</div>
    <?php elseif($view_app['status']==='Rejected'): ?>
    <div class="alert alert-danger" style="margin:0;flex:1;"><i class="fas fa-times-circle"></i> Application <strong>Rejected</strong>. Reason: <?=htmlspecialchars($view_app['rejection_reason']??'')?></div>
    <?php endif; ?>
    <a href="applications.php" class="btn btn-sm" style="background:#f0f0f0;color:var(--dark);margin-left:auto;"><i class="fas fa-arrow-left"></i> Back to List</a>
  </div>
</div>

<?php else: ?>
<!-- ---- LIST ALL APPLICATIONS ---- -->
<div class="page-header">
  <div class="page-title"><div class="page-icon" style="background:linear-gradient(135deg,#8b0000,#c8102e);"><i class="fas fa-file-alt"></i></div> Applications Management</div>
  <span style="font-size:13px;color:var(--gray);"><?=$total_count?> total records</span>
</div>

<!-- Filters -->
<div class="card mb-3">
  <div class="card-body">
    <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
      <div class="form-group" style="flex:1;min-width:200px;margin-bottom:0;">
        <label class="form-label">Search</label>
        <input type="text" name="q" class="form-control" placeholder="Name, App ID, Mobile..." value="<?=htmlspecialchars($search)?>">
      </div>
      <div class="form-group" style="min-width:180px;margin-bottom:0;">
        <label class="form-label">Status Filter</label>
        <select name="status" class="form-control">
          <option value="">All Statuses</option>
          <?php foreach(['Saved','Payment_Pending','Submitted','Under_Review','Accepted','Rejected','Withheld'] as $st): ?>
          <option <?=$status_filter===$st?'selected':''?>><?=$st?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div style="margin-bottom:0;display:flex;gap:8px;">
        <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Filter</button>
        <a href="applications.php" class="btn btn-sm" style="background:#f0f0f0;color:var(--dark);display:flex;align-items:center;"><i class="fas fa-times"></i></a>
      </div>
    </form>
  </div>
</div>

<!-- Status Quick-filter Tabs -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:20px;">
  <?php
  $tab_counts = [];
  $tc = $conn->query("SELECT status,COUNT(*) as c FROM applications GROUP BY status");
  while($row=$tc->fetch_assoc()) $tab_counts[$row['status']]=$row['c'];
  $tabs=['All'=>'','Submitted'=>'Submitted','Under_Review'=>'Under_Review','Accepted'=>'Accepted','Rejected'=>'Rejected'];
  foreach($tabs as $label=>$val):
    $cnt = $val==='' ? array_sum($tab_counts) : ($tab_counts[$val]??0);
    $active = $status_filter===$val;
  ?>
  <a href="?status=<?=$val?>" class="btn btn-sm" style="background:<?=$active?'var(--primary)':'#f0f4f8'?>;color:<?=$active?'white':'var(--dark)'?>;border:1px solid <?=$active?'var(--primary)':'var(--border)'?>;">
    <?=$label?> <span style="background:<?=$active?'rgba(255,255,255,.25)':'var(--border)'?>;border-radius:10px;padding:1px 8px;font-size:11px;margin-left:4px;"><?=$cnt?></span>
  </a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="table-responsive">
    <table>
      <thead>
        <tr><th>#</th><th>Application ID</th><th>Student</th><th>Mobile</th><th>Course</th><th>Fee</th><th>Applied</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
      <?php if($apps->num_rows===0): ?>
      <tr><td colspan="9" style="text-align:center;padding:40px;color:var(--gray);">No applications found.</td></tr>
      <?php else: $i=1; while($app=$apps->fetch_assoc()):
        $b = $badge_map[$app['status']]??'secondary';
      ?>
      <tr>
        <td><?=$i++?></td>
        <td><strong style="color:var(--primary);font-size:11px;"><?=htmlspecialchars($app['application_id'])?></strong></td>
        <td>
          <div>
            <strong style="font-size:13px;"><?=htmlspecialchars($app['full_name'])?></strong><br>
            <small style="color:var(--gray);font-size:11px;"><?=htmlspecialchars($app['email'])?></small>
          </div>
        </td>
        <td><?=htmlspecialchars($app['mobile'])?></td>
        <td style="font-size:12px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?=htmlspecialchars($app['course_name'])?></td>
        <td>₹<?=number_format($app['calculated_fee']??0,0)?></td>
        <td style="font-size:12px;"><?=date('d M Y',strtotime($app['created_at']))?></td>
        <td><span class="badge badge-<?=$b?>"><?=str_replace('_',' ',$app['status'])?></span></td>
        <td style="white-space:nowrap;">
          <a href="?view=<?=$app['id']?>" class="btn btn-sm btn-primary" title="View"><i class="fas fa-eye"></i></a>
          <?php if(in_array($app['status'],['Submitted','Under_Review'])): ?>
          <a href="?action=accept&id=<?=$app['id']?>" class="btn btn-sm btn-success" title="Accept" onclick="return confirm('Accept & enroll student?')"><i class="fas fa-check"></i></a>
          <button class="btn btn-sm btn-danger" title="Reject" onclick="rejectApp(<?=$app['id']?>)"><i class="fas fa-times"></i></button>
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

<!-- Reject Modal -->
<div class="modal-overlay" id="rejectModal">
  <div class="modal" style="max-width:460px;">
    <div class="modal-header">
      <h3><i class="fas fa-times-circle"></i> Reject Application</h3>
      <button class="modal-close" onclick="document.getElementById('rejectModal').classList.remove('open')">×</button>
    </div>
    <form id="rejectForm" method="GET">
      <input type="hidden" name="action" value="reject">
      <input type="hidden" name="id" id="rejectId">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Reason for Rejection <span class="required">*</span></label>
          <select name="reason" class="form-control" required>
            <option value="">Select reason...</option>
            <option value="Does not meet eligibility criteria">Does not meet eligibility criteria</option>
            <option value="Incomplete documentation">Incomplete documentation</option>
            <option value="Seats not available">Seats not available</option>
            <option value="Age limit exceeded">Age limit exceeded</option>
            <option value="Medical fitness not cleared">Medical fitness not cleared</option>
            <option value="Other">Other</option>
          </select>
        </div>
        <div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> Student will be notified about the rejection.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-sm" style="background:#f0f0f0;" onclick="document.getElementById('rejectModal').classList.remove('open')">Cancel</button>
        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-times-circle"></i> Confirm Rejection</button>
      </div>
    </form>
  </div>
</div>

<footer class="footer" style="background:#1a0030;"><strong>METI Admin</strong> — Cochin Shipyard Limited | © <?=date('Y')?></footer>
<script>
function rejectApp(id){
  document.getElementById('rejectId').value=id;
  document.getElementById('rejectModal').classList.add('open');
}
document.querySelectorAll('.modal-overlay').forEach(el=>el.addEventListener('click',e=>{if(e.target===el)el.classList.remove('open');}));
</script>
</body>
</html>
