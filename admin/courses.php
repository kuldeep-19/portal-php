<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }
require_once '../includes/db.php';

$success = $error = '';

// Handle Create/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = sanitize($conn, $_POST['course_name']);
    $code        = sanitize($conn, $_POST['course_code']);
    $duration    = sanitize($conn, $_POST['duration']);
    $seats       = (int)$_POST['total_seats'];
    $available   = (int)$_POST['available_seats'];
    $fees        = (float)$_POST['fees'];
    $description = sanitize($conn, $_POST['description']);
    $eligibility = sanitize($conn, $_POST['eligibility']);
    $reg_start   = sanitize($conn, $_POST['reg_start_date']);
    $reg_end     = sanitize($conn, $_POST['reg_end_date']);
    $start_date  = sanitize($conn, $_POST['course_start_date']);
    $status      = sanitize($conn, $_POST['status']);
    $edit_id     = (int)($_POST['edit_id'] ?? 0);

    if ($edit_id) {
        $stmt = $conn->prepare("UPDATE courses SET course_name=?, course_code=?, duration=?, total_seats=?, available_seats=?, fees=?, description=?, eligibility=?, reg_start_date=?, reg_end_date=?, course_start_date=?, status=? WHERE id=?");
        $stmt->bind_param("sssiidssssss i", $name, $code, $duration, $seats, $available, $fees, $description, $eligibility, $reg_start, $reg_end, $start_date, $status, $edit_id);
        $stmt->execute();
        $success = 'Course updated successfully!';
    } else {
        $stmt = $conn->prepare("INSERT INTO courses (course_name, course_code, duration, total_seats, available_seats, fees, description, eligibility, reg_start_date, reg_end_date, course_start_date, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("sssiidsssss s", $name, $code, $duration, $seats, $available, $fees, $description, $eligibility, $reg_start, $reg_end, $start_date, $status);
        $stmt->execute();
        $success = 'Course created successfully!';
    }
}

// Handle Delete/Status
if (isset($_GET['action'])) {
    $id = (int)$_GET['id'];
    if ($_GET['action'] === 'delete')     $conn->query("UPDATE courses SET status='inactive' WHERE id=$id");
    if ($_GET['action'] === 'activate')   $conn->query("UPDATE courses SET status='active' WHERE id=$id");
    header("Location: courses.php"); exit();
}

// Edit mode
$edit_course = null;
if (isset($_GET['edit'])) {
    $edit_course = $conn->query("SELECT * FROM courses WHERE id=".(int)$_GET['edit'])->fetch_assoc();
}

