<?php
require_once 'includes/db.php';
requireLogin();

$student_id = $_SESSION['student_id'];
$student    = $conn->query("SELECT * FROM students WHERE id=$student_id")->fetch_assoc();
$course_id  = isset($_GET['course']) ? (int)$_GET['course'] : 0;
$edit_id    = isset($_GET['edit'])   ? (int)$_GET['edit']   : 0;
$view_id    = isset($_GET['view'])   ? (int)$_GET['view']   : 0;

$course     = null;
$application= null;
$success    = '';
$error      = '';

// ---- VIEW existing application ----
if ($view_id) {
    $application = $conn->query("SELECT a.*, c.course_name, c.course_code, c.fees FROM applications a JOIN courses c ON a.course_id=c.id WHERE a.id=$view_id AND a.student_id=$student_id")->fetch_assoc();
    if ($application) {
        $course = $conn->query("SELECT * FROM courses WHERE id={$application['course_id']}")->fetch_assoc();
    }
}

// ---- Load course for applying ----
if ($course_id && !$view_id) {
    $course = $conn->query("SELECT * FROM courses WHERE id=$course_id AND status='active'")->fetch_assoc();
    if (!$course) { header("Location: courses.php"); exit(); }
}

// ---- Handle SAVE / SUBMIT ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action    = $_POST['action'];
    $cid       = (int)$_POST['course_id'];
    $course    = $conn->query("SELECT * FROM courses WHERE id=$cid")->fetch_assoc();

    // Calculate fee
    $base_fee  = $course['fees'];
    $category  = $student['category'];
    $gender    = $student['gender'];
    $state     = $student['state'];
    $waiver    = 'None';
    $final_fee = $base_fee;

    if (in_array($category, ['SC','ST'])) {
        $waiver    = 'SC_ST';
        $final_fee = $base_fee * 0.5; // 50% waiver demo
    } elseif ($gender === 'Female') {
        $waiver    = 'Female';
        $final_fee = $base_fee * 0.9; // 10% reduction
    } elseif ($state === 'Lakshadweep') {
        $waiver    = 'Lakshadweep';
        $final_fee = $base_fee * 0.75;
    }

    // Sanitize fields
    $father_name      = sanitize($conn, $_POST['father_name'] ?? '');
    $mother_name      = sanitize($conn, $_POST['mother_name'] ?? '');
    $family_income    = (float)($_POST['family_income'] ?? 0);
    $sponsor_type     = sanitize($conn, $_POST['sponsorship_type'] ?? 'Self');
    $sponsor_name     = sanitize($conn, $_POST['sponsor_name'] ?? '');
    $tenth_board      = sanitize($conn, $_POST['tenth_board'] ?? '');
    $tenth_year       = sanitize($conn, $_POST['tenth_year'] ?? '');
    $tenth_pct        = (float)($_POST['tenth_percentage'] ?? 0);
    $tenth_school     = sanitize($conn, $_POST['tenth_school'] ?? '');
    $twelfth_board    = sanitize($conn, $_POST['twelfth_board'] ?? '');
    $twelfth_year     = sanitize($conn, $_POST['twelfth_year'] ?? '');
    $twelfth_pct      = (float)($_POST['twelfth_percentage'] ?? 0);
    $twelfth_school   = sanitize($conn, $_POST['twelfth_school'] ?? '');
    $degree_college   = sanitize($conn, $_POST['degree_college'] ?? '');
    $degree_year      = sanitize($conn, $_POST['degree_year'] ?? '');
    $degree_pct       = (float)($_POST['degree_percentage'] ?? 0);
    $degree_spec      = sanitize($conn, $_POST['degree_specialization'] ?? '');
    $status_val       = ($action === 'submit') ? 'Submitted' : 'Saved';
    $submitted_at     = ($action === 'submit') ? date('Y-m-d H:i:s') : null;

    // Check existing
    $existing = $conn->query("SELECT id FROM applications WHERE student_id=$student_id AND course_id=$cid AND status NOT IN ('Rejected')")->fetch_assoc();
    if ($existing && !$edit_id) {
        $error = 'You have already applied for this course. Check your <a href="portal/applications.php">applications</a>.';
    } else {
        $app_id_str = 'CSL/METI/' . str_pad(rand(1,999), 3, '0', STR_PAD_LEFT) . '/' . date('Y');

        if ($edit_id) {
            $stmt = $conn->prepare("UPDATE applications SET father_name=?, mother_name=?, family_income=?, sponsorship_type=?, sponsor_name=?, tenth_board=?, tenth_year=?, tenth_percentage=?, tenth_school=?, twelfth_board=?, twelfth_year=?, twelfth_percentage=?, twelfth_school=?, degree_college=?, degree_year=?, degree_percentage=?, degree_specialization=?, calculated_fee=?, fee_waiver=?, status=?, submitted_at=? WHERE id=? AND student_id=?");
            $stmt->bind_param("ssdssssdsssdsssdsdsssi i", $father_name, $mother_name, $family_income, $sponsor_type, $sponsor_name, $tenth_board, $tenth_year, $tenth_pct, $tenth_school, $twelfth_board, $twelfth_year, $twelfth_pct, $twelfth_school, $degree_college, $degree_year, $degree_pct, $degree_spec, $final_fee, $waiver, $status_val, $submitted_at, $edit_id, $student_id);
        } else {
            $stmt = $conn->prepare("INSERT INTO applications (application_id, student_id, course_id, father_name, mother_name, family_income, sponsorship_type, sponsor_name, tenth_board, tenth_year, tenth_percentage, tenth_school, twelfth_board, twelfth_year, twelfth_percentage, twelfth_school, degree_college, degree_year, degree_percentage, degree_specialization, calculated_fee, fee_waiver, status, submitted_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
            $stmt->bind_param("siisd sssssdssdsdsssdss s", $app_id_str, $student_id, $cid, $father_name, $mother_name, $family_income, $sponsor_type, $sponsor_name, $tenth_board, $tenth_year, $tenth_pct, $tenth_school, $twelfth_board, $twelfth_year, $twelfth_pct, $twelfth_school, $degree_college, $degree_year, $degree_pct, $degree_spec, $final_fee, $waiver, $status_val, $submitted_at);
        }
        $stmt->execute();
        $new_app_id = $edit_id ?: $stmt->insert_id;

        // Handle document uploads
        $doc_types = ['passport','degree_certificate','tenth_certificate','twelfth_certificate','medical_certificate','caste_certificate'];
        foreach ($doc_types as $dt) {
            if (!empty($_FILES[$dt]['name'])) {
                $ext  = pathinfo($_FILES[$dt]['name'], PATHINFO_EXTENSION);
                $path = 'uploads/documents/' . uniqid($dt.'_') . '.' . $ext;
                if (move_uploaded_file($_FILES[$dt]['tmp_name'], $path)) {
                    $stmt2 = $conn->prepare("INSERT INTO application_documents (application_id, doc_type, file_name, file_path, file_size) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE file_path=?, file_name=?");
                    $fname = $_FILES[$dt]['name'];
                    $fsize = $_FILES[$dt]['size'];
                    $stmt2->bind_param("isssiis", $new_app_id, $dt, $fname, $path, $fsize, $path, $fname);
                    $stmt2->execute();
                }
            }
        }

        if ($action === 'submit') {
            redirect('portal/applications.php?submitted=1');
        } else {
            $success = "Application saved as draft! Application ID: <strong>$app_id_str</strong>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Course - METI Portal</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<!-- HEADER -->
<header class="header">
    <div class="header-top">
        <div class="container">
            <span><i class="fas fa-anchor"></i> METI - Cochin Shipyard Limited — Course Application</span>
            <span><i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['student_name']) ?>
                &nbsp;|&nbsp; <a href="logout.php" style="color:rgba(255,255,255,0.8);">Logout</a></span>
        </div>
    </div>
    <div class="header-main">
        <div class="container">
            <div class="logo-section">
                <div class="logo-img">⚓</div>
                <div class="logo-text">
                    <h1>METI - Cochin Shipyard Limited</h1>
                    <p>Marine Engineering Training Institute | Course Application</p>
                </div>
            </div>
            <nav class="header-nav">
                <a href="portal/dashboard.php" style="color:white;"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                <a href="courses.php" style="color:white;"><i class="fas fa-book"></i> Courses</a>
                <a href="logout.php" style="color:rgba(255,255,255,0.8);"><i class="fas fa-sign-out-alt"></i> Logout</a>
            </nav>
        </div>
    </div>
</header>

<div class="container" style="padding:35px 20px; max-width:900px;">

    <?php if (!$course_id && !$view_id): ?>
    <!-- No course selected -->
    <div class="card">
        <div class="card-body" style="text-align:center; padding:60px;">
            <i class="fas fa-exclamation-circle" style="font-size:50px; color:var(--warning); margin-bottom:15px; display:block;"></i>
            <h3>No Course Selected</h3>
            <p style="color:var(--gray); margin:10px 0 25px;">Please select a course to apply.</p>
            <a href="courses.php" class="btn btn-primary btn-lg"><i class="fas fa-search"></i> Browse Courses</a>
        </div>
    </div>

    <?php elseif ($view_id && $application): ?>
    <!-- VIEW Application -->
    <div style="margin-bottom:20px;">
        <a href="portal/applications.php" style="color:var(--primary); font-size:13px;"><i class="fas fa-arrow-left"></i> Back to Applications</a>
    </div>
    <div class="card mb-3">
        <div class="card-header" style="justify-content:space-between;">
            <span><i class="fas fa-file-alt"></i> Application Details</span>
            <span class="badge badge-info"><?= htmlspecialchars($application['application_id']) ?></span>
        </div>
        <div class="card-body">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px;">
                <div>
                    <h4 style="color:var(--primary); margin-bottom:15px;">Course Information</h4>
                    <p><strong>Course:</strong> <?= htmlspecialchars($application['course_name']) ?></p>
                    <p><strong>Code:</strong> <?= htmlspecialchars($application['course_code']) ?></p>
                    <p><strong>Fee Calculated:</strong> ₹<?= number_format($application['calculated_fee'],2) ?></p>
                    <p><strong>Fee Waiver:</strong> <?= str_replace('_',' ',$application['fee_waiver']) ?></p>
                </div>
                <div>
                    <h4 style="color:var(--primary); margin-bottom:15px;">Family Information</h4>
                    <p><strong>Father's Name:</strong> <?= htmlspecialchars($application['father_name'] ?? 'N/A') ?></p>
                    <p><strong>Mother's Name:</strong> <?= htmlspecialchars($application['mother_name'] ?? 'N/A') ?></p>
                    <p><strong>Sponsorship:</strong> <?= htmlspecialchars($application['sponsorship_type'] ?? 'Self') ?></p>
                </div>
            </div>
        </div>
    </div>

    <?php else: ?>
    <!-- APPLICATION FORM -->
    <div style="margin-bottom:20px;">
        <a href="courses.php" style="color:var(--primary); font-size:13px;"><i class="fas fa-arrow-left"></i> Back to Courses</a>
    </div>

    <!-- Course Banner -->
    <div class="card mb-3" style="background:linear-gradient(135deg,var(--primary),var(--primary-dark)); color:white; border:none;">
        <div class="card-body" style="display:flex; align-items:center; gap:20px; flex-wrap:wrap;">
            <div style="font-size:40px;">📋</div>
            <div>
                <h2 style="font-size:20px; font-weight:800; margin-bottom:5px;"><?= htmlspecialchars($course['course_name']) ?></h2>
                <p style="opacity:0.85; font-size:13px; margin-bottom:0;">
                    <i class="fas fa-tag"></i> <?= htmlspecialchars($course['course_code']) ?> &nbsp;|&nbsp;
                    <i class="fas fa-clock"></i> <?= htmlspecialchars($course['duration']) ?> &nbsp;|&nbsp;
                    <i class="fas fa-rupee-sign"></i> ₹<?= number_format($course['fees'],2) ?>
                </p>
            </div>
            <div style="margin-left:auto; text-align:right;">
                <div style="font-size:11px; opacity:0.7;">Application ID will be generated upon submission</div>
                <div style="font-size:13px; font-weight:600;">Format: CSL/METI/XXX/<?= date('Y') ?></div>
            </div>
        </div>
    </div>

    <?php if ($error):   ?><div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>

    <!-- Progress Steps -->
    <div class="progress-steps mb-3">
        <div class="step-item active"><div class="step-circle">1</div><div class="step-label">Basic Info</div></div>
        <div class="step-item"><div class="step-circle">2</div><div class="step-label">Education</div></div>
        <div class="step-item"><div class="step-circle">3</div><div class="step-label">Documents</div></div>
        <div class="step-item"><div class="step-circle">4</div><div class="step-label">Submit</div></div>
    </div>

    <form method="POST" enctype="multipart/form-data" id="applyForm">
        <input type="hidden" name="course_id" value="<?= $course['id'] ?>">

        <!-- SECTION 1: Basic / Family Info -->
        <div class="form-section">
            <div class="form-section-title"><i class="fas fa-users"></i> Family Information</div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Father's Name <span class="required">*</span></label>
                    <input type="text" name="father_name" class="form-control" placeholder="Father's full name" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Mother's Name <span class="required">*</span></label>
                    <input type="text" name="mother_name" class="form-control" placeholder="Mother's full name" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Annual Family Income (₹)</label>
                    <input type="number" name="family_income" class="form-control" placeholder="In Rupees" min="0">
                </div>
                <div class="form-group">
                    <label class="form-label">Sponsorship Type</label>
                    <select name="sponsorship_type" class="form-control">
                        <option value="Self">Self-Sponsored</option>
                        <option value="Company">Company Sponsored</option>
                        <option value="Government">Government Sponsored</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Sponsor Name (if applicable)</label>
                    <input type="text" name="sponsor_name" class="form-control" placeholder="Company / Organization name">
                </div>
            </div>
        </div>

        <!-- SECTION 2: Education Details -->
        <div class="form-section">
            <div class="form-section-title"><i class="fas fa-graduation-cap"></i> Educational Qualifications</div>

            <div style="margin-bottom:20px;">
                <h4 style="font-size:14px; color:var(--gray); margin-bottom:12px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">10th Standard</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Board / University <span class="required">*</span></label>
                        <input type="text" name="tenth_board" class="form-control" placeholder="e.g. CBSE, SSLC" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Year of Passing <span class="required">*</span></label>
                        <select name="tenth_year" class="form-control" required>
                            <option value="">Select Year</option>
                            <?php for($y=date('Y'); $y>=1990; $y--) echo "<option>$y</option>"; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Percentage / Grade</label>
                        <input type="number" name="tenth_percentage" class="form-control" placeholder="e.g. 75.5" min="0" max="100" step="0.1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">School Name</label>
                        <input type="text" name="tenth_school" class="form-control" placeholder="School / Institution name">
                    </div>
                </div>
            </div>

            <div style="margin-bottom:20px;">
                <h4 style="font-size:14px; color:var(--gray); margin-bottom:12px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">12th Standard / Intermediate</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Board / University</label>
                        <input type="text" name="twelfth_board" class="form-control" placeholder="e.g. CBSE, HSC">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Year of Passing</label>
                        <select name="twelfth_year" class="form-control">
                            <option value="">Select Year</option>
                            <?php for($y=date('Y'); $y>=1990; $y--) echo "<option>$y</option>"; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Percentage / Grade</label>
                        <input type="number" name="twelfth_percentage" class="form-control" placeholder="e.g. 82.0" min="0" max="100" step="0.1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">School / College Name</label>
                        <input type="text" name="twelfth_school" class="form-control" placeholder="Institution name">
                    </div>
                </div>
            </div>

            <div>
                <h4 style="font-size:14px; color:var(--gray); margin-bottom:12px; font-weight:600; text-transform:uppercase; letter-spacing:0.5px;">Degree / Diploma (if applicable)</h4>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">College / University</label>
                        <input type="text" name="degree_college" class="form-control" placeholder="College name">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Year of Passing</label>
                        <select name="degree_year" class="form-control">
                            <option value="">Select Year</option>
                            <?php for($y=date('Y'); $y>=1990; $y--) echo "<option>$y</option>"; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Percentage / CGPA</label>
                        <input type="number" name="degree_percentage" class="form-control" placeholder="e.g. 72.3" min="0" max="100" step="0.1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Specialization</label>
                        <input type="text" name="degree_specialization" class="form-control" placeholder="e.g. Marine Engineering">
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 3: Documents -->
        <div class="form-section">
            <div class="form-section-title"><i class="fas fa-file-upload"></i> Document Uploads</div>
            <p style="font-size:13px; color:var(--gray); margin-bottom:20px;">
                Upload scanned copies. Accepted formats: PDF, JPG, PNG. Max 2MB per file.
                <span style="color:var(--secondary);">*</span> = Required
            </p>
            <div class="doc-upload-grid">
                <?php
                $docs = [
                    ['passport',           'Passport / INDOS Card',              true],
                    ['degree_certificate', 'Degree / Provisional Certificate',   false],
                    ['tenth_certificate',  '10th Certificate',                   true],
                    ['twelfth_certificate','12th Certificate',                   false],
                    ['medical_certificate','Medical Certificate (DG Approved)',  true],
                    ['caste_certificate',  'Caste / Category Certificate',       false],
                ];
                foreach($docs as $doc): ?>
                <div class="doc-upload-item" id="doc_<?= $doc[0] ?>">
                    <div class="doc-name">
                        <i class="fas fa-file-alt" style="color:var(--primary);"></i>
                        <?= $doc[1] ?>
                        <?php if($doc[2]): ?><span class="required">*</span><?php endif; ?>
                    </div>
                    <input type="file" name="<?= $doc[0] ?>" accept=".pdf,.jpg,.jpeg,.png"
                           class="form-control" style="font-size:12px;"
                           onchange="markUploaded('<?= $doc[0] ?>', this)">
                    <div class="upload-status" style="font-size:11px; margin-top:5px; color:var(--gray);"></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- SECTION 4: Fee Calculation -->
        <div class="form-section" style="background:#f0f8ff; border-color:#bee3f8;">
            <div class="form-section-title" style="color:var(--primary); border-color:var(--primary);">
                <i class="fas fa-rupee-sign"></i> Fee Calculation
            </div>
            <?php
            $base = $course['fees'];
            $cat  = $student['category'];
            $gen  = $student['gender'];
            $st   = $student['state'];
            $final = $base;
            $waiver_msg = '';
            if (in_array($cat, ['SC','ST'])) {
                $final = $base * 0.5;
                $waiver_msg = '⭐ SC/ST Waiver: 50% fee reduction applied';
            } elseif ($gen === 'Female') {
                $final = $base * 0.9;
                $waiver_msg = '⭐ Female Candidate: 10% fee reduction applied';
            } elseif ($st === 'Lakshadweep') {
                $final = $base * 0.75;
                $waiver_msg = '⭐ Lakshadweep Student: 25% fee reduction applied';
            }
            ?>
            <div style="display:flex; gap:20px; flex-wrap:wrap; align-items:center;">
                <div style="flex:1;">
                    <table style="width:100%; font-size:14px;">
                        <tr style="border-bottom:1px solid var(--border);">
                            <td style="padding:8px 0; color:var(--gray);">Base Course Fee</td>
                            <td style="padding:8px 0; text-align:right; font-weight:600;">₹<?= number_format($base, 2) ?></td>
                        </tr>
                        <?php if ($waiver_msg): ?>
                        <tr style="border-bottom:1px solid var(--border);">
                            <td style="padding:8px 0; color:var(--success);"><?= $waiver_msg ?></td>
                            <td style="padding:8px 0; text-align:right; color:var(--success); font-weight:600;">
                                -₹<?= number_format($base - $final, 2) ?>
                            </td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                            <td style="padding:10px 0; font-weight:800; font-size:16px; color:var(--primary);">Amount Payable</td>
                            <td style="padding:10px 0; text-align:right; font-weight:800; font-size:20px; color:var(--primary);">₹<?= number_format($final, 2) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Declaration -->
        <div class="form-group">
            <label style="display:flex; gap:10px; align-items:flex-start; cursor:pointer; font-size:13px;">
                <input type="checkbox" id="declarationCheck" required style="margin-top:3px; width:16px; height:16px; flex-shrink:0;">
                <span>I declare that all information provided is true and correct to the best of my knowledge. I understand that false information may lead to cancellation of my application/admission.</span>
            </label>
        </div>

        <!-- Submit Buttons -->
        <div style="display:flex; gap:15px; flex-wrap:wrap;">
            <button type="submit" name="action" value="save" class="btn btn-primary btn-lg">
                <i class="fas fa-save"></i> Save as Draft
            </button>
            <button type="submit" name="action" value="submit" class="btn btn-success btn-lg">
                <i class="fas fa-paper-plane"></i> Submit Application
            </button>
            <a href="courses.php" class="btn btn-lg" style="background:#f0f0f0; color:var(--dark);">
                <i class="fas fa-times"></i> Cancel
            </a>
        </div>
        <p style="font-size:12px; color:var(--gray); margin-top:10px;">
            <i class="fas fa-info-circle"></i> <strong>Save as Draft</strong> allows you to complete the form later. <strong>Submit</strong> sends the application for review.
        </p>
    </form>
    <?php endif; ?>
</div>

<footer class="footer">
    <strong>METI - Cochin Shipyard Limited</strong> | Kochi - 682 015, Kerala
    <br><small>© <?= date('Y') ?> Cochin Shipyard Limited. All Rights Reserved.</small>
</footer>

<script>
function markUploaded(docId, input) {
    const item   = document.getElementById('doc_' + docId);
    const status = item.querySelector('.upload-status');
    if (input.files && input.files[0]) {
        const file = input.files[0];
        if (file.size > 2 * 1024 * 1024) {
            status.innerHTML = '<span style="color:var(--danger);"><i class="fas fa-times-circle"></i> File too large (max 2MB)</span>';
            item.classList.add('required-missing');
            item.classList.remove('uploaded');
            input.value = '';
        } else {
            item.classList.add('uploaded');
            item.classList.remove('required-missing');
            status.innerHTML = '<span style="color:var(--success);"><i class="fas fa-check-circle"></i> ' + file.name + ' (' + (file.size/1024).toFixed(1) + 'KB)</span>';
        }
    }
}

// Step indicator animation
document.getElementById('applyForm')?.addEventListener('submit', function(e) {
    const steps = document.querySelectorAll('.step-item');
    steps.forEach((s, i) => {
        setTimeout(() => s.classList.add('active'), i * 200);
    });
});
</script>
</body>
</html>
