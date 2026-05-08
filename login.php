<?php
require_once 'includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mobile   = sanitize($conn, $_POST['mobile'] ?? '');
    $password = $_POST['password'] ?? '';

    // Try password reset OTP login
    if (!empty($_POST['otp_login'])) {
        $otp = preg_replace('/[^0-9]/', '', $_POST['otp'] ?? '');
        $now = date('Y-m-d H:i:s');
        $m   = $conn->real_escape_string($mobile);
        $row = $conn->query("SELECT id, full_name, otp, otp_expiry, status FROM students WHERE mobile='$m'")->fetch_assoc();
        if (!$row) { $error = 'Mobile number not found.'; }
        elseif ($row['status'] !== 'active') { $error = 'Account not active.'; }
        elseif ($row['otp'] !== $otp) { $error = 'Invalid OTP.'; }
        elseif (strtotime($row['otp_expiry']) < time()) { $error = 'OTP expired. Request new one.'; }
        else {
            $conn->query("UPDATE students SET otp=NULL,otp_expiry=NULL WHERE id={$row['id']}");
            $_SESSION['student_id']   = $row['id'];
            $_SESSION['student_name'] = $row['full_name'];
            $student = $conn->query("SELECT email,photo FROM students WHERE id={$row['id']}")->fetch_assoc();
            $_SESSION['student_email'] = $student['email'] ?? '';
            $_SESSION['student_photo'] = $student['photo'] ?? '';
            redirect('portal/dashboard.php');
        }
    } else {
        $stmt = $conn->prepare("SELECT id, full_name, email, mobile, password, status, photo FROM students WHERE mobile = ?");
        $stmt->bind_param("s", $mobile);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            $student = $result->fetch_assoc();
            if ($student['status'] === 'blocked') {
                $error = 'Your account has been blocked. Contact admin.';
            } elseif (password_verify($password, $student['password'])) {
                $_SESSION['student_id']    = $student['id'];
                $_SESSION['student_name']  = $student['full_name'];
                $_SESSION['student_email'] = $student['email'];
                $_SESSION['student_photo'] = $student['photo'];
                redirect('portal/dashboard.php');
            } else {
                $error = 'Invalid mobile number or password.';
            }
        } else {
            $error = 'Invalid mobile number or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - METI Portal</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<div class="login-page">
    <div class="login-box">
        <div class="login-logo">
            <div class="logo-circle">⚓</div>
            <h2>METI Student Portal</h2>
            <p>Cochin Shipyard Limited — Marine Engineering Training Institute</p>
        </div>

        <div class="login-tabs">
            <div class="login-tab active" id="tabStudent">Student Login</div>
            <a href="admin/login.php" class="login-tab" style="text-decoration:none;color:inherit;">Admin / Staff</a>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['registered'])): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Registration successful! Please login.</div>
        <?php endif; ?>

        <?php if (isset($_GET['reset'])): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> Password reset successful! Please login.</div>
        <?php endif; ?>

        <!-- LOGIN TABS -->
        <div style="display:flex;gap:0;margin-bottom:20px;border:1px solid var(--border);border-radius:8px;overflow:hidden;">
            <button type="button" onclick="showTab('pwd')" id="btnPwd"
                style="flex:1;padding:10px;border:none;cursor:pointer;font-weight:600;font-size:13px;background:var(--primary);color:white;transition:all .2s;">
                <i class="fas fa-lock"></i> Password
            </button>
            <button type="button" onclick="showTab('otp')" id="btnOtp"
                style="flex:1;padding:10px;border:none;cursor:pointer;font-weight:600;font-size:13px;background:white;color:var(--gray);transition:all .2s;">
                <i class="fas fa-mobile-alt"></i> OTP Login
            </button>
        </div>

        <!-- PASSWORD LOGIN -->
        <div id="tabPwd">
        <form method="POST" action="login.php">
            <div class="form-group">
                <label class="form-label"><i class="fas fa-mobile-alt"></i> Mobile Number</label>
                <input type="tel" name="mobile" class="form-control" placeholder="Enter 10-digit mobile number"
                       value="<?= isset($_POST['mobile']) ? htmlspecialchars($_POST['mobile']) : '' ?>"
                       maxlength="10" pattern="[0-9]{10}" required autofocus>
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fas fa-lock"></i> Password</label>
                <div class="input-group">
                    <input type="password" name="password" id="loginPassword" class="form-control"
                           placeholder="Enter your password" required>
                    <button type="button" class="btn btn-primary" onclick="togglePwd('loginPassword','eyeIcon1')"
                            style="border-radius:0 6px 6px 0;padding:0 16px;">
                        <i class="fas fa-eye" id="eyeIcon1"></i>
                    </button>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;margin:-10px 0 18px;">
                <a href="forgot_password.php" style="font-size:13px;color:var(--primary);">Forgot Password?</a>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">
                <i class="fas fa-sign-in-alt"></i> Login to Portal
            </button>
        </form>
        </div>

        <!-- OTP LOGIN -->
        <div id="tabOtp" style="display:none;">
        <form method="POST" action="login.php">
            <input type="hidden" name="otp_login" value="1">
            <div class="form-group">
                <label class="form-label"><i class="fas fa-mobile-alt"></i> Registered Mobile Number</label>
                <input type="tel" name="mobile" id="otpMobile" class="form-control"
                       placeholder="Enter 10-digit mobile number"
                       maxlength="10" pattern="[0-9]{10}" required>
            </div>
            <div class="form-group">
                <label class="form-label"><i class="fas fa-key"></i> OTP</label>
                <div class="input-group">
                    <input type="text" name="otp" id="otpInput" class="form-control"
                           placeholder="Enter 6-digit OTP" maxlength="6" pattern="[0-9]{6}">
                    <button type="button" id="sendOtpBtn" onclick="sendLoginOtp()"
                            class="btn btn-primary" style="border-radius:0 6px 6px 0;white-space:nowrap;padding:0 14px;">
                        <i class="fas fa-paper-plane"></i> Send OTP
                    </button>
                </div>
                <div id="otpMsg" style="font-size:12px;margin-top:5px;"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">
                <i class="fas fa-sign-in-alt"></i> Login with OTP
            </button>
        </form>
        </div>

        <div class="divider"></div>
        <p class="text-center" style="font-size:13px;color:var(--gray);">
            New student? <a href="register.php" style="font-weight:700;">Register here</a>
        </p>
        <p class="text-center mt-1" style="font-size:12px;color:var(--gray);">
            <a href="index.php" style="color:var(--gray);"><i class="fas fa-arrow-left"></i> Back to Home</a>
        </p>
    </div>
