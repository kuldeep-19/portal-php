<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header("Location: login.php"); exit(); }
require_once '../includes/db.php';

$success = $error = '';

// Handle send notification
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title      = sanitize($conn, $_POST['title']);
    $message    = sanitize($conn, $_POST['message']);
    $type       = sanitize($conn, $_POST['type']);
    $target     = $_POST['target']; // 'all', 'enrolled', or specific student_id

    if ($target === 'all') {
        $students_res = $conn->query("SELECT id FROM students WHERE status='active'");
        while($s = $students_res->fetch_assoc()) {
            $conn->query("INSERT INTO notifications (student_id, title, message, type) VALUES ({$s['id']}, '$title', '$message', '$type')");
        }
        $success = 'Notification sent to all active students!';
    } elseif ($target === 'enrolled') {
        $students_res = $conn->query("SELECT DISTINCT student_id FROM enrollments WHERE status='active'");
        while($s = $students_res->fetch_assoc()) {
            $conn->query("INSERT INTO notifications (student_id, title, message, type) VALUES ({$s['student_id']}, '$title', '$message', '$type')");
        }
        $success = 'Notification sent to all enrolled students!';
    } elseif (is_numeric($target)) {
        $conn->query("INSERT INTO notifications (student_id, title, message, type) VALUES ($target, '$title', '$message', '$type')");
        $success = 'Notification sent to selected student!';
    }
}

// Recent notifications sent
$recent_notifs = $conn->query("SELECT n.*, s.full_name FROM notifications n JOIN students s ON n.student_id=s.id ORDER BY n.created_at DESC LIMIT 50");
// Students list for targeting
$all_students  = $conn->query("SELECT id, full_name, mobile FROM students WHERE status='active' ORDER BY full_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - METI Admin</title>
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
            <div class="page-icon" style="background:linear-gradient(135deg,#8b0000,#c8102e);"><i class="fas fa-bell"></i></div>
            Notifications
        </div>
    </div>

    <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= $success ?></div><?php endif; ?>

    <div style="display:grid; grid-template-columns:1fr 1.5fr; gap:25px; align-items:start;">

        <!-- Send Notification Form -->
        <div class="card">
            <div class="card-header" style="background:linear-gradient(135deg,#1a0030,#8b0000);">
                <i class="fas fa-paper-plane"></i> Send Notification
            </div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label">Target Audience <span class="required">*</span></label>
                        <select name="target" class="form-control" id="targetSelect" required>
                            <option value="all">📢 All Active Students</option>
                            <option value="enrolled">🎓 All Enrolled Students</option>
                            <optgroup label="Individual Student">
                                <?php while($s = $all_students->fetch_assoc()): ?>
                                <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['full_name']) ?> (<?= $s['mobile'] ?>)</option>
                                <?php endwhile; ?>
                            </optgroup>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Notification Type</label>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                            <?php
                            $types = [
                                ['info',   'fas fa-info-circle',         'Info',    '#17a2b8'],
                                ['success','fas fa-check-circle',        'Success', '#28a745'],
                                ['warning','fas fa-exclamation-triangle','Warning', '#856404'],
                                ['danger', 'fas fa-times-circle',        'Alert',   '#dc3545'],
                            ];
                            foreach($types as $t):
                            ?>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; padding:10px; border:2px solid var(--border); border-radius:8px; font-size:13px; transition:all 0.2s;">
                                <input type="radio" name="type" value="<?= $t[0] ?>" <?= $t[0]==='info'?'checked':'' ?> style="accent-color:<?= $t[3] ?>;">
                                <i class="<?= $t[1] ?>" style="color:<?= $t[3] ?>;"></i>
                                <?= $t[2] ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Title <span class="required">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="Notification title..." required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Message <span class="required">*</span></label>
                        <textarea name="message" class="form-control" rows="4" placeholder="Write your notification message..." required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block btn-lg">
                        <i class="fas fa-paper-plane"></i> Send Notification
                    </button>
                </form>
            </div>
        </div>

        <!-- Recent Notifications -->
        <div class="card">
            <div class="card-header" style="background:linear-gradient(135deg,#1a0030,#8b0000);">
                <i class="fas fa-history"></i> Recent Notifications
            </div>
            <div class="card-body" style="padding:0; max-height:600px; overflow-y:auto;">
                <?php
                $icons = ['info'=>['fas fa-info-circle','var(--info)'],'success'=>['fas fa-check-circle','var(--success)'],'warning'=>['fas fa-exclamation-triangle','#856404'],'danger'=>['fas fa-times-circle','var(--danger)']];
                while($n = $recent_notifs->fetch_assoc()):
                    $ic = $icons[$n['type']] ?? $icons['info'];
                ?>
                <div style="padding:15px 20px; border-bottom:1px solid #f0f0f0; display:flex; gap:15px; align-items:flex-start;">
                    <div style="width:38px; height:38px; border-radius:50%; background:<?= $ic[1] ?>18; color:<?= $ic[1] ?>; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0;">
                        <i class="<?= $ic[0] ?>"></i>
                    </div>
                    <div style="flex:1; min-width:0;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:8px;">
                            <strong style="font-size:13px;"><?= htmlspecialchars($n['title']) ?></strong>
                            <small style="color:var(--gray); font-size:11px; flex-shrink:0;"><?= date('d M, H:i', strtotime($n['created_at'])) ?></small>
                        </div>
                        <div style="font-size:12px; color:var(--primary); margin:2px 0;">
                            <i class="fas fa-user"></i> <?= htmlspecialchars($n['full_name']) ?>
                        </div>
                        <p style="font-size:12px; color:#555; margin:3px 0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?= htmlspecialchars($n['message']) ?></p>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>
</main>
</div>
<footer class="footer" style="background:#1a0030;"><strong>METI Admin Panel</strong> — © <?= date('Y') ?></footer>
</body>
</html>
