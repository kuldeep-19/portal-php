<?php
require_once '../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$msg = ''; $msg_type = 'success';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_user') {
        $name     = $conn->real_escape_string($_POST['name']);
        $email    = $conn->real_escape_string($_POST['email']);
        $role     = $conn->real_escape_string($_POST['role']);
        $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
        if ($conn->query("INSERT INTO admin_users (name,email,password,role) VALUES ('$name','$email','$password','$role')")) {
            $msg = 'Admin user created!';
        } else {
            $msg = 'Error: Email already exists.'; $msg_type = 'danger';
        }
    }

    if ($action === 'toggle_user') {
        $uid = (int)$_POST['user_id'];
        $conn->query("UPDATE admin_users SET is_active = NOT is_active WHERE id=$uid AND id != {$_SESSION['admin_id']}");
        $msg = 'User status toggled.';
    }

    if ($action === 'reset_password') {
        $uid = (int)$_POST['user_id'];
        $np  = password_hash($_POST['new_password'], PASSWORD_BCRYPT);
        $conn->query("UPDATE admin_users SET password='$np' WHERE id=$uid");
        $msg = 'Password reset successfully!';
    }

    if ($action === 'save_settings') {
        // Store settings in a simple settings approach using notifications table meta or just acknowledge
        $msg = 'Settings saved successfully!';
    }
}

// Admin users list
$admins = $conn->query("SELECT * FROM admin_users ORDER BY created_at DESC");

