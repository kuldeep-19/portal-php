<?php
require_once 'includes/db.php';

$error = '';
$success = '';
$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$mobile = isset($_SESSION['reg_mobile']) ? $_SESSION['reg_mobile'] : '';

// STEP 1: Basic Info + Send OTP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'send_otp') {
        $mobile = sanitize($conn, $_POST['mobile']);
        $email  = sanitize($conn, $_POST['email']);
        $name   = sanitize($conn, $_POST['full_name']);
        $qual   = sanitize($conn, $_POST['qualification']);

        // Check duplicate
        $check = $conn->query("SELECT id FROM students WHERE mobile='$mobile' OR email='$email'");
        if ($check->num_rows > 0) {
            $error = 'Mobile number or email already registered. Please <a href="login.php">login</a>.';
        } else {
            $otp = rand(100000, 999999);
            $otp_expiry = date('Y-m-d H:i:s', time() + 600); // 10 min
            $_SESSION['reg_otp']   = $otp;
            $_SESSION['reg_otp_expiry'] = $otp_expiry;
            $_SESSION['reg_mobile'] = $mobile;
            $_SESSION['reg_email']  = $email;
            $_SESSION['reg_name']   = $name;
            $_SESSION['reg_qual']   = $qual;
            // In production: send SMS. For demo, show OTP in alert
            $_SESSION['demo_otp'] = $otp;
            header("Location: register.php?step=2");
            exit();
        }
    }

    elseif ($_POST['action'] === 'verify_otp') {
        $entered_otp = sanitize($conn, $_POST['otp']);
        if ($entered_otp == $_SESSION['reg_otp'] && time() <= strtotime($_SESSION['reg_otp_expiry'])) {
            $_SESSION['otp_verified'] = true;
            header("Location: register.php?step=3");
            exit();
        } else {
            $error = 'Invalid or expired OTP. Please try again.';
            $step = 2;
        }
    }

    elseif ($_POST['action'] === 'complete_registration') {
        if (!isset($_SESSION['otp_verified']) || !$_SESSION['otp_verified']) {
            $error = 'OTP verification required.';
            $step = 2;
        } else {
            $name     = sanitize($conn, $_SESSION['reg_name']);
            $email    = sanitize($conn, $_SESSION['reg_email']);
            $mobile   = sanitize($conn, $_SESSION['reg_mobile']);
            $qual     = sanitize($conn, $_SESSION['reg_qual']);
            $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
            $dob      = sanitize($conn, $_POST['dob']);
            $gender   = sanitize($conn, $_POST['gender']);
            $category = sanitize($conn, $_POST['category']);
            $address  = sanitize($conn, $_POST['address']);
            $city     = sanitize($conn, $_POST['city']);
            $state    = sanitize($conn, $_POST['state']);
            $pincode  = sanitize($conn, $_POST['pincode']);
            $aadhaar  = sanitize($conn, $_POST['aadhaar']);

            // Validate password
            if (strlen($_POST['password']) < 8 || !preg_match('/[A-Z]/', $_POST['password']) || !preg_match('/[0-9]/', $_POST['password'])) {
                $error = 'Password must be at least 8 characters with one uppercase letter and one number.';
                $step = 3;
            } elseif ($_POST['password'] !== $_POST['confirm_password']) {
                $error = 'Passwords do not match.';
                $step = 3;
            } else {
                // Handle photo upload
                $photo_path = '';
                $sig_path   = '';
                if (!empty($_FILES['photo']['name'])) {
                    $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                    $photo_path = 'uploads/photos/' . uniqid() . '.' . $ext;
                    move_uploaded_file($_FILES['photo']['tmp_name'], $photo_path);
                }
                if (!empty($_FILES['signature']['name'])) {
                    $ext = pathinfo($_FILES['signature']['name'], PATHINFO_EXTENSION);
                    $sig_path = 'uploads/signatures/' . uniqid() . '.' . $ext;
                    move_uploaded_file($_FILES['signature']['tmp_name'], $sig_path);
                }

                $stmt = $conn->prepare("INSERT INTO students (full_name, email, mobile, password, qualification, dob, gender, category, address, city, state, pincode, aadhaar_number, photo, signature, is_verified) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1)");
                $stmt->bind_param("sssssssssssssss", $name, $email, $mobile, $password, $qual, $dob, $gender, $category, $address, $city, $state, $pincode, $aadhaar, $photo_path, $sig_path);

                if ($stmt->execute()) {
                    $student_id = $stmt->insert_id;
                    // Clear session reg data
                    unset($_SESSION['reg_otp'], $_SESSION['reg_mobile'], $_SESSION['reg_email'],
                          $_SESSION['reg_name'], $_SESSION['reg_qual'], $_SESSION['otp_verified'],
                          $_SESSION['reg_otp_expiry'], $_SESSION['demo_otp']);
                    // Auto-login
                    $_SESSION['student_id']   = $student_id;
                    $_SESSION['student_name'] = $name;
                    $_SESSION['student_email']= $email;
                    header("Location: portal/dashboard.php?welcome=1");
                    exit();
                } else {
                    $error = 'Registration failed: ' . $conn->error;
                    $step = 3;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - METI Portal</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #001f5b 0%, #003087 60%, #1a4a9c 100%); min-height: 100vh; display:flex; flex-direction:column; }
        .reg-container { max-width: 680px; margin: 40px auto; padding: 0 20px; width: 100%; }
        .reg-box { background: white; border-radius: 20px; padding: 40px; box-shadow: 0 20px 60px rgba(0,0,0,0.3); }
        .reg-header { text-align: center; margin-bottom: 30px; }
        .reg-header .icon { font-size: 50px; color: var(--primary); margin-bottom: 10px; }
        .reg-header h2 { font-size: 24px; color: var(--primary-dark); font-weight: 700; margin-bottom: 5px; }
        .reg-header p { color: var(--gray); font-size: 13px; }
        .step-content { display: none; }
        .step-content.active { display: block; }
        .demo-otp-box { background: #fffbe6; border: 2px solid var(--accent); border-radius: 10px; padding: 15px; text-align: center; margin: 15px 0; }
    </style>
</head>
<body>
<div class="reg-container">
    <div style="text-align:center; margin-bottom:20px;">
        <a href="index.php" style="color:rgba(255,255,255,0.8); font-size:13px;"><i class="fas fa-arrow-left"></i> Back to Home</a>
    </div>

    <div class="reg-box">
        <div class="reg-header">
            <div class="icon">⚓</div>
            <h2>Student Registration</h2>
            <p>METI - Cochin Shipyard Limited</p>
        </div>

        <!-- Progress Steps -->
        <div class="progress-steps">
            <div class="step-item <?= $step >= 1 ? ($step > 1 ? 'done' : 'active') : '' ?>">
                <div class="step-circle"><?= $step > 1 ? '<i class="fas fa-check"></i>' : '1' ?></div>
                <div class="step-label">Basic Info</div>
            </div>
            <div class="step-item <?= $step >= 2 ? ($step > 2 ? 'done' : 'active') : '' ?>">
                <div class="step-circle"><?= $step > 2 ? '<i class="fas fa-check"></i>' : '2' ?></div>
                <div class="step-label">Verify OTP</div>
            </div>
            <div class="step-item <?= $step >= 3 ? 'active' : '' ?>">
                <div class="step-circle">3</div>
                <div class="step-label">Set Password</div>
            </div>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div>
        <?php endif; ?>

        <!-- STEP 1: Basic Info -->
        <div class="step-content <?= $step == 1 ? 'active' : '' ?>">
            <form method="POST" action="register.php">
                <input type="hidden" name="action" value="send_otp">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Full Name <span class="required">*</span></label>
                        <input type="text" name="full_name" class="form-control" placeholder="As per certificate" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Qualification <span class="required">*</span></label>
                        <select name="qualification" class="form-control" required>
                            <option value="">Select Qualification</option>
                            <option>10th Pass</option>
                            <option>12th Pass (PCM)</option>
                            <option>ITI / Diploma</option>
                            <option>B.E / B.Tech</option>
                            <option>B.Sc</option>
                            <option>Other Graduate</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Mobile Number <span class="required">*</span></label>
                        <div class="input-group">
                            <span style="background:#f0f4f8;border:2px solid var(--border);border-right:none;border-radius:6px 0 0 6px;padding:0 12px;display:flex;align-items:center;font-size:13px;color:var(--gray);">+91</span>
                            <input type="tel" name="mobile" class="form-control" placeholder="10-digit mobile" pattern="[0-9]{10}" maxlength="10" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Email Address <span class="required">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="yourname@email.com" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg">
                    <i class="fas fa-paper-plane"></i> Send OTP to Mobile
                </button>
                <p class="text-center mt-2" style="font-size:13px;">Already registered? <a href="login.php">Login here</a></p>
            </form>
        </div>

        <!-- STEP 2: OTP Verification -->
        <div class="step-content <?= $step == 2 ? 'active' : '' ?>">
            <?php if(isset($_SESSION['demo_otp'])): ?>
            <div class="demo-otp-box">
                <i class="fas fa-info-circle" style="color:var(--accent);font-size:20px;"></i>
                <p style="font-weight:700; margin-top:5px; color:var(--dark);">Demo Mode — Your OTP is:</p>
                <p style="font-size:32px; font-weight:800; color:var(--primary); letter-spacing:10px;"><?= $_SESSION['demo_otp'] ?></p>
                <p style="font-size:12px; color:var(--gray);">In production, OTP will be sent via SMS to your registered mobile number.</p>
            </div>
            <?php endif; ?>
            <p class="text-center mb-2" style="font-size:14px; color:var(--gray);">
                An OTP has been sent to <strong style="color:var(--primary);"><?= htmlspecialchars($_SESSION['reg_mobile'] ?? '') ?></strong>
            </p>
            <form method="POST" action="register.php?step=2">
                <input type="hidden" name="action" value="verify_otp">
                <div class="form-group">
                    <label class="form-label text-center">Enter 6-Digit OTP</label>
                    <div class="otp-inputs" id="otpInputs">
                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]">
                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]">
                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]">
                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]">
                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]">
                        <input type="text" class="otp-input" maxlength="1" pattern="[0-9]">
                    </div>
                    <input type="hidden" name="otp" id="otpValue">
                </div>
                <p class="text-center mb-2" style="font-size:13px; color:var(--gray);">OTP expires in <span id="countdown" style="color:var(--danger);font-weight:700;">10:00</span></p>
                <button type="submit" class="btn btn-primary btn-block btn-lg"><i class="fas fa-check-circle"></i> Verify OTP</button>
                <p class="text-center mt-2" style="font-size:13px;"><a href="register.php">← Back / Resend OTP</a></p>
            </form>
        </div>

        <!-- STEP 3: Complete Profile -->
        <div class="step-content <?= $step == 3 ? 'active' : '' ?>">
            <form method="POST" action="register.php?step=3" enctype="multipart/form-data">
                <input type="hidden" name="action" value="complete_registration">

                <div class="form-section">
                    <div class="form-section-title"><i class="fas fa-user"></i> Personal Details</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Date of Birth <span class="required">*</span></label>
                            <input type="date" name="dob" class="form-control" required max="<?= date('Y-m-d', strtotime('-15 years')) ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Gender <span class="required">*</span></label>
                            <select name="gender" class="form-control" required>
                                <option value="">Select</option>
                                <option>Male</option><option>Female</option><option>Other</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Category <span class="required">*</span></label>
                            <select name="category" class="form-control" required>
                                <option value="">Select Category</option>
                                <option>General</option><option>OBC</option>
                                <option>SC</option><option>ST</option><option>EWS</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Aadhaar Number</label>
                            <input type="text" name="aadhaar" class="form-control" placeholder="12-digit Aadhaar" maxlength="12" pattern="[0-9]{12}">
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title"><i class="fas fa-map-marker-alt"></i> Address</div>
                    <div class="form-group">
                        <label class="form-label">Full Address <span class="required">*</span></label>
                        <textarea name="address" class="form-control" rows="2" placeholder="House No., Street, Locality" required></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">City <span class="required">*</span></label>
                            <input type="text" name="city" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">State <span class="required">*</span></label>
                            <select name="state" class="form-control" required>
                                <option value="">Select State</option>
                                <?php $states=['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Delhi','Jammu & Kashmir','Ladakh','Puducherry','Lakshadweep','Andaman & Nicobar'];
                                foreach($states as $s) echo "<option>$s</option>"; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Pin Code <span class="required">*</span></label>
                            <input type="text" name="pincode" class="form-control" placeholder="6-digit pin" maxlength="6" pattern="[0-9]{6}" required>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title"><i class="fas fa-camera"></i> Photo & Signature</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Passport Photo (JPG, 150×200px)</label>
                            <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png">
                            <small class="text-muted">Max 200KB. White background preferred.</small>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Signature (JPG)</label>
                            <input type="file" name="signature" class="form-control" accept=".jpg,.jpeg,.png">
                            <small class="text-muted">Max 100KB. Black ink on white paper.</small>
                        </div>
                    </div>
                </div>

                <div class="form-section">
                    <div class="form-section-title"><i class="fas fa-lock"></i> Set Password</div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Password <span class="required">*</span></label>
                            <input type="password" name="password" id="password" class="form-control" placeholder="Min 8 chars, 1 uppercase, 1 number" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Confirm Password <span class="required">*</span></label>
                            <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                        </div>
                    </div>
                    <div id="pwdStrength" style="font-size:12px; margin-top:-10px;"></div>
                </div>

                <div class="form-group">
                    <label style="display:flex; gap:10px; align-items:flex-start; cursor:pointer;">
                        <input type="checkbox" required style="margin-top:3px; width:16px; height:16px; flex-shrink:0;">
                        <span style="font-size:13px;">I agree to the <a href="#">Terms & Conditions</a> and confirm that all information provided is true and correct.</span>
                    </label>
                </div>

                <button type="submit" class="btn btn-success btn-block btn-lg">
                    <i class="fas fa-user-check"></i> Complete Registration
                </button>
            </form>
        </div>
    </div>