$courses = $conn->query("SELECT c.*, (SELECT COUNT(*) FROM applications WHERE course_id=c.id) as app_count, (SELECT COUNT(*) FROM enrollments WHERE course_id=c.id AND status='active') as enrollment_count FROM courses c ORDER BY c.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Course Management - METI Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include 'partials/admin_header.php'; ?>
<div class="portal-layout">
<?php include 'partials/admin_sidebar.php'; ?>
<main class="portal-content">

    <div class="page-header">
        <div class="page-title">
            <div class="page-icon" style="background:linear-gradient(135deg,#8b0000,#c8102e);"><i class="fas fa-book"></i></div>
            Course Management
        </div>
        <button class="btn btn-accent btn-sm" onclick="document.getElementById('courseModal').classList.add('open')">
            <i class="fas fa-plus-circle"></i> Add New Course
        </button>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?><button class="close-btn" onclick="this.parentElement.remove()">×</button></div><?php endif; ?>

    <div class="card">
        <div class="card-header" style="background:linear-gradient(135deg,#1a0030,#8b0000);">
            <i class="fas fa-list"></i> All Courses (<?= $courses->num_rows ?>)
        </div>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>#</th><th>Course Name</th><th>Code</th><th>Duration</th>
                        <th>Seats</th><th>Fee</th><th>Applications</th>
                        <th>Enrolled</th><th>Reg. Deadline</th><th>Status</th><th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i=1; while($c = $courses->fetch_assoc()):
                    $sc = ['active'=>'success','inactive'=>'secondary','closed'=>'danger'];
                    $bc = $sc[$c['status']] ?? 'secondary';
                ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td>
                        <strong><?= htmlspecialchars($c['course_name']) ?></strong><br>
                        <small style="color:var(--gray); font-size:11px;"><?= htmlspecialchars(substr($c['description']??'',0,60)) ?>...</small>
                    </td>
                    <td style="font-size:12px; font-weight:700; color:var(--primary);"><?= htmlspecialchars($c['course_code']) ?></td>
                    <td style="font-size:12px;"><?= htmlspecialchars($c['duration']) ?></td>
                    <td style="text-align:center;">
                        <strong><?= $c['available_seats'] ?></strong><span style="color:var(--gray);">/<?= $c['total_seats'] ?></span><br>
                        <div style="height:4px; background:#e9ecef; border-radius:2px; width:60px; margin-top:3px;">
                            <div style="height:100%; background:var(--success); border-radius:2px; width:<?= $c['total_seats']>0 ? ($c['available_seats']/$c['total_seats'])*100 : 0 ?>%;"></div>
                        </div>
                    </td>
                    <td><strong>₹<?= number_format($c['fees'],2) ?></strong></td>
                    <td style="text-align:center; font-weight:700; color:var(--primary);"><?= $c['app_count'] ?></td>
                    <td style="text-align:center;">
                        <span class="badge badge-success"><?= $c['enrollment_count'] ?></span>
                    </td>
                    <td style="font-size:12px;">
                        <?= $c['reg_end_date'] ? date('d M Y', strtotime($c['reg_end_date'])) : '—' ?>
                        <?php if($c['reg_end_date'] && strtotime($c['reg_end_date']) < time()): ?>
                        <span style="color:var(--danger); font-size:11px;"><br><i class="fas fa-exclamation-triangle"></i> Expired</span>
                        <?php endif; ?>
                    </td>
                    <td><span class="badge badge-<?= $bc ?>"><?= ucfirst($c['status']) ?></span></td>
                    <td style="white-space:nowrap;">
                        <a href="?edit=<?= $c['id'] ?>" class="btn btn-primary btn-sm" onclick="openEditModal(<?= htmlspecialchars(json_encode($c)) ?>); return false;"><i class="fas fa-edit"></i></a>
                        <?php if($c['status'] === 'active'): ?>
                        <a href="?action=delete&id=<?= $c['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Deactivate this course?')"><i class="fas fa-times"></i></a>
                        <?php else: ?>
                        <a href="?action=activate&id=<?= $c['id'] ?>" class="btn btn-success btn-sm" onclick="return confirm('Activate this course?')"><i class="fas fa-check"></i></a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>
</div>
<footer class="footer" style="background:#1a0030;"><strong>METI Admin Panel</strong> — © <?= date('Y') ?></footer>

<!-- Course Modal -->
<div class="modal-overlay" id="courseModal">
    <div class="modal" style="max-width:780px; max-height:90vh; overflow-y:auto;">
        <div class="modal-header">
            <h3 id="modalTitle"><i class="fas fa-plus-circle"></i> Add New Course</h3>
            <button class="modal-close" onclick="document.getElementById('courseModal').classList.remove('open')">×</button>
        </div>
        <form method="POST" id="courseForm">
            <input type="hidden" name="edit_id" id="editId" value="0">
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Course Name <span class="required">*</span></label>
                        <input type="text" name="course_name" id="f_course_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Course Code <span class="required">*</span></label>
                        <input type="text" name="course_code" id="f_course_code" class="form-control" placeholder="e.g. METI-GP-2024" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Duration <span class="required">*</span></label>
                        <input type="text" name="duration" id="f_duration" class="form-control" placeholder="e.g. 6 Months" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Total Seats <span class="required">*</span></label>
                        <input type="number" name="total_seats" id="f_total_seats" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Available Seats</label>
                        <input type="number" name="available_seats" id="f_available_seats" class="form-control" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Course Fee (₹) <span class="required">*</span></label>
                        <input type="number" name="fees" id="f_fees" class="form-control" min="0" step="0.01" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" id="f_description" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Eligibility Criteria</label>
                    <textarea name="eligibility" id="f_eligibility" class="form-control" rows="2"></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Registration Start</label>
                        <input type="date" name="reg_start_date" id="f_reg_start" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Registration End</label>
                        <input type="date" name="reg_end_date" id="f_reg_end" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Course Start Date</label>
                        <input type="date" name="course_start_date" id="f_course_start" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" id="f_status" class="form-control">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="closed">Closed</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm" style="background:#f0f0f0;" onclick="document.getElementById('courseModal').classList.remove('open')">Cancel</button>
                <button type="submit" class="btn btn-primary btn-sm" id="submitBtn"><i class="fas fa-save"></i> Save Course</button>
            </div>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('.modal-overlay').forEach(el => {
    el.addEventListener('click', e => { if(e.target===el) el.classList.remove('open'); });
});

function openEditModal(course) {
    document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Course';
    document.getElementById('editId').value = course.id;
    document.getElementById('f_course_name').value    = course.course_name || '';
    document.getElementById('f_course_code').value    = course.course_code || '';
    document.getElementById('f_duration').value       = course.duration || '';
    document.getElementById('f_total_seats').value    = course.total_seats || '';
    document.getElementById('f_available_seats').value= course.available_seats || '';
    document.getElementById('f_fees').value           = course.fees || '';
    document.getElementById('f_description').value    = course.description || '';
    document.getElementById('f_eligibility').value    = course.eligibility || '';
    document.getElementById('f_reg_start').value      = course.reg_start_date || '';
    document.getElementById('f_reg_end').value        = course.reg_end_date || '';
    document.getElementById('f_course_start').value   = course.course_start_date || '';
    document.getElementById('f_status').value         = course.status || 'active';
    document.getElementById('courseModal').classList.add('open');
}
</script>
</body>
</html>
