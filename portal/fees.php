<?php
// portal/fees.php - complete fee management for students
require_once '../includes/db.php';
requireLogin();

$student_id = $_SESSION['student_id'];
$enrollment = $conn->query("SELECT e.*, c.course_name, c.fees as course_fee FROM enrollments e JOIN courses c ON e.course_id=c.id WHERE e.student_id=$student_id AND e.status='active' LIMIT 1")->fetch_assoc();

// Handle payment success redirect
$paid_receipt = isset($_GET['receipt']) ? htmlspecialchars($_GET['receipt']) : '';

// All fees
$all_fees = $enrollment ? $conn->query("SELECT f.*, fp.receipt_number, fp.transaction_id, fp.payment_date as paid_date
    FROM fees f
    LEFT JOIN fee_payments fp ON fp.fee_id=f.id AND fp.status='Success'
    WHERE f.student_id=$student_id
    ORDER BY f.due_date ASC") : null;

// Summary
$summary = $conn->query("SELECT
    SUM(CASE WHEN status='Pending' OR status='Overdue' THEN amount ELSE 0 END) as pending,
    SUM(CASE WHEN status='Paid' THEN amount ELSE 0 END) as paid,
    SUM(CASE WHEN status='Overdue' THEN amount ELSE 0 END) as overdue,
    COUNT(CASE WHEN status='Pending' OR status='Overdue' THEN 1 END) as pending_count
    FROM fees WHERE student_id=$student_id")->fetch_assoc();

// Payment history
$payments = $conn->query("SELECT fp.*, f.fee_type FROM fee_payments fp
    LEFT JOIN fees f ON fp.fee_id=f.id
    WHERE fp.student_id=$student_id
    ORDER BY fp.payment_date DESC LIMIT 20");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Fee Payment - METI Student Portal</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include 'partials/header.php'; ?>
<div class="portal-layout">
<?php include 'partials/sidebar.php'; ?>
<main class="portal-content">

<?php if (isset($_GET['paid'])): ?>
<div class="alert alert-success">
    <i class="fas fa-check-circle"></i>
    <div>
        <strong>Payment Successful!</strong> Your payment has been received.
        <?php if($paid_receipt): ?> Receipt No: <strong><?=$paid_receipt?></strong><?php endif; ?>
        <a href="receipt.php?receipt=<?=urlencode($paid_receipt)?>" class="btn btn-success btn-sm" style="margin-left:10px;" target="_blank">
            <i class="fas fa-receipt"></i> View Receipt
        </a>
    </div>
    <button class="close-btn" onclick="this.parentElement.remove()">×</button>
</div>
<?php elseif(isset($_GET['failed'])): ?>
<div class="alert alert-danger">
    <i class="fas fa-times-circle"></i> Payment failed. Please try again.
    <button class="close-btn" onclick="this.parentElement.remove()">×</button>
</div>
<?php endif; ?>

<div class="page-header">
    <div class="page-title"><div class="page-icon"><i class="fas fa-rupee-sign"></i></div> Fee Payment</div>
</div>

<!-- SUMMARY STATS -->
<div class="stats-grid mb-3" style="grid-template-columns:repeat(3,1fr);">
    <div class="stat-card <?=($summary['overdue']??0)>0?'danger':'warning'?>">
        <div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info">
            <h3>₹<?=number_format($summary['pending']??0)?></h3>
            <p>Pending (<?=$summary['pending_count']??0?> items)</p>
        </div>
    </div>
    <div class="stat-card success">
        <div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info"><h3>₹<?=number_format($summary['paid']??0)?></h3><p>Total Paid</p></div>
    </div>
    <div class="stat-card <?=($summary['overdue']??0)>0?'danger':'secondary'?>">
        <div class="stat-icon"><i class="fas fa-exclamation-circle"></i></div>
        <div class="stat-info"><h3>₹<?=number_format($summary['overdue']??0)?></h3><p>Overdue</p></div>
    </div>
</div>

<?php if($enrollment): ?>
<!-- FEES DUE -->
<div class="card mb-3">
    <div class="card-header"><i class="fas fa-file-invoice-dollar"></i> Outstanding Fees</div>
    <div class="table-responsive">
    <table class="table table-hover">
        <thead><tr><th>#</th><th>Fee Type</th><th>Amount</th><th>Due Date</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php
        $i=1; $has_pending = false;
        if($all_fees && $all_fees->num_rows > 0):
            while($f=$all_fees->fetch_assoc()):
                $badge=['Pending'=>'warning','Paid'=>'success','Waived'=>'secondary','Overdue'=>'danger'];
                if(in_array($f['status'],['Pending','Overdue'])) $has_pending = true;
        ?>
        <tr>
            <td><?=$i++?></td>
            <td><strong><?=str_replace('_',' ',$f['fee_type'])?></strong></td>
            <td><strong>₹<?=number_format($f['amount'],2)?></strong></td>
            <td><?=$f['due_date']?date('d M Y',strtotime($f['due_date'])):'-'?>
                <?php if($f['status']==='Overdue'): ?>
                <br><small style="color:var(--danger);font-weight:600;"><i class="fas fa-exclamation-triangle"></i> OVERDUE</small>
                <?php endif; ?>
            </td>
            <td><span class="badge badge-<?=$badge[$f['status']]??'secondary'?>"><?=$f['status']?></span></td>
            <td>
                <?php if(in_array($f['status'],['Pending','Overdue'])): ?>
                <button class="btn btn-primary btn-sm"
                        onclick="initiatePayment(<?=$f['id']?>,<?=$f['amount']?>,'<?=addslashes(str_replace('_',' ',$f['fee_type']))?>')">
                    <i class="fas fa-credit-card"></i> Pay Now
                </button>
                <?php elseif($f['status']==='Paid'): ?>
                <a href="receipt.php?receipt=<?=urlencode($f['receipt_number']??'')?>" class="btn btn-success btn-sm" target="_blank">
                    <i class="fas fa-receipt"></i> Receipt
                </a>
                <?php else: ?>
                <span style="color:var(--gray);font-size:12px;">Waived</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="6" class="text-center" style="padding:30px;color:var(--gray);">
            <i class="fas fa-check-circle" style="font-size:28px;color:var(--success);margin-bottom:10px;display:block;"></i>
            No pending fees! You're all clear.
        </td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php else: ?>
<div class="alert alert-info"><i class="fas fa-info-circle"></i> You are not enrolled in any course. <a href="../courses.php">Browse courses</a> to apply.</div>
<?php endif; ?>

<!-- PAYMENT HISTORY -->
<div class="card">
    <div class="card-header"><i class="fas fa-history"></i> Payment History</div>
    <div class="table-responsive">
    <table class="table">
        <thead><tr><th>#</th><th>Receipt No.</th><th>Fee Type</th><th>Amount</th><th>Method</th><th>Date</th><th>Status</th><th>Receipt</th></tr></thead>
        <tbody>
        <?php
        $i=1; $badge=['Success'=>'success','Failed'=>'danger','Pending'=>'warning','Refunded'=>'secondary'];
        if($payments && $payments->num_rows > 0):
            while($p=$payments->fetch_assoc()):
        ?>
        <tr>
            <td><?=$i++?></td>
            <td style="font-family:monospace;font-size:11px;"><?=htmlspecialchars($p['receipt_number']??'—')?></td>
            <td><?=str_replace('_',' ',$p['fee_type']??'—')?></td>
            <td><strong style="color:var(--success);">₹<?=number_format($p['amount'],2)?></strong></td>
            <td><span class="badge badge-secondary"><?=str_replace('_',' ',$p['payment_method'])?></span></td>
            <td style="font-size:12px;"><?=$p['payment_date']?date('d M Y H:i',strtotime($p['payment_date'])):'-'?></td>
            <td><span class="badge badge-<?=$badge[$p['status']]??'secondary'?>"><?=$p['status']?></span></td>
            <td>
                <?php if($p['status']==='Success'): ?>
                <a href="receipt.php?receipt=<?=urlencode($p['receipt_number']??'')?>" class="btn btn-info btn-sm" target="_blank">
                    <i class="fas fa-receipt"></i>
                </a>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="8" class="text-center" style="padding:25px;color:var(--gray);">No payment history found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

</main>
</div>

<!-- PAYMENT MODAL -->
<div id="paymentModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="card" style="width:90%;max-width:440px;">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
            <span><i class="fas fa-credit-card"></i> Pay Fee</span>
            <button onclick="closePayModal()" style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <div class="card-body">
            <div style="background:#f0f4ff;border-radius:12px;padding:18px;text-align:center;margin-bottom:20px;">
                <div style="font-size:13px;color:var(--gray);" id="payFeeType">Fee Payment</div>
                <div style="font-size:36px;font-weight:800;color:var(--primary-dark);" id="payAmount">₹0</div>
            </div>
            <div class="form-group">
                <label class="form-label">Select Payment Method</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;" id="methodGrid">
                    <?php
                    $methods=[['UPI','fab fa-google-pay'],['Credit_Card','fas fa-credit-card'],
                              ['Debit_Card','fas fa-credit-card'],['Net_Banking','fas fa-university'],
                              ['Wallet','fas fa-wallet']];
                    foreach($methods as $m):
                    ?>
                    <label style="display:flex;align-items:center;gap:10px;padding:12px;border:2px solid #e9ecef;border-radius:10px;cursor:pointer;transition:all .2s;"
                           onmouseover="this.style.borderColor='var(--primary)'" onmouseout="if(!this.querySelector('input').checked) this.style.borderColor='#e9ecef'">
                        <input type="radio" name="payment_method" value="<?=$m[0]?>"
                               onchange="document.querySelectorAll('#methodGrid label').forEach(l=>l.style.borderColor='#e9ecef'); this.parentElement.style.borderColor='var(--primary)'">
                        <i class="<?=$m[1]?>" style="font-size:18px;color:var(--primary);"></i>
                        <span style="font-size:13px;font-weight:600;"><?=str_replace('_',' ',$m[0])?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="card-footer" style="display:flex;gap:10px;">
            <button class="btn btn-primary" style="flex:1;" onclick="proceedToGateway()">
                <i class="fas fa-arrow-right"></i> Proceed to Pay
            </button>
            <button class="btn btn-outline" onclick="closePayModal()">Cancel</button>
        </div>
    </div>
</div>

<?php include 'partials/footer.php'; ?>
<script>
var currentFeeId = 0, currentAmount = 0;

function initiatePayment(feeId, amount, feeType) {
    currentFeeId   = feeId;
    currentAmount  = amount;
    document.getElementById('payFeeType').textContent = feeType;
    document.getElementById('payAmount').textContent  = '₹' + parseFloat(amount).toLocaleString('en-IN', {minimumFractionDigits:2});
    document.getElementById('paymentModal').style.display = 'flex';
}
function closePayModal() {
    document.getElementById('paymentModal').style.display = 'none';
}

function proceedToGateway() {
    var methodEl = document.querySelector('input[name="payment_method"]:checked');
    if (!methodEl) { alert('Please select a payment method.'); return; }

    var method = methodEl.value;
    var fd = new FormData();
    fd.append('action','initiate');
    fd.append('fee_id', currentFeeId);
    fd.append('amount', currentAmount);
    fd.append('payment_method', method);

    fetch('../php/payment_handler.php', { method:'POST', body: fd })
    .then(r=>r.json())
    .then(data=>{
        if (data.success) {
            window.location = data.redirect;
        } else {
            alert(data.message || 'Error initiating payment.');
        }
    });
}
</script>
</body>
</html>