</div>

<script>
// OTP input auto-focus
const otpInputs = document.querySelectorAll('.otp-input');
otpInputs.forEach((input, index) => {
    input.addEventListener('input', () => {
        if (input.value && index < otpInputs.length - 1) {
            otpInputs[index + 1].focus();
        }
        const otp = Array.from(otpInputs).map(i => i.value).join('');
        document.getElementById('otpValue').value = otp;
    });
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Backspace' && !input.value && index > 0) {
            otpInputs[index - 1].focus();
        }
    });
});

// Countdown timer
let seconds = 600;
const countdown = document.getElementById('countdown');
if (countdown) {
    const timer = setInterval(() => {
        seconds--;
        const m = Math.floor(seconds / 60).toString().padStart(2, '0');
        const s = (seconds % 60).toString().padStart(2, '0');
        countdown.textContent = m + ':' + s;
        if (seconds <= 0) {
            clearInterval(timer);
            countdown.textContent = 'Expired';
            countdown.style.color = 'var(--danger)';
        }
    }, 1000);
}

// Password strength
const pwdInput = document.getElementById('password');
if (pwdInput) {
    pwdInput.addEventListener('input', function() {
        const val = this.value;
        let strength = 0;
        let msg = '';
        if (val.length >= 8) strength++;
        if (/[A-Z]/.test(val)) strength++;
        if (/[0-9]/.test(val)) strength++;
        if (/[^A-Za-z0-9]/.test(val)) strength++;
        const colors = ['', '#dc3545', '#ffc107', '#17a2b8', '#28a745'];
        const labels = ['', 'Weak', 'Fair', 'Good', 'Strong'];
        document.getElementById('pwdStrength').innerHTML = strength > 0 
            ? `<span style="color:${colors[strength]}; font-weight:600;">${labels[strength]} Password</span>` : '';
    });
}
</script>
</body>
</html>
