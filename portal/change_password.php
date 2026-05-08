<?php
require_once '../includes/db.php';
requireLogin();

$student_id = $_SESSION['student_id'];
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current  = $_POST['current_password'];
    $new      = $_POST['new_password'];
    $confirm  = $_POST['confirm_password'];

    $student = $conn->query("SELECT password FROM students WHERE id=$student_id")->fetch_assoc();

    if (!password_verify($current, $student['password'])) {
        $error = 'Current password is incorrect.';
    } elseif (strlen($new) < 8) {
        $error = 'New password must be at least 8 characters.';
    } elseif (!preg_match('/[A-Z]/', $new)) {
        $error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match('/[0-9]/', $new)) {
        $error = 'Password must contain at least one number.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        $hashed = password_hash($new, PASSWORD_BCRYPT);
        $conn->query("UPDATE students SET password='$hashed' WHERE id=$student_id");
        $success = 'Password changed successfully!';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - METI Portal</title>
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
            <div class="page-icon"><i class="fas fa-lock"></i></div>
            Change Password
        </div>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>

    <div style="max-width:500px;">
        <div class="card">
            <div class="card-header"><i class="fas fa-key"></i> Update Your Password</div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Current Password <span class="required">*</span></label>
                        <input type="password" name="current_password" class="form-control" placeholder="Enter current password" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">New Password <span class="required">*</span></label>
                        <input type="password" name="new_password" id="newPwd" class="form-control" placeholder="Min 8 chars, 1 uppercase, 1 number" required>
                        <div id="pwdStrength" style="font-size:12px; margin-top:5px;"></div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm New Password <span class="required">*</span></label>
                        <input type="password" name="confirm_password" id="confirmPwd" class="form-control" required>
                        <div id="matchMsg" style="font-size:12px; margin-top:5px;"></div>
                    </div>

                    <div class="form-section" style="background:#fffbe6; border-color:#f5a623;">
                        <div class="form-section-title" style="color:#856404; border-color:#f5a623;">
                            <i class="fas fa-info-circle"></i> Password Requirements
                        </div>
                        <ul style="list-style:none; padding:0; font-size:13px; color:#555;">
                            <li id="req-len"   class="req-item"><i class="fas fa-circle" style="font-size:8px;"></i> Minimum 8 characters</li>
                            <li id="req-upper" class="req-item"><i class="fas fa-circle" style="font-size:8px;"></i> At least one uppercase letter (A-Z)</li>
                            <li id="req-num"   class="req-item"><i class="fas fa-circle" style="font-size:8px;"></i> At least one number (0-9)</li>
                        </ul>
                    </div>

                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-save"></i> Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</main>
</div>
<?php include 'partials/footer.php'; ?>
<style>
.req-item { padding: 4px 0; display:flex; align-items:center; gap:8px; }
.req-item.met { color: var(--success); }
.req-item.met i { color: var(--success); }
</style>
<script>
const newPwd = document.getElementById('newPwd');
const confirmPwd = document.getElementById('confirmPwd');

newPwd.addEventListener('input', function() {
    const v = this.value;
    const reqLen   = document.getElementById('req-len');
    const reqUpper = document.getElementById('req-upper');
    const reqNum   = document.getElementById('req-num');

    reqLen.classList.toggle('met', v.length >= 8);
    reqUpper.classList.toggle('met', /[A-Z]/.test(v));
    reqNum.classList.toggle('met',   /[0-9]/.test(v));

    let score = [v.length>=8, /[A-Z]/.test(v), /[0-9]/.test(v), /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
    const labels = ['','Weak','Fair','Good','Strong'];
    const colors = ['','#dc3545','#ffc107','#17a2b8','#28a745'];
    document.getElementById('pwdStrength').innerHTML = score > 0
        ? `<span style="color:${colors[score]}; font-weight:600;">${labels[score]} password</span>` : '';

    checkMatch();
});

confirmPwd.addEventListener('input', checkMatch);

function checkMatch() {
    const msg = document.getElementById('matchMsg');
    if (!confirmPwd.value) { msg.innerHTML=''; return; }
    if (newPwd.value === confirmPwd.value) {
        msg.innerHTML = '<span style="color:var(--success); font-weight:600;"><i class="fas fa-check-circle"></i> Passwords match</span>';
    } else {
        msg.innerHTML = '<span style="color:var(--danger); font-weight:600;"><i class="fas fa-times-circle"></i> Passwords do not match</span>';
    }
}
</script>
</body>
</html>
