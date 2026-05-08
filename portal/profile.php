<?php
require_once '../includes/db.php';
requireLogin();

$student_id = $_SESSION['student_id'];
$student = $conn->query("SELECT * FROM students WHERE id = $student_id")->fetch_assoc();

$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name   = sanitize($conn, $_POST['full_name']);
    $dob         = sanitize($conn, $_POST['dob']);
    $gender      = sanitize($conn, $_POST['gender']);
    $category    = sanitize($conn, $_POST['category']);
    $aadhaar     = sanitize($conn, $_POST['aadhaar']);
    $address     = sanitize($conn, $_POST['address']);
    $city        = sanitize($conn, $_POST['city']);
    $state       = sanitize($conn, $_POST['state']);
    $pincode     = sanitize($conn, $_POST['pincode']);
    $nationality = sanitize($conn, $_POST['nationality']);

    // Photo
    $photo_path = $student['photo'];
    if (!empty($_FILES['photo']['name'])) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $allowed = ['jpg','jpeg','png'];
        if (!in_array(strtolower($ext), $allowed)) {
            $error = 'Only JPG/PNG photos allowed.';
        } elseif ($_FILES['photo']['size'] > 500000) {
            $error = 'Photo must be less than 500KB.';
        } else {
            $new_path = '../uploads/photos/' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], $new_path);
            $photo_path = 'uploads/photos/' . basename($new_path);
        }
    }

    $sig_path = $student['signature'];
    if (!empty($_FILES['signature']['name'])) {
        $ext = pathinfo($_FILES['signature']['name'], PATHINFO_EXTENSION);
        $new_path = '../uploads/signatures/' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['signature']['tmp_name'], $new_path);
        $sig_path = 'uploads/signatures/' . basename($new_path);
    }

    if (!$error) {
        $stmt = $conn->prepare("UPDATE students SET full_name=?, dob=?, gender=?, category=?, aadhaar_number=?, address=?, city=?, state=?, pincode=?, nationality=?, photo=?, signature=? WHERE id=?");
        $stmt->bind_param("ssssssssssssi", $full_name, $dob, $gender, $category, $aadhaar, $address, $city, $state, $pincode, $nationality, $photo_path, $sig_path, $student_id);
        if ($stmt->execute()) {
            $_SESSION['student_name']  = $full_name;
            $_SESSION['student_photo'] = $photo_path;
            $success = 'Profile updated successfully!';
            $student = $conn->query("SELECT * FROM students WHERE id = $student_id")->fetch_assoc();
        } else {
            $error = 'Update failed. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - METI Portal</title>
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
            <div class="page-icon"><i class="fas fa-user"></i></div>
            My Profile
        </div>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?><button class="close-btn" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>
    <?php if ($error):   ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?><button class="close-btn" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>

    <div style="display:grid; grid-template-columns:280px 1fr; gap:25px; align-items:start;">

        <!-- PROFILE CARD -->
        <div class="card" style="text-align:center;">
            <div style="padding:30px 20px; background:linear-gradient(135deg,var(--primary),var(--primary-dark));">
                <div style="position:relative; display:inline-block;">
                    <?php if($student['photo']): ?>
                    <img src="../<?= htmlspecialchars($student['photo']) ?>" style="width:110px;height:110px;border-radius:50%;object-fit:cover;border:4px solid rgba(255,255,255,0.4);">
                    <?php else: ?>
                    <div style="width:110px;height:110px;border-radius:50%;background:rgba(255,255,255,0.2);display:flex;align-items:center;justify-content:center;font-size:42px;font-weight:800;color:white;border:4px solid rgba(255,255,255,0.4);margin:0 auto;">
                        <?= strtoupper(substr($student['full_name'],0,1)) ?>
                    </div>
                    <?php endif; ?>
                </div>
                <h3 style="color:white; font-size:17px; font-weight:700; margin-top:12px;"><?= htmlspecialchars($student['full_name']) ?></h3>
                <p style="color:rgba(255,255,255,0.75); font-size:12px;"><?= htmlspecialchars($student['email']) ?></p>
            </div>
            <div class="card-body">
                <div style="text-align:left;">
                    <?php
                    $details = [
                        ['fas fa-mobile-alt','Mobile', $student['mobile']],
                        ['fas fa-user-tag','Category', $student['category']],
                        ['fas fa-venus-mars','Gender', $student['gender']],
                        ['fas fa-birthday-cake','Date of Birth', $student['dob'] ? date('d M Y', strtotime($student['dob'])) : 'N/A'],
                        ['fas fa-id-card','Aadhaar', $student['aadhaar_number'] ? '****' . substr($student['aadhaar_number'],-4) : 'N/A'],
                        ['fas fa-map-marker-alt','City', ($student['city'] ?? '') . ', ' . ($student['state'] ?? '')],
                        ['fas fa-calendar-plus','Registered', date('d M Y', strtotime($student['created_at']))],
                    ];
                    foreach($details as $d):
                    ?>
                    <div style="display:flex; gap:12px; align-items:center; padding:8px 0; border-bottom:1px solid #f0f0f0; font-size:13px;">
                        <i class="<?= $d[0] ?>" style="color:var(--primary); width:16px; text-align:center;"></i>
                        <span style="color:var(--gray); min-width:90px;"><?= $d[1] ?></span>
                        <strong><?= htmlspecialchars($d[2] ?? 'N/A') ?></strong>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- EDIT FORM -->
        <div class="card">
            <div class="card-header"><i class="fas fa-edit"></i> Edit Profile Information</div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">

                    <div class="form-section">
                        <div class="form-section-title"><i class="fas fa-user"></i> Personal Details</div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Full Name <span class="required">*</span></label>
                                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($student['full_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Nationality</label>
                                <input type="text" name="nationality" class="form-control" value="<?= htmlspecialchars($student['nationality'] ?? 'Indian') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Date of Birth</label>
                                <input type="date" name="dob" class="form-control" value="<?= $student['dob'] ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-control">
                                    <?php foreach(['Male','Female','Other'] as $g): ?>
                                    <option <?= $student['gender']==$g ? 'selected' : '' ?>><?= $g ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Category</label>
                                <select name="category" class="form-control">
                                    <?php foreach(['General','OBC','SC','ST','EWS'] as $cat): ?>
                                    <option <?= $student['category']==$cat ? 'selected' : '' ?>><?= $cat ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Aadhaar Number</label>
                                <input type="text" name="aadhaar" class="form-control" value="<?= htmlspecialchars($student['aadhaar_number'] ?? '') ?>" maxlength="12" pattern="[0-9]{12}" placeholder="12-digit Aadhaar">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title"><i class="fas fa-map-marker-alt"></i> Address Details</div>
                        <div class="form-group">
                            <label class="form-label">Full Address</label>
                            <textarea name="address" class="form-control" rows="2"><?= htmlspecialchars($student['address'] ?? '') ?></textarea>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">City</label>
                                <input type="text" name="city" class="form-control" value="<?= htmlspecialchars($student['city'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">State</label>
                                <select name="state" class="form-control">
                                    <option value="">Select State</option>
                                    <?php $states=['Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat','Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh','Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab','Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh','Uttarakhand','West Bengal','Delhi','Jammu & Kashmir','Lakshadweep','Andaman & Nicobar'];
                                    foreach($states as $s) echo "<option ".($student['state']==$s?'selected':'').">$s</option>"; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Pin Code</label>
                                <input type="text" name="pincode" class="form-control" value="<?= htmlspecialchars($student['pincode'] ?? '') ?>" maxlength="6" pattern="[0-9]{6}">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <div class="form-section-title"><i class="fas fa-camera"></i> Photo & Signature</div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Update Photo (JPG/PNG, max 500KB)</label>
                                <?php if($student['photo']): ?>
                                <div style="margin-bottom:8px;"><img src="../<?= htmlspecialchars($student['photo']) ?>" style="width:60px;height:80px;object-fit:cover;border-radius:4px;border:2px solid var(--border);"></div>
                                <?php endif; ?>
                                <input type="file" name="photo" class="form-control" accept=".jpg,.jpeg,.png">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Update Signature (JPG/PNG, max 200KB)</label>
                                <?php if($student['signature']): ?>
                                <div style="margin-bottom:8px;"><img src="../<?= htmlspecialchars($student['signature']) ?>" style="height:45px;border-radius:4px;border:2px solid var(--border);background:#fff;"></div>
                                <?php endif; ?>
                                <input type="file" name="signature" class="form-control" accept=".jpg,.jpeg,.png">
                            </div>
                        </div>
                    </div>

                    <div style="display:flex; gap:12px; justify-content:flex-end;">
                        <a href="dashboard.php" class="btn btn-outline" style="color:var(--gray); border-color:var(--border);">Cancel</a>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
</div>
<?php include 'partials/footer.php'; ?>
</body>
</html>
