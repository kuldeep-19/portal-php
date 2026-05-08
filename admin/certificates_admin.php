<?php
require_once '../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$msg = ''; $msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'issue_cert') {
        $student_id    = (int)$_POST['student_id'];
        $enrollment_id = (int)$_POST['enrollment_id'];
        $cert_type     = $conn->real_escape_string($_POST['cert_type']);
        $issued_date   = $conn->real_escape_string($_POST['issued_date']);
        $valid_until   = $conn->real_escape_string($_POST['valid_until'] ?? '');
        $remarks       = $conn->real_escape_string($_POST['remarks'] ?? '');
        $cert_number   = 'METI/CERT/' . strtoupper(substr($cert_type,0,3)) . '/' . date('Y') . '/' . str_pad(rand(1,9999),4,'0',STR_PAD_LEFT);

        $conn->query("INSERT INTO certificates (student_id,enrollment_id,cert_type,cert_number,issued_date,valid_until,status,remarks)
                      VALUES ($student_id,$enrollment_id,'$cert_type','$cert_number','$issued_date','$valid_until','Issued','$remarks')");
        // Notify student
        $conn->query("INSERT INTO notifications (student_id,title,message,type) VALUES ($student_id,'Certificate Issued','Your $cert_type certificate has been issued. Certificate No: $cert_number','success')");
        $msg = "Certificate issued successfully! Cert No: $cert_number";
    }

    if ($action === 'update_status') {
        $cert_id = (int)$_POST['cert_id'];
        $status  = $conn->real_escape_string($_POST['status']);
        $conn->query("UPDATE certificates SET status='$status' WHERE id=$cert_id");
        $msg = 'Certificate status updated.';
    }

    if ($action === 'approve_request') {
        $cert_id    = (int)$_POST['cert_id'];
        $student_id = (int)$_POST['student_id'];
        $cert_type  = $conn->real_escape_string($_POST['cert_type']);
        $cert_number = 'METI/CERT/' . strtoupper(substr($cert_type,0,3)) . '/' . date('Y') . '/' . str_pad(rand(1,9999),4,'0',STR_PAD_LEFT);
        $conn->query("UPDATE certificates SET status='Issued', cert_number='$cert_number', issued_date=CURDATE() WHERE id=$cert_id");
        $conn->query("INSERT INTO notifications (student_id,title,message,type) VALUES ($student_id,'Certificate Ready','Your certificate request has been approved. Certificate No: $cert_number','success')");
        $msg = "Certificate approved! Cert No: $cert_number";
    }
}

// Filters
$sel_status = $conn->real_escape_string($_GET['cert_status'] ?? '');
$sel_type   = $conn->real_escape_string($_GET['cert_type']   ?? '');
$sel_student= isset($_GET['student']) ? (int)$_GET['student'] : 0;

