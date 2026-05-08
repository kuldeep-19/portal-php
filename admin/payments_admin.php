<?php
require_once '../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$msg = ''; $msg_type = 'success';

// Filters
$sel_student = isset($_GET['student']) ? (int)$_GET['student'] : 0;
$sel_status  = $conn->real_escape_string($_GET['pay_status'] ?? '');
$sel_method  = $conn->real_escape_string($_GET['method'] ?? '');
$date_from   = $conn->real_escape_string($_GET['date_from'] ?? date('Y-m-01'));
$date_to     = $conn->real_escape_string($_GET['date_to']   ?? date('Y-m-d'));

// Mark as refunded
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'refund') {
    $pid = (int)$_POST['payment_id'];
    $conn->query("UPDATE fee_payments SET status='Refunded' WHERE id=$pid");
    $msg = 'Payment marked as refunded.'; $msg_type = 'warning';
}

// Summary
$summary = $conn->query("SELECT 
    SUM(CASE WHEN status='Success' THEN amount ELSE 0 END) as total_collected,
    SUM(CASE WHEN status='Pending' THEN amount ELSE 0 END) as total_pending,
    SUM(CASE WHEN status='Refunded' THEN amount ELSE 0 END) as total_refunded,
    COUNT(CASE WHEN status='Success' THEN 1 END) as success_count,
    COUNT(CASE WHEN status='Failed' THEN 1 END) as failed_count
    FROM fee_payments
    WHERE DATE(payment_date) BETWEEN '$date_from' AND '$date_to'")->fetch_assoc();

// Payment method breakdown
$method_stats = $conn->query("SELECT payment_method, COUNT(*) as cnt, SUM(amount) as total 
    FROM fee_payments WHERE status='Success' AND DATE(payment_date) BETWEEN '$date_from' AND '$date_to'
    GROUP BY payment_method ORDER BY total DESC");

// Students list for dropdown
$students_list = $conn->query("SELECT s.id, s.full_name, e.roll_number FROM students s
    LEFT JOIN enrollments e ON e.student_id=s.id AND e.status='active'
    ORDER BY s.full_name LIMIT 500");

// Build WHERE
$where = "WHERE fp.payment_date BETWEEN '$date_from 00:00:00' AND '$date_to 23:59:59'";
if ($sel_student) $where .= " AND fp.student_id=$sel_student";
if ($sel_status)  $where .= " AND fp.status='$sel_status'";
if ($sel_method)  $where .= " AND fp.payment_method='$sel_method'";

// Payments list
$payments = $conn->query("SELECT fp.*, s.full_name, e.roll_number, f.fee_type
    FROM fee_payments fp
    JOIN students s ON fp.student_id=s.id
    LEFT JOIN enrollments e ON fp.enrollment_id=e.id
    LEFT JOIN fees f ON fp.fee_id=f.id
    $where
    ORDER BY fp.payment_date DESC LIMIT 200");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Payments - METI Admin</title>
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
    <div class="page-title"><div class="page-icon"><i class="fas fa-credit-card"></i></div> Payment Transactions</div>
    <button class="btn btn-success btn-sm" onclick="window.print()"><i class="fas fa-print"></i> Print Report</button>
</div>

<!-- STATS -->
<div class="stats-grid mb-3" style="grid-template-columns:repeat(5,1fr);">
    <div class="stat-card success"><div class="stat-icon"><i class="fas fa-rupee-sign"></i></div>
        <div class="stat-info"><h3>₹<?=number_format($summary['total_collected']??0)?></h3><p>Collected</p></div></div>
    <div class="stat-card warning"><div class="stat-icon"><i class="fas fa-clock"></i></div>
        <div class="stat-info"><h3>₹<?=number_format($summary['total_pending']??0)?></h3><p>Pending</p></div></div>
    <div class="stat-card danger"><div class="stat-icon"><i class="fas fa-undo"></i></div>
        <div class="stat-info"><h3>₹<?=number_format($summary['total_refunded']??0)?></h3><p>Refunded</p></div></div>
    <div class="stat-card"><div class="stat-icon"><i class="fas fa-check-circle"></i></div>
        <div class="stat-info"><h3><?=$summary['success_count']??0?></h3><p>Successful</p></div></div>
    <div class="stat-card danger"><div class="stat-icon"><i class="fas fa-times-circle"></i></div>
        <div class="stat-info"><h3><?=$summary['failed_count']??0?></h3><p>Failed</p></div></div>
</div>

<!-- METHOD BREAKDOWN -->
<?php if($method_stats && $method_stats->num_rows > 0): ?>
<div class="card mb-3">
    <div class="card-header"><i class="fas fa-chart-pie"></i> Payment Method Breakdown</div>
    <div class="card-body" style="display:flex;gap:15px;flex-wrap:wrap;">
        <?php
        $colors = ['UPI'=>'#4CAF50','Credit_Card'=>'#2196F3','Debit_Card'=>'#03A9F4','Net_Banking'=>'#9C27B0','Wallet'=>'#FF9800','Cash'=>'#607D8B','DD'=>'#795548'];
        while($m=$method_stats->fetch_assoc()):
            $color = $colors[$m['payment_method']] ?? '#999';
        ?>
        <div style="background:#f8f9fa;border-radius:10px;padding:15px 20px;text-align:center;min-width:130px;border-left:4px solid <?=$color?>;">
            <div style="font-weight:700;font-size:18px;color:<?=$color?>"><?=$m['cnt']?></div>
            <div style="font-size:12px;color:var(--gray);"><?=str_replace('_',' ',$m['payment_method'])?></div>
            <div style="font-size:13px;font-weight:600;color:var(--dark);">₹<?=number_format($m['total'])?></div>
        </div>
        <?php endwhile; ?>
    </div>
</div>
<?php endif; ?>

<!-- FILTERS -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" style="display:flex;gap:15px;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="margin:0;flex:2;min-width:180px;">
                <label class="form-label">Student</label>
                <select name="student" class="form-control">
                    <option value="">All Students</option>
                    <?php while($s=$students_list->fetch_assoc()): ?>
                    <option value="<?=$s['id']?>" <?=$sel_student==$s['id']?'selected':''?>>
                        <?=htmlspecialchars($s['full_name'])?><?=$s['roll_number']?' ('.$s['roll_number'].')':''?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:130px;">
                <label class="form-label">Status</label>
                <select name="pay_status" class="form-control">
                    <option value="">All</option>
                    <?php foreach(['Success','Failed','Pending','Refunded'] as $s): ?>
                    <option value="<?=$s?>" <?=$sel_status===$s?'selected':''?>><?=$s?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:130px;">
                <label class="form-label">Method</label>
                <select name="method" class="form-control">
                    <option value="">All</option>
                    <?php foreach(['UPI','Credit_Card','Debit_Card','Net_Banking','Wallet','Cash','DD'] as $m): ?>
                    <option value="<?=$m?>" <?=$sel_method===$m?'selected':''?>><?=str_replace('_',' ',$m)?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;min-width:140px;">
                <label class="form-label">From</label>
                <input type="date" name="date_from" class="form-control" value="<?=htmlspecialchars($date_from)?>">
            </div>
            <div class="form-group" style="margin:0;min-width:140px;">
                <label class="form-label">To</label>
                <input type="date" name="date_to" class="form-control" value="<?=htmlspecialchars($date_to)?>">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
            <a href="payments_admin.php" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<!-- PAYMENTS TABLE -->
<div class="card">
    <div class="card-header"><i class="fas fa-list"></i> Transaction History</div>
    <div class="table-responsive">
    <table class="table table-hover">
        <thead><tr>
            <th>#</th><th>Receipt No</th><th>Student</th><th>Roll No</th>
            <th>Fee Type</th><th>Amount</th><th>Method</th>
            <th>Transaction ID</th><th>Date</th><th>Status</th><th>Action</th>
        </tr></thead>
        <tbody>
        <?php
        $badge = ['Success'=>'success','Failed'=>'danger','Pending'=>'warning','Refunded'=>'secondary'];
        $i = 1;
        if ($payments && $payments->num_rows > 0):
            while($p = $payments->fetch_assoc()):
        ?>
        <tr>
            <td><?=$i++?></td>
            <td style="font-size:11px;font-family:monospace;"><?=htmlspecialchars($p['receipt_number']??'—')?></td>
            <td><strong><?=htmlspecialchars($p['full_name'])?></strong></td>
            <td><?=htmlspecialchars($p['roll_number']??'—')?></td>
            <td><?=str_replace('_',' ',$p['fee_type']??'—')?></td>
            <td><strong style="color:var(--success);">₹<?=number_format($p['amount'],2)?></strong></td>
            <td><span class="badge badge-secondary"><?=str_replace('_',' ',$p['payment_method'])?></span></td>
            <td style="font-size:11px;font-family:monospace;"><?=htmlspecialchars($p['transaction_id']??'—')?></td>
            <td style="font-size:12px;"><?=$p['payment_date']?date('d M Y H:i',strtotime($p['payment_date'])):'-'?></td>
            <td><span class="badge badge-<?=$badge[$p['status']]??'secondary'?>"><?=$p['status']?></span></td>
            <td>
                <?php if($p['status']==='Success'): ?>
                <a href="receipt.php?id=<?=$p['id']?>" class="btn btn-info btn-sm" target="_blank"><i class="fas fa-receipt"></i></a>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Refund this payment?')">
                    <input type="hidden" name="action" value="refund">
                    <input type="hidden" name="payment_id" value="<?=$p['id']?>">
                    <button class="btn btn-warning btn-sm"><i class="fas fa-undo"></i></button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="11" class="text-center" style="padding:30px;color:var(--gray);">No payment records found for selected filters.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

</main>
</div>
<?php include '../portal/partials/footer.php'; ?>
</body></html>
