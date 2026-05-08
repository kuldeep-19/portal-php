<?php
/**
 * OTP Handler - Send & Verify OTP for registration/login
 * Endpoint: php/otp_handler.php
 */
require_once '../includes/db.php';
header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

if ($action === 'send_otp') {
    $mobile = preg_replace('/[^0-9]/', '', $_POST['mobile'] ?? '');
    $email  = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);

    if (strlen($mobile) !== 10) {
        echo json_encode(['success' => false, 'message' => 'Invalid mobile number.']);
        exit;
    }

    // Generate 6-digit OTP
    $otp    = str_pad(rand(100000, 999999), 6, '0', STR_PAD_LEFT);
    $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));

    // Check if student exists (for login OTP)
    $type = $_POST['type'] ?? 'register';
    if ($type === 'login') {
        $m = $conn->real_escape_string($mobile);
        $student = $conn->query("SELECT id FROM students WHERE mobile='$m'")->fetch_assoc();
        if (!$student) {
            echo json_encode(['success' => false, 'message' => 'Mobile number not registered.']);
            exit;
        }
        $conn->query("UPDATE students SET otp='$otp', otp_expiry='$expiry' WHERE mobile='$m'");
    } else {
        // Store OTP in session for registration
        $_SESSION['reg_otp']        = $otp;
        $_SESSION['reg_otp_expiry'] = $expiry;
        $_SESSION['reg_mobile']     = $mobile;
        $_SESSION['reg_email']      = $email;
    }

    // In production: Send via SMS gateway (e.g., MSG91, TextLocal)
    // For demo, we return the OTP in response (REMOVE IN PRODUCTION)
    $demo_mode = true;

    if ($demo_mode) {
        echo json_encode([
            'success'  => true,
            'message'  => "OTP sent to mobile +91$mobile. (Demo: $otp)",
            'demo_otp' => $otp  // REMOVE IN PRODUCTION
        ]);
    } else {
        // Real SMS sending would go here
        // send_sms($mobile, "Your METI OTP is: $otp. Valid for 10 minutes.");
        echo json_encode(['success' => true, 'message' => "OTP sent to +91$mobile"]);
    }
    exit;
}

if ($action === 'verify_otp') {
    $otp    = preg_replace('/[^0-9]/', '', $_POST['otp'] ?? '');
    $mobile = preg_replace('/[^0-9]/', '', $_POST['mobile'] ?? '');
    $type   = $_POST['type'] ?? 'register';

    if ($type === 'register') {
        // Verify against session OTP
        if (!isset($_SESSION['reg_otp'])) {
            echo json_encode(['success' => false, 'message' => 'No OTP requested. Please request again.']);
            exit;
        }
        if (strtotime($_SESSION['reg_otp_expiry']) < time()) {
            unset($_SESSION['reg_otp'], $_SESSION['reg_otp_expiry']);
            echo json_encode(['success' => false, 'message' => 'OTP expired. Please request a new one.']);
            exit;
        }
        if ($_SESSION['reg_otp'] !== $otp) {
            echo json_encode(['success' => false, 'message' => 'Invalid OTP. Please try again.']);
            exit;
        }
        $_SESSION['otp_verified']    = true;
        $_SESSION['verified_mobile'] = $mobile;
        unset($_SESSION['reg_otp'], $_SESSION['reg_otp_expiry']);
        echo json_encode(['success' => true, 'message' => 'OTP verified successfully!']);
        exit;
    }

    if ($type === 'login') {
        $m   = $conn->real_escape_string($mobile);
        $now = date('Y-m-d H:i:s');
        $row = $conn->query("SELECT id, otp, otp_expiry, full_name, status FROM students WHERE mobile='$m'")->fetch_assoc();

        if (!$row) {
            echo json_encode(['success' => false, 'message' => 'Student not found.']);
            exit;
        }
        if ($row['status'] !== 'active') {
            echo json_encode(['success' => false, 'message' => 'Account is not active.']);
            exit;
        }
        if ($row['otp'] !== $otp) {
            echo json_encode(['success' => false, 'message' => 'Invalid OTP.']);
            exit;
        }
        if (strtotime($row['otp_expiry']) < time()) {
            echo json_encode(['success' => false, 'message' => 'OTP expired.']);
            exit;
        }
        // Login
        $conn->query("UPDATE students SET otp=NULL, otp_expiry=NULL WHERE id={$row['id']}");
        $_SESSION['student_id']   = $row['id'];
        $_SESSION['student_name'] = $row['full_name'];
        echo json_encode(['success' => true, 'message' => 'Login successful!', 'redirect' => '../portal/dashboard.php']);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown request.']);
    exit;
}

if ($action === 'verify_email_otp') {
    // Email OTP verification for registration
    $input_otp = preg_replace('/[^0-9]/', '', $_POST['otp'] ?? '');
    $email     = $_POST['email'] ?? '';

    if (!isset($_SESSION['email_otp']) || !isset($_SESSION['email_otp_expiry'])) {
        echo json_encode(['success' => false, 'message' => 'No OTP requested.']);
        exit;
    }
    if (strtotime($_SESSION['email_otp_expiry']) < time()) {
        unset($_SESSION['email_otp']);
        echo json_encode(['success' => false, 'message' => 'OTP expired.']);
        exit;
    }
    if ($_SESSION['email_otp'] !== $input_otp) {
        echo json_encode(['success' => false, 'message' => 'Invalid OTP.']);
        exit;
    }
    $_SESSION['email_otp_verified'] = true;
    $_SESSION['verified_email']     = $email;
    unset($_SESSION['email_otp'], $_SESSION['email_otp_expiry']);
    echo json_encode(['success' => true, 'message' => 'Email verified!']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid action.']);
