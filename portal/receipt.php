<?php
/**
 * Fee Receipt / Payment Receipt Page
 */
require_once '../includes/db.php';
requireLogin();

$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$receipt_no = isset($_GET['receipt']) ? $conn->real_escape_string($_GET['receipt']) : '';

$student_id = $_SESSION['student_id'];

// Fetch payment
$payment = null;
if ($payment_id) {
    $payment = $conn->query("SELECT fp.*, s.full_name, s.email, s.mobile, s.aadhaar_number,
        e.roll_number, c.course_name, f.fee_type, f.due_date
        FROM fee_payments fp
        JOIN students s ON fp.student_id=s.id
        LEFT JOIN enrollments e ON fp.enrollment_id=e.id
        LEFT JOIN courses c ON e.course_id=c.id
        LEFT JOIN fees f ON fp.fee_id=f.id
        WHERE fp.id=$payment_id AND fp.student_id=$student_id")->fetch_assoc();
} elseif ($receipt_no) {
    $payment = $conn->query("SELECT fp.*, s.full_name, s.email, s.mobile, s.aadhaar_number,
        e.roll_number, c.course_name, f.fee_type, f.due_date
        FROM fee_payments fp
        JOIN students s ON fp.student_id=s.id
        LEFT JOIN enrollments e ON fp.enrollment_id=e.id
        LEFT JOIN courses c ON e.course_id=c.id
        LEFT JOIN fees f ON fp.fee_id=f.id
        WHERE fp.receipt_number='$receipt_no' AND fp.student_id=$student_id")->fetch_assoc();
}

if (!$payment) {
    header('Location: fees.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Payment Receipt - METI</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
@media print {
    .no-print { display:none !important; }
    body { background:white !important; }
    .receipt-wrap { box-shadow:none !important; max-width:100% !important; }
}
.receipt-wrap { max-width:680px; margin:30px auto; background:white; border-radius:16px; box-shadow:0 5px 30px rgba(0,0,0,0.12); overflow:hidden; }
.receipt-header { background:linear-gradient(135deg,#003087 0%,#c8102e 100%); color:white; padding:30px 35px; }
.receipt-logo { display:flex; align-items:center; gap:15px; margin-bottom:20px; }
.receipt-logo .anchor { width:55px; height:55px; background:rgba(255,255,255,0.15); border-radius:14px; display:flex; align-items:center; justify-content:center; font-size:26px; }
.receipt-body { padding:30px 35px; }
.receipt-title { font-size:22px; font-weight:800; text-transform:uppercase; letter-spacing:2px; opacity:0.9; margin-bottom:4px; }
.receipt-sub { font-size:13px; opacity:0.75; }
.info-row { display:flex; justify-content:space-between; padding:10px 0; border-bottom:1px dashed #e9ecef; font-size:14px; }
.info-row:last-child { border-bottom:none; }
.info-label { color:var(--gray); font-weight:500; }
.info-value { font-weight:600; color:var(--dark); text-align:right; }
.amount-box { background:linear-gradient(135deg,#003087,#c8102e); color:white; border-radius:14px; padding:22px 28px; text-align:center; margin:22px 0; }
.stamp { border:3px solid var(--success); color:var(--success); border-radius:10px; padding:8px 20px; display:inline-block; font-weight:800; font-size:16px; transform:rotate(-5deg); margin:15px 0; }
.receipt-footer { background:#f8f9fa; padding:18px 35px; font-size:12px; color:var(--gray); text-align:center; }
.watermark { position:absolute; font-size:80px; font-weight:900; color:rgba(0,48,135,0.04); transform:rotate(-30deg); top:200px; left:50%; transform:translate(-50%,-50%) rotate(-30deg); pointer-events:none; }
</style>
</head>
<body style="background:#f0f4f8; padding:20px;">

<!-- Action Buttons (no print) -->
<div class="no-print" style="max-width:680px;margin:0 auto 15px;display:flex;gap:10px;justify-content:flex-end;">
    <button onclick="window.print()" class="btn btn-primary btn-sm"><i class="fas fa-print"></i> Print Receipt</button>
    <a href="fees.php" class="btn btn-outline btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<div class="receipt-wrap" style="position:relative;">
    <div class="watermark">PAID</div>

    <!-- HEADER -->
    <div class="receipt-header">
        <div class="receipt-logo">
            <div class="anchor">⚓</div>
            <div>
                <div style="font-size:18px;font-weight:700;">METI - Cochin Shipyard Limited</div>
                <div style="font-size:12px;opacity:0.75;">Marine Engineering Training Institute</div>
                <div style="font-size:11px;opacity:0.65;">Perumanoor P.O., Kochi - 682 015, Kerala | DG Shipping Approved</div>
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:flex-end;">
            <div>
                <div class="receipt-title">Payment Receipt</div>
                <div class="receipt-sub">Official Fee Payment Acknowledgement</div>
            </div>
            <?php if($payment['status'] === 'Success'): ?>
            <div class="stamp">✓ PAID</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- BODY -->
    <div class="receipt-body">

        <!-- RECEIPT INFO -->
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:22px;">
            <div>
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--gray);margin-bottom:6px;">Receipt Number</div>
                <div style="font-family:monospace;font-size:14px;font-weight:700;color:var(--primary-dark);"><?=htmlspecialchars($payment['receipt_number']??'N/A')?></div>
            </div>
            <div style="text-align:right;">
                <div style="font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--gray);margin-bottom:6px;">Payment Date</div>
                <div style="font-size:14px;font-weight:700;"><?=$payment['payment_date']?date('d F Y, h:i A',strtotime($payment['payment_date'])):'—'?></div>
            </div>
        </div>

        <!-- AMOUNT BOX -->
        <div class="amount-box">
            <div style="font-size:12px;text-transform:uppercase;letter-spacing:2px;opacity:0.8;margin-bottom:6px;">Amount Paid</div>
            <div style="font-size:42px;font-weight:900;">₹<?=number_format($payment['amount'],2)?></div>
            <div style="font-size:12px;opacity:0.75;margin-top:4px;">
                <?=str_replace('_',' ',$payment['fee_type']??'Fee Payment')?>
            </div>
        </div>

        <!-- STUDENT DETAILS -->
        <div style="background:#f8f9fa;border-radius:12px;padding:20px;margin-bottom:20px;">
            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--gray);margin-bottom:14px;">
                <i class="fas fa-user-graduate"></i> Student Details
            </div>
            <div class="info-row"><span class="info-label">Student Name</span><span class="info-value"><?=htmlspecialchars($payment['full_name'])?></span></div>
            <div class="info-row"><span class="info-label">Roll Number</span><span class="info-value"><?=htmlspecialchars($payment['roll_number']??'N/A')?></span></div>
            <div class="info-row"><span class="info-label">Course</span><span class="info-value"><?=htmlspecialchars($payment['course_name']??'N/A')?></span></div>
            <div class="info-row"><span class="info-label">Mobile</span><span class="info-value"><?=htmlspecialchars($payment['mobile'])?></span></div>
            <div class="info-row"><span class="info-label">Email</span><span class="info-value"><?=htmlspecialchars($payment['email'])?></span></div>
        </div>

        <!-- PAYMENT DETAILS -->
        <div style="background:#f8f9fa;border-radius:12px;padding:20px;">
            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:1px;color:var(--gray);margin-bottom:14px;">
                <i class="fas fa-credit-card"></i> Transaction Details
            </div>
            <div class="info-row"><span class="info-label">Transaction ID</span><span class="info-value" style="font-family:monospace;font-size:12px;"><?=htmlspecialchars($payment['transaction_id']??'—')?></span></div>
            <div class="info-row"><span class="info-label">Payment Method</span><span class="info-value"><?=str_replace('_',' ',$payment['payment_method'])?></span></div>
            <div class="info-row"><span class="info-label">Payment Gateway</span><span class="info-value"><?=htmlspecialchars($payment['payment_gateway']??'Online')?></span></div>
            <div class="info-row"><span class="info-label">Fee Type</span><span class="info-value"><?=str_replace('_',' ',$payment['fee_type']??'N/A')?></span></div>
            <div class="info-row">
                <span class="info-label">Status</span>
                <span class="info-value">
                    <span style="color:<?=$payment['status']==='Success'?'var(--success)':'var(--danger)'?>;font-weight:800;">
                        <?=$payment['status']?>
                    </span>
                </span>
            </div>
        </div>

        <!-- NOTE -->
        <div style="margin-top:20px;padding:14px;background:#fff3cd;border-radius:10px;font-size:12px;color:#856404;">
            <i class="fas fa-info-circle"></i>
            This is an electronically generated receipt and is valid without signature.
            For any queries, contact the Accounts Department at <strong>meti@csl.in</strong> or <strong>+91-484-2501234</strong>.
        </div>
    </div>

    <!-- FOOTER -->
    <div class="receipt-footer">
        <p>Marine Engineering Training Institute (METI) — Cochin Shipyard Limited</p>
        <p>A Government of India Enterprise | Perumanoor P.O., Kochi - 682 015, Kerala, India</p>
        <p style="margin-top:6px;">© <?=date('Y')?> Cochin Shipyard Limited. This receipt was generated on <?=date('d M Y H:i:s')?></p>
    </div>
</div>

</body>
</html>
