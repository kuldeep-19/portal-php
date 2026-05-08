<?php
require_once '../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$msg = ''; $msg_type = 'success';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_fee') {
        $enrollment_id = (int)$_POST['enrollment_id'];
        $student_id    = (int)$_POST['student_id'];
        $fee_type      = $conn->real_escape_string($_POST['fee_type']);
        $amount        = (float)$_POST['amount'];
        $due_date      = $conn->real_escape_string($_POST['due_date']);
        $conn->query("INSERT INTO fees (enrollment_id,student_id,fee_type,amount,due_date,status)
                      VALUES ($enrollment_id,$student_id,'$fee_type',$amount,'$due_date','Pending')");
        $msg = 'Fee record added!';
    }

    if ($action === 'waive_fee') {
        $fee_id = (int)$_POST['fee_id'];
        $conn->query("UPDATE fees SET status='Waived' WHERE id=$fee_id");
        $msg = 'Fee waived!'; $msg_type = 'warning';
    }

    if ($action === 'mark_paid') {
        $fee_id     = (int)$_POST['fee_id'];
        $student_id = (int)$_POST['student_id'];
        $enrollment_id = (int)$_POST['enrollment_id'];
        $amount     = (float)$_POST['amount'];
        $receipt_no = 'METI/REC/' . date('Y') . '/' . strtoupper(uniqid());
        $conn->query("UPDATE fees SET status='Paid' WHERE id=$fee_id");
        $conn->query("INSERT INTO fee_payments (student_id,enrollment_id,fee_id,receipt_number,amount,payment_method,status,payment_date)
                      VALUES ($student_id,$enrollment_id,$fee_id,'$receipt_no',$amount,'Cash','Success',NOW())");
        $msg = "Fee marked as paid. Receipt: $receipt_no";
    }

    if ($action === 'bulk_fees') {
        $enrollment_id = (int)$_POST['enrollment_id'];
        $student_id    = (int)$_POST['student_id'];
        $due_date      = $conn->real_escape_string($_POST['due_date']);
        $fee_items     = $_POST['fee_items'] ?? [];
        foreach ($fee_items as $type => $amount) {
            $amount = (float)$amount;
            if ($amount > 0) {
                $type_esc = $conn->real_escape_string($type);
                $conn->query("INSERT INTO fees (enrollment_id,student_id,fee_type,amount,due_date,status)
                              VALUES ($enrollment_id,$student_id,'$type_esc',$amount,'$due_date','Pending')");
            }
        }
        $msg = 'Fee schedule created!';
    }
}

// Filters
$sel_student = isset($_GET['student']) ? (int)$_GET['student'] : 0;
$sel_status  = $_GET['fee_status'] ?? '';
$tab         = $_GET['tab'] ?? 'overview';

// Summary stats
$stats = $conn->query("SELECT 
    SUM(CASE WHEN status='Pending' THEN amount ELSE 0 END) as pending,
    SUM(CASE WHEN status='Paid' THEN amount ELSE 0 END) as paid,
    SUM(CASE WHEN status='Overdue' THEN amount ELSE 0 END) as overdue,
    SUM(CASE WHEN status='Waived' THEN amount ELSE 0 END) as waived,
    COUNT(*) as total_records
    FROM fees")->fetch_assoc();

// Students with enrollments for dropdown
$students_list = $conn->query("SELECT s.id, s.full_name, s.mobile, e.id as enrollment_id, e.roll_number, c.course_name
    FROM students s JOIN enrollments e ON e.student_id=s.id JOIN courses c ON c.id=e.course_id
    WHERE e.status='active' ORDER BY s.full_name");

// Fee records
$where = 'WHERE 1=1';
if ($sel_student) $where .= " AND f.student_id=$sel_student";
if ($sel_status)  $where .= " AND f.status='" . $conn->real_escape_string($sel_status) . "'";
$fees_list = $conn->query("SELECT f.*, s.full_name, e.roll_number, c.course_name
    FROM fees f JOIN students s ON f.student_id=s.id
    JOIN enrollments e ON f.enrollment_id=e.id
    JOIN courses c ON e.course_id=c.id
    $where ORDER BY f.due_date DESC LIMIT 100");

// Overdue: mark fees past due date as overdue
$conn->query("UPDATE fees SET status='Overdue' WHERE status='Pending' AND due_date < CURDATE()");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Fee Management - METI Admin</title>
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
    <div class="page-title"><div class="page-icon"><i class="fas fa-rupee-sign"></i></div> Fee Management</div>
    <div style="display:flex;gap:10px;">
        <button class="btn btn-primary btn-sm" onclick="toggleModal('addFeeModal')"><i class="fas fa-plus"></i> Add Fee</button>
        <button class="btn btn-success btn-sm" onclick="toggleModal('bulkFeeModal')"><i class="fas fa-list-ul"></i> Bulk Fee Schedule</button>
    </div>
</div>

<!-- STATS -->
<div class="stats-grid mb-3" style="grid-template-columns:repeat(4,1fr);">
    <div class="stat-card warning"><div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info"><h3>₹<?=number_format($stats['pending']??0)?></h3><p>Pending</p></div></div>
    <div class="stat-card success"><div class="stat-icon"><i class="fas fa-check"></i></div>
        <div class="stat-info"><h3>₹<?=number_format($stats['paid']??0)?></h3><p>Collected</p></div></div>
    <div class="stat-card danger"><div class="stat-icon"><i class="fas fa-exclamation"></i></div>
        <div class="stat-info"><h3>₹<?=number_format($stats['overdue']??0)?></h3><p>Overdue</p></div></div>
    <div class="stat-card"><div class="stat-icon"><i class="fas fa-ban"></i></div>
        <div class="stat-info"><h3>₹<?=number_format($stats['waived']??0)?></h3><p>Waived</p></div></div>
</div>

<!-- FILTERS -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" style="display:flex;gap:15px;flex-wrap:wrap;align-items:flex-end;">
            <input type="hidden" name="tab" value="<?=$tab?>">
            <div class="form-group" style="margin:0;flex:2;min-width:220px;">
                <label class="form-label">Filter by Student</label>
                <select name="student" class="form-control" onchange="this.form.submit()">
                    <option value="">-- All Students --</option>
                    <?php while($s=$students_list->fetch_assoc()): ?>
                    <option value="<?=$s['id']?>" <?=$sel_student==$s['id']?'selected':''?>>
                        <?=htmlspecialchars($s['full_name'])?> (<?=htmlspecialchars($s['roll_number']??$s['mobile'])?>)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:150px;">
                <label class="form-label">Status</label>
                <select name="fee_status" class="form-control" onchange="this.form.submit()">
                    <option value="">All</option>
                    <?php foreach(['Pending','Paid','Waived','Overdue'] as $st): ?>
                    <option value="<?=$st?>" <?=$sel_status===$st?'selected':''?>><?=$st?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
            <a href="fees_admin.php" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<!-- FEE TABLE -->
<div class="card">
    <div class="card-header"><i class="fas fa-table"></i> Fee Records</div>
    <div class="table-responsive">
    <table class="table table-hover">
        <thead><tr><th>#</th><th>Student</th><th>Roll No</th><th>Course</th><th>Fee Type</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php
        $i = 1;
        if ($fees_list && $fees_list->num_rows > 0):
            while($f = $fees_list->fetch_assoc()):
                $badge = ['Pending'=>'warning','Paid'=>'success','Waived'=>'secondary','Overdue'=>'danger'];
        ?>
        <tr>
            <td><?=$i++?></td>
            <td><strong><?=htmlspecialchars($f['full_name'])?></strong></td>
            <td><?=htmlspecialchars($f['roll_number']??'-')?></td>
            <td><?=htmlspecialchars($f['course_name'])?></td>
            <td><?=str_replace('_',' ',$f['fee_type'])?></td>
            <td><strong>₹<?=number_format($f['amount'],2)?></strong></td>
            <td><?=$f['due_date']?date('d M Y',strtotime($f['due_date'])):'-'?></td>
            <td><span class="badge badge-<?=$badge[$f['status']]??'secondary'?>"><?=$f['status']?></span></td>
            <td style="white-space:nowrap;">
                <?php if($f['status']==='Pending'||$f['status']==='Overdue'): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="mark_paid">
                    <input type="hidden" name="fee_id" value="<?=$f['id']?>">
                    <input type="hidden" name="student_id" value="<?=$f['student_id']?>">
                    <input type="hidden" name="enrollment_id" value="<?=$f['enrollment_id']?>">
                    <input type="hidden" name="amount" value="<?=$f['amount']?>">
                    <button class="btn btn-success btn-sm"><i class="fas fa-check"></i> Mark Paid</button>
                </form>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="waive_fee">
                    <input type="hidden" name="fee_id" value="<?=$f['id']?>">
                    <button class="btn btn-warning btn-sm" onclick="return confirm('Waive this fee?')"><i class="fas fa-ban"></i> Waive</button>
                </form>
                <?php else: ?>
                <span style="color:var(--gray);font-size:12px;">—</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="9" class="text-center" style="padding:30px;color:var(--gray);">No fee records found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- ADD FEE MODAL -->
<div id="addFeeModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="card" style="width:90%;max-width:500px;">
        <div class="card-header" style="display:flex;justify-content:space-between;">
            <span><i class="fas fa-plus"></i> Add Fee Record</span>
            <button onclick="toggleModal('addFeeModal')" style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_fee">
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Student *</label>
                    <select name="enrollment_id" class="form-control" required id="feeStudentSel">
                        <option value="">-- Select Student --</option>
                        <?php $students_list->data_seek(0); while($s=$students_list->fetch_assoc()): ?>
                        <option value="<?=$s['enrollment_id']?>" data-sid="<?=$s['id']?>">
                            <?=htmlspecialchars($s['full_name'])?> — <?=htmlspecialchars($s['course_name'])?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <input type="hidden" name="student_id" id="feeStudentId">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                    <div class="form-group">
                        <label class="form-label">Fee Type *</label>
                        <select name="fee_type" class="form-control" required>
                            <?php foreach(['Tuition','Exam','Registration','Library','Medical','Miscellaneous','Caution_Deposit'] as $ft): ?>
                            <option value="<?=$ft?>"><?=str_replace('_',' ',$ft)?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Amount (₹) *</label>
                        <input type="number" name="amount" class="form-control" required min="1" step="0.01">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Due Date *</label>
                    <input type="date" name="due_date" class="form-control" required>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add Fee</button>
                <button type="button" onclick="toggleModal('addFeeModal')" class="btn btn-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- BULK FEE MODAL -->
<div id="bulkFeeModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="card" style="width:90%;max-width:550px;max-height:90vh;overflow-y:auto;">
        <div class="card-header" style="display:flex;justify-content:space-between;">
            <span><i class="fas fa-list-ul"></i> Bulk Fee Schedule</span>
            <button onclick="toggleModal('bulkFeeModal')" style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="bulk_fees">
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Student *</label>
                    <select name="enrollment_id" class="form-control" required id="bulkStudentSel">
                        <option value="">-- Select Student --</option>
                        <?php $students_list->data_seek(0); while($s=$students_list->fetch_assoc()): ?>
                        <option value="<?=$s['enrollment_id']?>" data-sid="<?=$s['id']?>">
                            <?=htmlspecialchars($s['full_name'])?> — <?=htmlspecialchars($s['course_name'])?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                    <input type="hidden" name="student_id" id="bulkStudentId">
                </div>
                <div class="form-group">
                    <label class="form-label">Due Date *</label>
                    <input type="date" name="due_date" class="form-control" required>
                </div>
                <p style="font-size:13px;color:var(--gray);margin-bottom:10px;">Enter amounts for each fee type (leave 0 to skip):</p>
                <?php $fee_types = ['Tuition'=>45000,'Exam'=>2000,'Registration'=>1500,'Library'=>500,'Medical'=>300,'Miscellaneous'=>700,'Caution_Deposit'=>5000]; ?>
                <?php foreach($fee_types as $ft=>$default): ?>
                <div class="form-group" style="display:flex;align-items:center;gap:10px;margin-bottom:10px;">
                    <label style="width:150px;font-size:13px;"><?=str_replace('_',' ',$ft)?></label>
                    <input type="number" name="fee_items[<?=$ft?>]" class="form-control" value="<?=$default?>" min="0" step="0.01" style="flex:1;">
                </div>
                <?php endforeach; ?>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create Fee Schedule</button>
                <button type="button" onclick="toggleModal('bulkFeeModal')" class="btn btn-outline">Cancel</button>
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
document.getElementById('feeStudentSel')?.addEventListener('change', function() {
    document.getElementById('feeStudentId').value = this.options[this.selectedIndex].dataset.sid || '';
});
document.getElementById('bulkStudentSel')?.addEventListener('change', function() {
    document.getElementById('bulkStudentId').value = this.options[this.selectedIndex].dataset.sid || '';
});
</script>
</body></html>
