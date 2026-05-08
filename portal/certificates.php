<?php
require_once '../includes/db.php';
requireLogin();

$student_id = $_SESSION['student_id'];
$enrollment = $conn->query("SELECT e.*, c.course_name FROM enrollments e JOIN courses c ON e.course_id=c.id WHERE e.student_id=$student_id AND e.status='active' LIMIT 1")->fetch_assoc();

$success = $error = '';

// Handle certificate request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'request_cert' && $enrollment) {
        $cert_type = sanitize($conn, $_POST['cert_type']);
        $enr_id    = $enrollment['id'];
        // Check if already requested
        $existing = $conn->query("SELECT id FROM certificates WHERE student_id=$student_id AND cert_type='$cert_type' AND status IN ('Requested','Processing')")->fetch_assoc();
        if ($existing) {
            $error = 'A request for this certificate is already pending.';
        } else {
            $cert_num = 'METI/CERT/' . strtoupper(substr($cert_type,0,3)) . '/' . date('Y') . '/' . str_pad(rand(1,9999),4,'0',STR_PAD_LEFT);
            $stmt = $conn->prepare("INSERT INTO certificates (student_id, enrollment_id, cert_type, cert_number, status) VALUES (?,?,?,?,'Requested')");
            $stmt->bind_param("iiss", $student_id, $enr_id, $cert_type, $cert_num);
            $stmt->execute();
            $success = "Certificate request submitted! Reference: <strong>$cert_num</strong>. It will be ready within 3-5 working days.";
        }
    }
}