</div>

<script>
function togglePwd(id, iconId) {
    var el = document.getElementById(id);
    var ic = document.getElementById(iconId);
    if (el.type === 'password') { el.type = 'text'; ic.className = 'fas fa-eye-slash'; }
    else { el.type = 'password'; ic.className = 'fas fa-eye'; }
}

function showTab(tab) {
    var isPwd = (tab === 'pwd');
    document.getElementById('tabPwd').style.display  = isPwd ? 'block' : 'none';
    document.getElementById('tabOtp').style.display  = isPwd ? 'none'  : 'block';
    document.getElementById('btnPwd').style.background = isPwd ? 'var(--primary)' : 'white';
    document.getElementById('btnPwd').style.color      = isPwd ? 'white' : 'var(--gray)';
    document.getElementById('btnOtp').style.background = isPwd ? 'white' : 'var(--primary)';
    document.getElementById('btnOtp').style.color      = isPwd ? 'var(--gray)' : 'white';
}

var otpTimer = null;
function sendLoginOtp() {
    var mobile = document.getElementById('otpMobile').value.trim();
    if (!/^[0-9]{10}$/.test(mobile)) {
        document.getElementById('otpMsg').innerHTML = '<span style="color:var(--danger);">Enter valid 10-digit mobile.</span>';
        return;
    }
    document.getElementById('sendOtpBtn').disabled = true;
    document.getElementById('otpMsg').innerHTML    = '<span style="color:var(--primary);">Sending OTP...</span>';

    fetch('php/otp_handler.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'action=send_otp&mobile='+mobile+'&type=login'
    })
    .then(r=>r.json())
    .then(data=>{
        if (data.success) {
            var msg = data.message;
            if (data.demo_otp) msg += ' <strong>(Demo OTP shown — remove in production)</strong>';
            document.getElementById('otpMsg').innerHTML = '<span style="color:var(--success);">'+msg+'</span>';
            startOtpCountdown();
        } else {
            document.getElementById('otpMsg').innerHTML = '<span style="color:var(--danger);">'+data.message+'</span>';
            document.getElementById('sendOtpBtn').disabled = false;
        }
    });
}

function startOtpCountdown() {
    var sec = 60;
    var btn = document.getElementById('sendOtpBtn');
    if (otpTimer) clearInterval(otpTimer);
    otpTimer = setInterval(function(){
        sec--;
        btn.textContent = 'Resend ('+sec+'s)';
        if (sec <= 0) {
            clearInterval(otpTimer);
            btn.disabled   = false;
            btn.innerHTML  = '<i class="fas fa-paper-plane"></i> Resend OTP';
        }
    }, 1000);
}
</script>
</body>
</html>