// Students with enrollments
$students_list = $conn->query("SELECT s.id,s.full_name,s.mobile,e.id as enrollment_id,e.roll_number,c.course_name
    FROM students s JOIN enrollments e ON e.student_id=s.id JOIN courses c ON c.id=e.course_id
    WHERE e.status='active' ORDER BY s.full_name");

// Stats
$cert_stats = $conn->query("SELECT status, COUNT(*) as cnt FROM certificates GROUP BY status");
$stats_arr  = [];
while($r=$cert_stats->fetch_assoc()) $stats_arr[$r['status']] = $r['cnt'];

// Certificates list
$where = 'WHERE 1=1';
if ($sel_status) $where .= " AND cert.status='$sel_status'";
if ($sel_type)   $where .= " AND cert.cert_type='$sel_type'";
if ($sel_student) $where .= " AND cert.student_id=$sel_student";

$certs = $conn->query("SELECT cert.*, s.full_name, s.mobile, e.roll_number, c.course_name
    FROM certificates cert
    JOIN students s ON cert.student_id=s.id
    JOIN enrollments e ON cert.enrollment_id=e.id
    JOIN courses c ON e.course_id=c.id
    $where ORDER BY cert.created_at DESC LIMIT 200");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Certificates - METI Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include 'partials/admin_layout_start.php'; ?>
<main class="portal-content">

<?php if($msg): ?>
<div class="alert alert-<?=$msg_type?>"><i class="fas fa-check-circle"></i> <?=htmlspecialchars($msg)?></div>
<?php endif; ?>

<div class="page-header">
    <div class="page-title"><div class="page-icon"><i class="fas fa-certificate"></i></div> Certificate Management</div>
    <button class="btn btn-primary btn-sm" onclick="toggleModal('issueCertModal')">
        <i class="fas fa-plus"></i> Issue Certificate
    </button>
</div>

<!-- STATS -->
<div class="stats-grid mb-3" style="grid-template-columns:repeat(4,1fr);">
    <div class="stat-card success"><div class="stat-icon"><i class="fas fa-certificate"></i></div>
        <div class="stat-info"><h3><?=$stats_arr['Issued']??0?></h3><p>Issued</p></div></div>
    <div class="stat-card warning"><div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info"><h3><?=$stats_arr['Requested']??0?></h3><p>Requested</p></div></div>
    <div class="stat-card info"><div class="stat-icon"><i class="fas fa-cog"></i></div>
        <div class="stat-info"><h3><?=$stats_arr['Processing']??0?></h3><p>Processing</p></div></div>
    <div class="stat-card danger"><div class="stat-icon"><i class="fas fa-times"></i></div>
        <div class="stat-info"><h3><?=$stats_arr['Cancelled']??0?></h3><p>Cancelled</p></div></div>
</div>

<!-- FILTERS -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" style="display:flex;gap:15px;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="margin:0;flex:2;min-width:180px;">
                <label class="form-label">Student</label>
                <select name="student" class="form-control" onchange="this.form.submit()">
                    <option value="">All Students</option>
                    <?php while($s=$students_list->fetch_assoc()): ?>
                    <option value="<?=$s['id']?>" <?=$sel_student==$s['id']?'selected':''?>>
                        <?=htmlspecialchars($s['full_name'])?> (<?=htmlspecialchars($s['roll_number']??$s['mobile'])?>)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:150px;">
                <label class="form-label">Certificate Type</label>
                <select name="cert_type" class="form-control" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <?php foreach(['Course_Completion','Grade_Sheet','Bonafide','Character','NOC','Medical_Fitness'] as $ct): ?>
                    <option value="<?=$ct?>" <?=$sel_type===$ct?'selected':''?>><?=str_replace('_',' ',$ct)?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:130px;">
                <label class="form-label">Status</label>
                <select name="cert_status" class="form-control" onchange="this.form.submit()">
                    <option value="">All</option>
                    <?php foreach(['Issued','Requested','Processing','Cancelled'] as $cs): ?>
                    <option value="<?=$cs?>" <?=$sel_status===$cs?'selected':''?>><?=$cs?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <a href="certificates_admin.php" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<!-- CERTIFICATES TABLE -->
<div class="card">
    <div class="card-header"><i class="fas fa-list"></i> Certificate Records</div>
    <div class="table-responsive">
    <table class="table table-hover">
        <thead><tr>
            <th>#</th><th>Certificate No</th><th>Student</th><th>Roll No</th>
            <th>Course</th><th>Type</th><th>Issue Date</th><th>Valid Until</th>
            <th>Status</th><th>Actions</th>
        </tr></thead>
        <tbody>
        <?php
        $badge = ['Issued'=>'success','Requested'=>'warning','Processing'=>'info','Cancelled'=>'danger'];
        $i = 1;
        if ($certs && $certs->num_rows > 0):
            while($c = $certs->fetch_assoc()):
        ?>
        <tr>
            <td><?=$i++?></td>
            <td style="font-family:monospace;font-size:11px;"><?=htmlspecialchars($c['cert_number']??'—')?></td>
            <td><strong><?=htmlspecialchars($c['full_name'])?></strong></td>
            <td><?=htmlspecialchars($c['roll_number']??'—')?></td>
            <td><?=htmlspecialchars($c['course_name'])?></td>
            <td><span class="badge badge-secondary"><?=str_replace('_',' ',$c['cert_type'])?></span></td>
            <td><?=$c['issued_date']?date('d M Y',strtotime($c['issued_date'])):'-'?></td>
            <td><?=$c['valid_until']?date('d M Y',strtotime($c['valid_until'])):'-'?></td>
            <td><span class="badge badge-<?=$badge[$c['status']]??'secondary'?>"><?=$c['status']?></span></td>
            <td style="white-space:nowrap;">
                <?php if($c['status']==='Requested'||$c['status']==='Processing'): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="approve_request">
                    <input type="hidden" name="cert_id" value="<?=$c['id']?>">
                    <input type="hidden" name="student_id" value="<?=$c['student_id']?>">
                    <input type="hidden" name="cert_type" value="<?=$c['cert_type']?>">
                    <button class="btn btn-success btn-sm"><i class="fas fa-check"></i> Approve</button>
                </form>
                <?php endif; ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="update_status">
                    <input type="hidden" name="cert_id" value="<?=$c['id']?>">
                    <select name="status" class="form-control form-control-sm" style="display:inline-block;width:120px;"
                            onchange="this.form.submit()">
                        <?php foreach(['Issued','Requested','Processing','Cancelled'] as $s): ?>
                        <option value="<?=$s?>" <?=$c['status']===$s?'selected':''?>><?=$s?></option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="10" class="text-center" style="padding:30px;color:var(--gray);">No certificates found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- ISSUE CERT MODAL -->
<div id="issueCertModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="card" style="width:90%;max-width:520px;max-height:90vh;overflow-y:auto;">
        <div class="card-header" style="display:flex;justify-content:space-between;">
            <span><i class="fas fa-certificate"></i> Issue New Certificate</span>
            <button onclick="toggleModal('issueCertModal')" style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="issue_cert">
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Student *</label>
                    <select name="enrollment_id" class="form-control" required id="certStudentSel">
                        <option value="">-- Select Student --</option>
                        <?php $students_list->data_seek(0); while($s=$students_list->fetch_assoc()): ?>
                        <option value="<?=$s['enrollment_id']?>" data-sid="<?=$s['id']?>">
                            <?=htmlspecialchars($s['full_name'])?> — <?=htmlspecialchars($s['course_name'])?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <input type="hidden" name="student_id" id="certStudentId">
                </div>
                <div class="form-group">
                    <label class="form-label">Certificate Type *</label>
                    <select name="cert_type" class="form-control" required>
                        <?php foreach(['Course_Completion','Grade_Sheet','Bonafide','Character','NOC','Medical_Fitness'] as $ct): ?>
                        <option value="<?=$ct?>"><?=str_replace('_',' ',$ct)?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                    <div class="form-group">
                        <label class="form-label">Issue Date *</label>
                        <input type="date" name="issued_date" class="form-control" required value="<?=date('Y-m-d')?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Valid Until</label>
                        <input type="date" name="valid_until" class="form-control">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-certificate"></i> Issue Certificate</button>
                <button type="button" onclick="toggleModal('issueCertModal')" class="btn btn-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

</main>
</div>
<?php include '../portal/partials/footer.php'; ?>
<script>
function toggleModal(id) {
    var m = document.getElementById(id);
    m.style.display = (m.style.display === 'flex') ? 'none' : 'flex';
}
document.getElementById('certStudentSel')?.addEventListener('change', function() {
    document.getElementById('certStudentId').value = this.options[this.selectedIndex].dataset.sid || '';
});
</script>
</body></html>