// Get certificates
$certs = [];
if ($enrollment) {
    $res = $conn->query("SELECT * FROM certificates WHERE student_id=$student_id ORDER BY created_at DESC");
    while($row = $res->fetch_assoc()) $certs[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificates - METI Portal</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include 'partials/header.php'; ?>
<div class="portal-layout">
<?php include 'partials/sidebar.php'; ?>
<main class="portal-content">

    <div class="page-header">
        <div class="page-title">
            <div class="page-icon"><i class="fas fa-certificate"></i></div>
            Certificates
        </div>
        <?php if($enrollment): ?>
        <button class="btn btn-accent btn-sm" onclick="document.getElementById('requestModal').classList.add('open')">
            <i class="fas fa-plus-circle"></i> Request Certificate
        </button>
        <?php endif; ?>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?><button class="close-btn" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?><button class="close-btn" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>

    <?php if (!$enrollment): ?>
    <div class="alert alert-info"><i class="fas fa-info-circle"></i> You are not enrolled. <a href="../courses.php">Apply for a course</a> to request certificates.</div>
    <?php else: ?>

    <div class="alert alert-info mb-3">
        <i class="fas fa-book"></i> Course: <strong><?= htmlspecialchars($enrollment['course_name']) ?></strong>
        &nbsp;|&nbsp; Roll: <strong><?= htmlspecialchars($enrollment['roll_number']) ?></strong>
    </div>

    <!-- Available Certificate Types -->
    <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(200px,1fr)); gap:15px; margin-bottom:30px;">
        <?php
        $cert_types = [
            ['Course_Completion', 'fas fa-graduation-cap', 'success',  'Course Completion Certificate'],
            ['Grade_Sheet',       'fas fa-poll',           'primary',  'Grade Sheet / Marksheet'],
            ['Bonafide',          'fas fa-id-card',        'info',     'Bonafide Certificate'],
            ['Character',         'fas fa-user-shield',    'warning',  'Character Certificate'],
            ['NOC',               'fas fa-file-signature', 'secondary','No Objection Certificate (NOC)'],
            ['Medical_Fitness',   'fas fa-heartbeat',      'danger',   'Medical Fitness Certificate'],
        ];
        foreach($cert_types as $ct):
            $issued = array_filter($certs, fn($c) => $c['cert_type'] === $ct[0] && $c['status'] === 'Issued');
            $pending = array_filter($certs, fn($c) => $c['cert_type'] === $ct[0] && in_array($c['status'],['Requested','Processing']));
        ?>
        <div class="card" style="text-align:center; cursor:pointer; border:2px solid <?= !empty($issued) ? 'var(--success)' : (!empty($pending) ? 'var(--warning)' : 'var(--border)') ?>;"
             onclick="document.getElementById('requestModal').classList.add('open'); document.getElementById('certTypeSelect').value='<?= $ct[0] ?>'">
            <div class="card-body" style="padding:20px 15px;">
                <i class="<?= $ct[1] ?>" style="font-size:30px; color:var(--<?= $ct[2] == 'secondary' ? 'gray' : $ct[2] ?>); margin-bottom:10px; display:block;"></i>
                <p style="font-size:12px; font-weight:600; color:var(--dark); margin-bottom:8px;"><?= $ct[3] ?></p>
                <?php if(!empty($issued)): ?>
                <span class="badge badge-success"><i class="fas fa-check"></i> Issued</span>
                <?php elseif(!empty($pending)): ?>
                <span class="badge badge-warning"><i class="fas fa-clock"></i> Pending</span>
                <?php else: ?>
                <span class="badge badge-secondary">Click to Request</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Certificates List -->
    <div class="card">
        <div class="card-header"><i class="fas fa-list"></i> My Certificate Requests</div>
        <div class="card-body" style="padding:0;">
            <?php if(empty($certs)): ?>
            <div style="text-align:center; padding:50px; color:var(--gray);">
                <i class="fas fa-certificate" style="font-size:50px; opacity:0.2; display:block; margin-bottom:15px;"></i>
                <p>No certificate requests yet. Use the <strong>Request Certificate</strong> button above.</p>
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr><th>#</th><th>Certificate Number</th><th>Type</th><th>Requested On</th><th>Issued On</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach($certs as $i => $cert):
                        $sc = ['Issued'=>'success','Requested'=>'warning','Processing'=>'info','Cancelled'=>'danger'];
                        $bc = $sc[$cert['status']] ?? 'secondary';
                        $type_labels = ['Course_Completion'=>'Course Completion','Grade_Sheet'=>'Grade Sheet','Bonafide'=>'Bonafide','Character'=>'Character','NOC'=>'NOC','Medical_Fitness'=>'Medical Fitness'];
                    ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td><strong style="color:var(--primary); font-size:12px;"><?= htmlspecialchars($cert['cert_number']) ?></strong></td>
                        <td><?= $type_labels[$cert['cert_type']] ?? $cert['cert_type'] ?></td>
                        <td><?= date('d M Y', strtotime($cert['created_at'])) ?></td>
                        <td><?= $cert['issued_date'] ? date('d M Y', strtotime($cert['issued_date'])) : '—' ?></td>
                        <td><span class="badge badge-<?= $bc ?>"><?= $cert['status'] ?></span></td>
                        <td>
                            <?php if($cert['status'] === 'Issued' && $cert['file_path']): ?>
                            <a href="../<?= htmlspecialchars($cert['file_path']) ?>" class="btn btn-success btn-sm" download>
                                <i class="fas fa-download"></i> Download
                            </a>
                            <?php elseif($cert['status'] === 'Issued'): ?>
                            <button class="btn btn-sm" style="background:#f0f0f0; color:var(--gray);" onclick="viewCertificate(<?= htmlspecialchars(json_encode($cert)) ?>)">
                                <i class="fas fa-eye"></i> View
                            </button>
                            <?php else: ?>
                            <span style="font-size:12px; color:var(--gray);"><i class="fas fa-clock"></i> Processing...</span>
                            <?php endif; ?>
                        </td>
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

<!-- Request Modal -->
<div class="modal-overlay" id="requestModal">
    <div class="modal">
        <div class="modal-header">
            <h3><i class="fas fa-certificate"></i> Request Certificate</h3>
            <button class="modal-close" onclick="document.getElementById('requestModal').classList.remove('open')">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="request_cert">
            <div class="modal-body">
                <div class="form-group">
                    <label class="form-label">Certificate Type <span class="required">*</span></label>
                    <select name="cert_type" id="certTypeSelect" class="form-control" required>
                        <option value="">Select Certificate Type</option>
                        <option value="Course_Completion">Course Completion Certificate</option>
                        <option value="Grade_Sheet">Grade Sheet / Marksheet</option>
                        <option value="Bonafide">Bonafide Certificate</option>
                        <option value="Character">Character Certificate</option>
                        <option value="NOC">No Objection Certificate (NOC)</option>
                        <option value="Medical_Fitness">Medical Fitness Certificate</option>
                    </select>
                </div>
                <div class="alert alert-info" style="margin-bottom:0; font-size:12px;">
                    <i class="fas fa-info-circle"></i>
                    Certificates will be ready within <strong>3-5 working days</strong>. 
                    You will receive a notification when ready. For urgent requests, contact the METI office.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm" style="background:#f0f0f0;" onclick="document.getElementById('requestModal').classList.remove('open')">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-paper-plane"></i> Submit Request</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if(e.target === el) el.classList.remove('open'); });
});
</script>
</body>
</html>
