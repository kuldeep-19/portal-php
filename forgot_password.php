<?php
require_once 'includes/db.php';

$error  = '';
$step   = 1; // 1=enter mobile, 2=verify otp, 3=new password
$mobile = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $step = (int)($_POST['step'] ?? 1);

    if ($step === 1) {
        $mobile = preg_replace('/[^0-9]/', '', $_POST['mobile'] ?? '');
        if (strlen($mobile) !== 10) { $error = 'Enter a valid 10-digit mobile number.'; $step = 1; }
        else {
            $m = $conn->real_escape_string($mobile);
            $student = $conn->query("SELECT id FROM students WHERE mobile='$m' AND status='active'")->fetch_assoc();
            if (!$student) { $error = 'Mobile number not found or account inactive.'; $step = 1; }
            else {
                $otp    = str_pad(rand(100000, 999999), 6, '0', STR_PAD_LEFT);
                $expiry = date('Y-m-d H:i:s', strtotime('+10 minutes'));
                $conn->query("UPDATE students SET otp='$otp', otp_expiry='$expiry' WHERE mobile='$m'");
                $_SESSION['fp_mobile'] = $mobile;
                $_SESSION['fp_otp']    = $otp;
                $_SESSION['fp_expiry'] = $expiry;
                $step = 2;
                $error = "OTP sent to +91$mobile. (Demo: $otp)";
            }
        }
    }

    elseif ($step === 2) {
        $mobile = $_SESSION['fp_mobile'] ?? '';
        $otp    = preg_replace('/[^0-9]/', '', $_POST['otp'] ?? '');
        if (!isset($_SESSION['fp_otp'])) { $error = 'Session expired. Start again.'; $step = 1; }
        elseif (strtotime($_SESSION['fp_expiry']) < time()) { $error = 'OTP expired.'; $step = 1; unset($_SESSION['fp_otp'],$_SESSION['fp_mobile']); }
        elseif ($_SESSION['fp_otp'] !== $otp) { $error = 'Invalid OTP.'; $step = 2; }
        else { $_SESSION['fp_verified'] = true; $step = 3; }
    }

    elseif ($step === 3) {
        $mobile = $_SESSION['fp_mobile'] ?? '';
        if (!isset($_SESSION['fp_verified']) || !$_SESSION['fp_verified']) {
            $error = 'Session invalid.'; $step = 1;
        } else {
            $pass1 = $_POST['password'] ?? '';
            $pass2 = $_POST['confirm_password'] ?? '';
            if (strlen($pass1) < 8) { $error = 'Password must be at least 8 characters.'; $step = 3; }
            elseif ($pass1 !== $pass2) { $error = 'Passwords do not match.'; $step = 3; }
            elseif (!preg_match('/[A-Z]/', $pass1) || !preg_match('/[0-9]/', $pass1) || !preg_match('/[^A-Za-z0-9]/', $pass1)) {
                $error = 'Password must include uppercase, number and special character.'; $step = 3;
            } else {
                $hash = password_hash($pass1, PASSWORD_BCRYPT);
                $m    = $conn->real_escape_string($mobile);
                $conn->query("UPDATE students SET password='$hash', otp=NULL, otp_expiry=NULL WHERE mobile='$m'");
                unset($_SESSION['fp_mobile'],$_SESSION['fp_otp'],$_SESSION['fp_expiry'],$_SESSION['fp_verified']);
                header('Location: login.php?reset=1');
                exit;
            }
        }
    }
} else {
    $mobile = $_SESSION['fp_mobile'] ?? '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Forgot Password - METI Portal</title>
<link rel="stylesheet" href="css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<div class="login-page">
<div class="login-box">
    <div class="login-logo">
        <div class="logo-circle">⚓</div>
        <h2>Forgot Password</h2>
        <p>METI Student Portal — Reset your account password</p>
    </div>

    <!-- STEP INDICATOR -->
    <div style="display:flex;justify-content:center;gap:0;margin-bottom:24px;">
        <?php for($i=1;$i<=3;$i++): ?>
        <div style="display:flex;align-items:center;">
            <div style="width:32px;height:32px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:13px;
                background:<?=$step>=$i?'var(--primary)':'#e9ecef'?>;color:<?=$step>=$i?'white':'var(--gray)'?>;"><?=$i?></div>
            <?php if($i<3): ?><div style="width:50px;height:3px;background:<?=$step>$i?'var(--primary)':'#e9ecef'?>;"></div><?php endif; ?>
        </div>
        <?php endfor; ?>
    </div>
    <div style="text-align:center;font-size:12px;color:var(--gray);margin-bottom:20px;">
        <?=['','Enter Mobile','Verify OTP','New Password'][$step]?>
    </div>

    <?php if($error): ?>
    <div class="alert alert-<?=strpos($error,'Demo:')!==false?'info':'danger'?>">
        <i class="fas fa-<?=strpos($error,'Demo:')!==false?'info-circle':'exclamation-circle'?>"></i>
        <?=htmlspecialchars($error)?>
    </div>
    <?php endif; ?>

    <!-- STEP 1: MOBILE -->
    <?php if($step===1): ?>
    <form method="POST">
        <input type="hidden" name="step" value="1">
        <div class="form-group">
            <label class="form-label"><i class="fas fa-mobile-alt"></i> Registered Mobile Number</label>
            <input type="tel" name="mobile" class="form-control" placeholder="10-digit mobile number"
                   value="<?=htmlspecialchars($mobile)?>" maxlength="10" pattern="[0-9]{10}" required autofocus>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">
            <i class="fas fa-paper-plane"></i> Send OTP
        </button>
    </form>

    <!-- STEP 2: OTP -->
    <?php elseif($step===2): ?>
    <form method="POST">
        <input type="hidden" name="step" value="2">
        <div style="text-align:center;margin-bottom:20px;padding:15px;background:#f0f4ff;border-radius:10px;">
            <i class="fas fa-mobile-alt" style="font-size:24px;color:var(--primary);margin-bottom:8px;display:block;"></i>
            OTP sent to <strong>+91<?=htmlspecialchars($mobile)?></strong>
        </div>
        <div class="form-group">
            <label class="form-label"><i class="fas fa-key"></i> Enter 6-Digit OTP</label>
            <input type="text" name="otp" class="form-control" placeholder="Enter OTP"
                   maxlength="6" pattern="[0-9]{6}" required autofocus
                   style="text-align:center;font-size:22px;font-weight:700;letter-spacing:10px;">
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">
            <i class="fas fa-check"></i> Verify OTP
        </button>
        <div style="text-align:center;margin-top:15px;">
            <a href="forgot_password.php" style="font-size:13px;color:var(--primary);">
                <i class="fas fa-redo"></i> Resend OTP
            </a>
        </div>
    </form>

    <!-- STEP 3: NEW PASSWORD -->
    <?php elseif($step===3): ?>
    <form method="POST">
        <input type="hidden" name="step" value="3">
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> OTP verified! Set your new password.</div>
        <div class="form-group">
            <label class="form-label"><i class="fas fa-lock"></i> New Password</label>
            <div class="input-group">
                <input type="password" name="password" id="np1" class="form-control"
                       placeholder="Min 8 chars, uppercase, number, special char" required>
                <button type="button" onclick="togglePwd('np1','e1')" class="btn btn-primary"
                        style="border-radius:0 6px 6px 0;padding:0 14px;"><i id="e1" class="fas fa-eye"></i></button>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label"><i class="fas fa-lock"></i> Confirm Password</label>
            <div class="input-group">
                <input type="password" name="confirm_password" id="np2" class="form-control"
                       placeholder="Re-enter new password" required>
                <button type="button" onclick="togglePwd('np2','e2')" class="btn btn-primary"
                        style="border-radius:0 6px 6px 0;padding:0 14px;"><i id="e2" class="fas fa-eye"></i></button>
            </div>
        </div>
        <!-- Password strength indicator -->
        <div id="pwdStrength" style="margin-bottom:15px;display:none;">
            <div style="display:flex;gap:4px;margin-bottom:5px;">
                <?php for($i=0;$i<4;$i++): ?>
                <div id="str<?=$i?>" style="flex:1;height:5px;border-radius:3px;background:#e9ecef;transition:background 0.3s;"></div>
                <?php endfor; ?>
            </div>
            <small id="strLabel" style="font-size:11px;color:var(--gray);"></small>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">
            <i class="fas fa-save"></i> Reset Password
        </button>
    </form>
    <?php endif; ?>

    <div class="divider"></div>
    <p class="text-center" style="font-size:13px;color:var(--gray);">
        <a href="login.php" style="color:var(--primary);"><i class="fas fa-arrow-left"></i> Back to Login</a>
    </p>
</div>
</div>
<script>
function togglePwd(id, iconId) {
    var el = document.getElementById(id), ic = document.getElementById(iconId);
    if (el.type === 'password') { el.type = 'text'; ic.className = 'fas fa-eye-slash'; }
    else { el.type = 'password'; ic.className = 'fas fa-eye'; }
}
var np1 = document.getElementById('np1');
if (np1) {
    np1.addEventListener('input', function() {
        var v = this.value, score = 0, label = '', color = '';
        document.getElementById('pwdStrength').style.display = 'block';
        if (v.length >= 8) score++;
        if (/[A-Z]/.test(v)) score++;
        if (/[0-9]/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v)) score++;
        var colors = ['#e74c3c','#e67e22','#f1c40f','#27ae60'];
        var labels = ['Weak','Fair','Good','Strong'];
        for (var i = 0; i < 4; i++) {
            document.getElementById('str'+i).style.background = i < score ? colors[score-1] : '#e9ecef';
        }
        document.getElementById('strLabel').textContent = score > 0 ? labels[score-1] + ' password' : '';
        document.getElementById('strLabel').style.color = score > 0 ? colors[score-1] : 'var(--gray)';
    });
}
</script>
</body>
</html>
