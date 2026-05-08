<?php
// Admin receipt page
require_once '../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$payment = $conn->query("SELECT fp.*, s.full_name, s.email, s.mobile,
    e.roll_number, c.course_name, f.fee_type
    FROM fee_payments fp
    JOIN students s ON fp.student_id=s.id
    LEFT JOIN enrollments e ON fp.enrollment_id=e.id
    LEFT JOIN courses c ON e.course_id=c.id
    LEFT JOIN fees f ON fp.fee_id=f.id
    WHERE fp.id=$payment_id")->fetch_assoc();

if (!$payment) { header('Location: payments_admin.php'); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt #<?=htmlspecialchars($payment['receipt_number']??$payment_id)?></title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
@media print { .no-print{display:none!important} body{background:white!important} }
.receipt-wrap{max-width:680px;margin:30px auto;background:white;border-radius:16px;box-shadow:0 5px 30px rgba(0,0,0,.12);overflow:hidden;}
.rh{background:linear-gradient(135deg,#003087,#c8102e);color:white;padding:28px 32px;}
.rb{padding:28px 32px;}
.info-row{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px dashed #e9ecef;font-size:14px;}
.info-row:last-child{border-bottom:none;}
.il{color:var(--gray);font-weight:500;}
.iv{font-weight:600;color:var(--dark);text-align:right;}
.stamp{border:3px solid var(--success);color:var(--success);border-radius:10px;padding:6px 18px;display:inline-block;font-weight:800;font-size:15px;transform:rotate(-5deg);}
</style>
</head>
<body style="background:#f0f4f8;padding:20px;">
<div class="no-print" style="max-width:680px;margin:0 auto 15px;display:flex;gap:10px;justify-content:flex-end;">
    <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fas fa-print"></i> Print</button>
    <a href="payments_admin.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
</div>
<div class="receipt-wrap">
    <div class="rh">
        <div style="display:flex;align-items:center;gap:15px;margin-bottom:18px;">
            <div style="width:50px;height:50px;background:rgba(255,255,255,.15);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:24px;">⚓</div>
            <div>
                <div style="font-size:17px;font-weight:700;">METI - Cochin Shipyard Limited</div>
                <div style="font-size:12px;opacity:.75;">Marine Engineering Training Institute | DG Shipping Approved</div>
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:flex-end;">
            <div>
                <div style="font-size:20px;font-weight:800;text-transform:uppercase;letter-spacing:2px;">Payment Receipt</div>
                <div style="font-size:12px;opacity:.75;">Official Fee Payment Acknowledgement</div>
            </div>
            <?php if($payment['status']==='Success'): ?>
            <div class="stamp">✓ PAID</div>
            <?php endif; ?>
        </div>
    </div>
    <div class="rb">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
            <div>
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--gray);margin-bottom:5px;">Receipt No.</div>
                <div style="font-family:monospace;font-size:14px;font-weight:700;color:var(--primary-dark);"><?=htmlspecialchars($payment['receipt_number']??'N/A')?></div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--gray);margin-bottom:5px;">Date</div>
                <div style="font-weight:700;"><?=$payment['payment_date']?date('d M Y, h:i A',strtotime($payment['payment_date'])):'—'?></div>
            </div>
        </div>
        <div style="background:linear-gradient(135deg,#003087,#c8102e);color:white;border-radius:12px;padding:20px;text-align:center;margin-bottom:20px;">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:2px;opacity:.8;margin-bottom:5px;">Amount Paid</div>
            <div style="font-size:40px;font-weight:900;">₹<?=number_format($payment['amount'],2)?></div>
        </div>
        <div style="background:#f8f9fa;border-radius:10px;padding:18px;margin-bottom:18px;">
            <div style="font-size:12px;font-weight:700;color:var(--gray);text-transform:uppercase;margin-bottom:12px;"><i class="fas fa-user"></i> Student Details</div>
            <div class="info-row"><span class="il">Name</span><span class="iv"><?=htmlspecialchars($payment['full_name'])?></span></div>
            <div class="info-row"><span class="il">Roll No.</span><span class="iv"><?=htmlspecialchars($payment['roll_number']??'N/A')?></span></div>
            <div class="info-row"><span class="il">Course</span><span class="iv"><?=htmlspecialchars($payment['course_name']??'N/A')?></span></div>
            <div class="info-row"><span class="il">Mobile</span><span class="iv"><?=htmlspecialchars($payment['mobile'])?></span></div>
        </div>
        <div style="background:#f8f9fa;border-radius:10px;padding:18px;">
            <div style="font-size:12px;font-weight:700;color:var(--gray);text-transform:uppercase;margin-bottom:12px;"><i class="fas fa-credit-card"></i> Transaction Details</div>
            <div class="info-row"><span class="il">Transaction ID</span><span class="iv" style="font-family:monospace;font-size:12px;"><?=htmlspecialchars($payment['transaction_id']??'—')?></span></div>
            <div class="info-row"><span class="il">Payment Method</span><span class="iv"><?=str_replace('_',' ',$payment['payment_method'])?></span></div>
            <div class="info-row"><span class="il">Fee Type</span><span class="iv"><?=str_replace('_',' ',$payment['fee_type']??'N/A')?></span></div>
            <div class="info-row"><span class="il">Status</span><span class="iv" style="color:<?=$payment['status']==='Success'?'var(--success)':'var(--danger)'?>;font-weight:800;"><?=$payment['status']?></span></div>
        </div>
    </div>
    <div style="background:#f8f9fa;padding:15px 28px;font-size:12px;color:var(--gray);text-align:center;border-top:1px solid var(--border);">
        METI – Cochin Shipyard Limited | Perumanoor P.O., Kochi – 682 015 | meti@csl.in | +91-484-2501234<br>
        Generated: <?=date('d M Y H:i:s')?>
    </div>
</div>
</body>
</html>