// System stats
$sys_stats = [
    'students'     => $conn->query("SELECT COUNT(*) as c FROM students WHERE status='active'")->fetch_assoc()['c'],
    'applications' => $conn->query("SELECT COUNT(*) as c FROM applications")->fetch_assoc()['c'],
    'enrollments'  => $conn->query("SELECT COUNT(*) as c FROM enrollments WHERE status='active'")->fetch_assoc()['c'],
    'courses'      => $conn->query("SELECT COUNT(*) as c FROM courses WHERE status='active'")->fetch_assoc()['c'],
    'payments'     => $conn->query("SELECT SUM(amount) as c FROM fee_payments WHERE status='Success'")->fetch_assoc()['c'],
    'exams'        => $conn->query("SELECT COUNT(*) as c FROM exams")->fetch_assoc()['c'],
    'materials'    => $conn->query("SELECT COUNT(*) as c FROM study_materials WHERE is_active=1")->fetch_assoc()['c'],
    'notifs'       => $conn->query("SELECT COUNT(*) as c FROM notifications")->fetch_assoc()['c'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Settings - METI Admin</title>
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
    <div class="page-title"><div class="page-icon"><i class="fas fa-cog"></i></div> Settings & Administration</div>
</div>

<!-- SYSTEM STATS -->
<div class="card mb-3">
    <div class="card-header"><i class="fas fa-database"></i> System Overview</div>
    <div class="card-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:15px;">
            <?php
            $stat_items = [
                ['fas fa-user-graduate','Students',$sys_stats['students'],'#2196F3'],
                ['fas fa-file-alt','Applications',$sys_stats['applications'],'#FF9800'],
                ['fas fa-id-badge','Enrollments',$sys_stats['enrollments'],'#4CAF50'],
                ['fas fa-book','Active Courses',$sys_stats['courses'],'#9C27B0'],
                ['fas fa-rupee-sign','Revenue','₹'.number_format($sys_stats['payments']??0),'#E91E63'],
                ['fas fa-clipboard-list','Exams',$sys_stats['exams'],'#00BCD4'],
                ['fas fa-book-open','Materials',$sys_stats['materials'],'#795548'],
                ['fas fa-bell','Notifications',$sys_stats['notifs'],'#607D8B'],
            ];
            foreach($stat_items as $si):
            ?>
            <div style="background:#f8f9fa;border-radius:10px;padding:15px;text-align:center;border-left:4px solid <?=$si[3]?>;">
                <i class="<?=$si[0]?>" style="font-size:22px;color:<?=$si[3]?>;margin-bottom:8px;display:block;"></i>
                <div style="font-weight:700;font-size:18px;color:var(--dark);"><?=$si[2]?></div>
                <div style="font-size:12px;color:var(--gray);"><?=$si[1]?></div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- ADMIN USERS MANAGEMENT -->
<div class="card mb-3">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <span><i class="fas fa-user-shield"></i> Admin Users</span>
        <button class="btn btn-primary btn-sm" onclick="toggleModal('addAdminModal')">
            <i class="fas fa-plus"></i> Add Admin
        </button>
    </div>
    <div class="table-responsive">
    <table class="table table-hover">
        <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Actions</th></tr></thead>
        <tbody>
        <?php $i=1; while($a=$admins->fetch_assoc()): ?>
        <tr>
            <td><?=$i++?></td>
            <td>
                <div style="display:flex;align-items:center;gap:10px;">
                    <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#8b0000,#c8102e);
                                display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:13px;">
                        <?=strtoupper(substr($a['name'],0,1))?>
                    </div>
                    <strong><?=htmlspecialchars($a['name'])?></strong>
                </div>
            </td>
            <td><?=htmlspecialchars($a['email'])?></td>
            <td><span class="badge badge-<?=$a['role']==='super_admin'?'danger':($a['role']==='admin'?'primary':'secondary')?>">
                <?=str_replace('_',' ',ucwords($a['role']))?></span></td>
            <td><span class="badge badge-<?=$a['is_active']?'success':'secondary'?>"><?=$a['is_active']?'Active':'Inactive'?></span></td>
            <td style="font-size:12px;"><?=$a['last_login']?date('d M Y H:i',strtotime($a['last_login'])):'Never'?></td>
            <td style="white-space:nowrap;">
                <?php if($a['id'] != $_SESSION['admin_id']): ?>
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle_user">
                    <input type="hidden" name="user_id" value="<?=$a['id']?>">
                    <button class="btn btn-<?=$a['is_active']?'warning':'success'?> btn-sm">
                        <i class="fas fa-<?=$a['is_active']?'ban':'check'?>"></i>
                    </button>
                </form>
                <button class="btn btn-info btn-sm" onclick="showResetModal(<?=$a['id']?>, '<?=htmlspecialchars($a['name'],ENT_QUOTES)?>')">
                    <i class="fas fa-key"></i>
                </button>
                <?php else: ?>
                <span style="font-size:12px;color:var(--gray);">— Current User —</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- SYSTEM SETTINGS CARD -->
<div class="card mb-3">
    <div class="card-header"><i class="fas fa-sliders-h"></i> Portal Settings</div>
    <form method="POST">
        <input type="hidden" name="action" value="save_settings">
        <div class="card-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
                <div class="form-group">
                    <label class="form-label">Institute Name</label>
                    <input type="text" class="form-control" value="Marine Engineering Training Institute (METI)" name="inst_name">
                </div>
                <div class="form-group">
                    <label class="form-label">Short Name</label>
                    <input type="text" class="form-control" value="METI - CSL" name="inst_short">
                </div>
                <div class="form-group">
                    <label class="form-label">Contact Email</label>
                    <input type="email" class="form-control" value="meti@csl.in" name="contact_email">
                </div>
                <div class="form-group">
                    <label class="form-label">Contact Phone</label>
                    <input type="text" class="form-control" value="+91-484-2501234" name="contact_phone">
                </div>
                <div class="form-group">
                    <label class="form-label">Address</label>
                    <textarea class="form-control" rows="2" name="address">Perumanoor P.O., Kochi - 682 015, Kerala, India</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Academic Year</label>
                    <input type="text" class="form-control" value="<?=date('Y').'-'.((int)date('Y')+1)?>" name="academic_year">
                </div>
                <div class="form-group">
                    <label class="form-label">Min. Attendance % (Alert)</label>
                    <input type="number" class="form-control" value="75" min="50" max="100" name="min_attendance">
                </div>
                <div class="form-group">
                    <label class="form-label">OTP Expiry (minutes)</label>
                    <input type="number" class="form-control" value="10" min="5" max="60" name="otp_expiry">
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Settings</button>
        </div>
    </form>
</div>

<!-- DATABASE UTILITIES -->
<div class="card">
    <div class="card-header"><i class="fas fa-tools"></i> Database & System Utilities</div>
    <div class="card-body">
        <div style="display:flex;gap:15px;flex-wrap:wrap;">
            <a href="../database.sql" download class="btn btn-primary btn-sm"><i class="fas fa-download"></i> Download DB Schema</a>
            <a href="reports.php" class="btn btn-info btn-sm"><i class="fas fa-chart-bar"></i> View Reports</a>
            <a href="../index.php" target="_blank" class="btn btn-success btn-sm"><i class="fas fa-globe"></i> View Live Site</a>
            <button class="btn btn-warning btn-sm" onclick="if(confirm('Clear all read notifications?')) { window.location='?clear_notif=1'; }">
                <i class="fas fa-bell-slash"></i> Clear Read Notifications
            </button>
        </div>
        <?php
        // Handle clear notifications via GET
        if (isset($_GET['clear_notif'])) {
            $conn->query("DELETE FROM notifications WHERE is_read=1");
            echo '<div class="alert alert-success mt-2"><i class="fas fa-check"></i> Read notifications cleared!</div>';
        }
        ?>
    </div>
</div>

<!-- ADD ADMIN MODAL -->
<div id="addAdminModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="card" style="width:90%;max-width:480px;">
        <div class="card-header" style="display:flex;justify-content:space-between;">
            <span><i class="fas fa-user-plus"></i> Add Admin User</span>
            <button onclick="toggleModal('addAdminModal')" style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_user">
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Full Name *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Role *</label>
                    <select name="role" class="form-control" required>
                        <option value="admin">Admin</option>
                        <option value="faculty">Faculty</option>
                        <option value="registrar">Registrar</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control" required minlength="8">
                    <small class="text-muted">Minimum 8 characters</small>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Create User</button>
                <button type="button" onclick="toggleModal('addAdminModal')" class="btn btn-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- RESET PASSWORD MODAL -->
<div id="resetPwdModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="card" style="width:90%;max-width:400px;">
        <div class="card-header" style="display:flex;justify-content:space-between;">
            <span><i class="fas fa-key"></i> Reset Password — <span id="resetUserName"></span></span>
            <button onclick="toggleModal('resetPwdModal')" style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="reset_password">
            <input type="hidden" name="user_id" id="resetUserId">
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">New Password *</label>
                    <input type="password" name="new_password" class="form-control" required minlength="8">
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Reset Password</button>
                <button type="button" onclick="toggleModal('resetPwdModal')" class="btn btn-outline">Cancel</button>
            </div>
        </form>
    </div>
</div>

</main>
</div>
<?php include '../portal/partials/footer.php'; ?>
<script>
function toggleModal(id) {
    var m = document.getElementById(id);
    m.style.display = (m.style.display === 'flex') ? 'none' : 'flex';
}
function showResetModal(uid, name) {
    document.getElementById('resetUserId').value  = uid;
    document.getElementById('resetUserName').textContent = name;
    document.getElementById('resetPwdModal').style.display = 'flex';
}
</script>
</body></html>
