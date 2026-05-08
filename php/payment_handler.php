<?php
/**
 * Payment Handler - Simulate Payment Gateway for Fee Payments
 */
require_once '../includes/db.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// ----- INITIATE PAYMENT -----
if ($action === 'initiate') {
    requireLogin();
    $student_id    = (int)$_SESSION['student_id'];
    $fee_id        = (int)$_POST['fee_id'];
    $amount        = (float)$_POST['amount'];
    $payment_method= $conn->real_escape_string($_POST['payment_method'] ?? 'UPI');

    // Validate fee belongs to student
    $fee = $conn->query("SELECT f.*, e.id as enrollment_id FROM fees f
                         JOIN enrollments e ON f.enrollment_id=e.id
                         WHERE f.id=$fee_id AND f.student_id=$student_id AND f.status IN ('Pending','Overdue')")->fetch_assoc();
    if (!$fee) {
        echo json_encode(['success'=>false,'message'=>'Invalid fee or already paid.']);
        exit;
    }

    // Generate order/transaction reference
    $order_id = 'METI-ORD-' . strtoupper(uniqid());
    $_SESSION['pending_payment'] = [
        'order_id'      => $order_id,
        'fee_id'        => $fee_id,
        'student_id'    => $student_id,
        'enrollment_id' => $fee['enrollment_id'],
        'amount'        => $amount,
        'method'        => $payment_method,
    ];

    echo json_encode([
        'success'  => true,
        'order_id' => $order_id,
        'amount'   => $amount,
        'gateway'  => 'METI-PAY-DEMO',
        'message'  => 'Payment initiated',
        'redirect' => '../portal/payment_gateway.php?order=' . $order_id
    ]);
    exit;
}

// ----- PROCESS PAYMENT (Called after gateway callback) -----
if ($action === 'process') {
    requireLogin();
    $order_id  = $conn->real_escape_string($_POST['order_id'] ?? '');
    $txn_id    = $conn->real_escape_string($_POST['transaction_id'] ?? 'TXN' . strtoupper(uniqid()));
    $status    = $_POST['status'] ?? 'Success';

    if (!isset($_SESSION['pending_payment']) || $_SESSION['pending_payment']['order_id'] !== $order_id) {
        echo json_encode(['success'=>false,'message'=>'Invalid or expired payment session.']);
        exit;
    }

    $pp = $_SESSION['pending_payment'];

    if ($status === 'Success') {
        $receipt_no    = 'METI/REC/' . date('Y') . '/' . strtoupper(uniqid());
        $student_id    = (int)$pp['student_id'];
        $enrollment_id = (int)$pp['enrollment_id'];
        $fee_id        = (int)$pp['fee_id'];
        $amount        = (float)$pp['amount'];
        $method        = $conn->real_escape_string($pp['method']);
        $gateway       = 'METI-PAY-DEMO';

        // Update fee status
        $conn->query("UPDATE fees SET status='Paid' WHERE id=$fee_id");

        // Record payment
        $conn->query("INSERT INTO fee_payments
            (student_id,enrollment_id,fee_id,receipt_number,amount,payment_method,transaction_id,payment_gateway,status,payment_date)
            VALUES ($student_id,$enrollment_id,$fee_id,'$receipt_no',$amount,'$method','$txn_id','$gateway','Success',NOW())");

        $payment_id = $conn->insert_id;

        // Notify student
        $conn->query("INSERT INTO notifications (student_id,title,message,type)
            VALUES ($student_id,'Payment Successful','Your payment of ₹".number_format($amount,2)." has been received. Receipt No: $receipt_no','success')");

        unset($_SESSION['pending_payment']);

        echo json_encode([
            'success'    => true,
            'message'    => 'Payment successful!',
            'receipt_no' => $receipt_no,
            'payment_id' => $payment_id,
            'redirect'   => '../portal/fees.php?paid=1&receipt=' . urlencode($receipt_no)
        ]);
    } else {
        // Record failed payment
        $student_id    = (int)$pp['student_id'];
        $enrollment_id = (int)$pp['enrollment_id'];
        $fee_id        = (int)$pp['fee_id'];
        $amount        = (float)$pp['amount'];
        $method        = $conn->real_escape_string($pp['method']);
        $conn->query("INSERT INTO fee_payments
            (student_id,enrollment_id,fee_id,amount,payment_method,transaction_id,status,payment_date)
            VALUES ($student_id,$enrollment_id,$fee_id,$amount,'$method','$txn_id','Failed',NOW())");
        unset($_SESSION['pending_payment']);
        echo json_encode(['success'=>false,'message'=>'Payment failed.','redirect'=>'../portal/fees.php?failed=1']);
    }
    exit;
}

// ----- GET PAYMENT HISTORY -----
if ($action === 'history') {
    requireLogin();
    $student_id = (int)$_SESSION['student_id'];
    $payments   = $conn->query("SELECT fp.*, f.fee_type FROM fee_payments fp
                                LEFT JOIN fees f ON fp.fee_id=f.id
                                WHERE fp.student_id=$student_id AND fp.status='Success'
                                ORDER BY fp.payment_date DESC LIMIT 20");
    $data = [];
    while ($p = $payments->fetch_assoc()) $data[] = $p;
    echo json_encode(['success'=>true,'payments'=>$data]);
    exit;
}

echo json_encode(['success'=>false,'message'=>'Invalid action.']);
