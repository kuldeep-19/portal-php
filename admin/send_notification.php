<?php
require_once '../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$msg = ''; $msg_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'send_notification') {
        $title      = $conn->real_escape_string($_POST['title']);
        $message    = $conn->real_escape_string($_POST['message']);
        $type       = $conn->real_escape_string($_POST['notif_type']);
        $target     = $_POST['target'];
        $student_id = isset($_POST['student_id']) ? (int)$_POST['student_id'] : 0;

        if ($target === 'all') {
            // Send to all active students
            $students = $conn->query("SELECT id FROM students WHERE status='active'");
            while ($s = $students->fetch_assoc()) {
                $sid = $s['id'];
                $conn->query("INSERT INTO notifications (student_id,title,message,type) VALUES ($sid,'$title','$message','$type')");
            }
            $msg = 'Notification sent to all active students!';
        } elseif ($target === 'course' && !empty($_POST['course_id'])) {
            $course_id = (int)$_POST['course_id'];
            $students  = $conn->query("SELECT DISTINCT e.student_id FROM enrollments e WHERE e.course_id=$course_id AND e.status='active'");
            while ($s = $students->fetch_assoc()) {
                $sid = $s['student_id'];
                $conn->query("INSERT INTO notifications (student_id,title,message,type) VALUES ($sid,'$title','$message','$type')");
            }
            $msg = 'Notification sent to all students in selected course!';
        } elseif ($target === 'student' && $student_id) {
            $conn->query("INSERT INTO notifications (student_id,title,message,type) VALUES ($student_id,'$title','$message','$type')");
            $msg = 'Notification sent to selected student!';
        }
    }

    if ($action === 'delete_notification') {
        $nid = (int)$_POST['notif_id'];
        $conn->query("DELETE FROM notifications WHERE id=$nid");
        $msg = 'Notification deleted.'; $msg_type = 'warning';
    }

    if ($action === 'delete_all_read') {
        $conn->query("DELETE FROM notifications WHERE is_read=1");
        $msg = 'All read notifications deleted.'; $msg_type = 'warning';
    }
}

// Notification history
$notifs = $conn->query("SELECT n.*, s.full_name FROM notifications n
    LEFT JOIN students s ON n.student_id=s.id
    ORDER BY n.created_at DESC LIMIT 200");

// Stats
$stats = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(is_read=0) as unread,
    SUM(is_read=1) as read_count,
    SUM(type='info') as info,
    SUM(type='success') as success,
    SUM(type='warning') as warning,
    SUM(type='danger') as danger
    FROM notifications")->fetch_assoc();

$courses_list = $conn->query("SELECT id,course_name FROM courses WHERE status='active' ORDER BY course_name");
$students_list = $conn->query("SELECT s.id,s.full_name,e.roll_number FROM students s
    LEFT JOIN enrollments e ON e.student_id=s.id AND e.status='active'
    ORDER BY s.full_name LIMIT 500");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Notifications - METI Admin</title>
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
    <div class="page-title"><div class="page-icon"><i class="fas fa-bell"></i></div> Notifications</div>
    <div style="display:flex;gap:10px;">
        <button class="btn btn-primary btn-sm" onclick="toggleModal('sendNotifModal')">
            <i class="fas fa-paper-plane"></i> Send Notification
        </button>
        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete all read notifications?')">
            <input type="hidden" name="action" value="delete_all_read">
            <button class="btn btn-warning btn-sm"><i class="fas fa-trash"></i> Clear Read</button>
        </form>
    </div>
</div>

<!-- STATS -->
<div class="stats-grid mb-3" style="grid-template-columns:repeat(4,1fr);">
    <div class="stat-card"><div class="stat-icon"><i class="fas fa-bell"></i></div>
        <div class="stat-info"><h3><?=$stats['total']??0?></h3><p>Total Sent</p></div></div>
    <div class="stat-card warning"><div class="stat-icon"><i class="fas fa-envelope"></i></div>
        <div class="stat-info"><h3><?=$stats['unread']??0?></h3><p>Unread</p></div></div>
    <div class="stat-card success"><div class="stat-icon"><i class="fas fa-envelope-open"></i></div>
        <div class="stat-info"><h3><?=$stats['read_count']??0?></h3><p>Read</p></div></div>
    <div class="stat-card info"><div class="stat-icon"><i class="fas fa-paper-plane"></i></div>
        <div class="stat-info"><h3><?=$stats['success']??0?></h3><p>Success Alerts</p></div></div>
</div>

<!-- NOTIFICATION HISTORY TABLE -->
<div class="card">
    <div class="card-header"><i class="fas fa-history"></i> Notification History</div>
    <div class="table-responsive">
    <table class="table table-hover">
        <thead><tr>
            <th>#</th><th>Student</th><th>Title</th><th>Message</th>
            <th>Type</th><th>Status</th><th>Date</th><th>Action</th>
        </tr></thead>
        <tbody>
        <?php
        $type_badge = ['info'=>'info','success'=>'success','warning'=>'warning','danger'=>'danger'];
        $type_icon  = ['info'=>'fas fa-info-circle','success'=>'fas fa-check-circle','warning'=>'fas fa-exclamation-triangle','danger'=>'fas fa-times-circle'];
        $i = 1;
        if ($notifs && $notifs->num_rows > 0):
            while ($n = $notifs->fetch_assoc()):
        ?>
        <tr style="<?=!$n['is_read']?'background:#f0f4ff;':''?>">
            <td><?=$i++?></td>
            <td><?=$n['full_name']?htmlspecialchars($n['full_name']):'<em style="color:var(--gray);">Broadcast</em>'?></td>
            <td><strong><?=htmlspecialchars($n['title'])?></strong></td>
            <td style="max-width:300px;font-size:13px;"><?=htmlspecialchars(substr($n['message'],0,80)).(strlen($n['message'])>80?'...':'')?></td>
            <td>
                <span class="badge badge-<?=$type_badge[$n['type']]??'secondary'?>">
                    <i class="<?=$type_icon[$n['type']]??'fas fa-bell'?>"></i> <?=ucfirst($n['type'])?>
                </span>
            </td>
            <td>
                <span class="badge badge-<?=$n['is_read']?'secondary':'warning'?>">
                    <?=$n['is_read']?'Read':'Unread'?>
                </span>
            </td>
            <td style="font-size:12px;"><?=date('d M Y H:i',strtotime($n['created_at']))?></td>
            <td>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this notification?')">
                    <input type="hidden" name="action" value="delete_notification">
                    <input type="hidden" name="notif_id" value="<?=$n['id']?>">
                    <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                </form>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="8" class="text-center" style="padding:30px;color:var(--gray);">No notifications sent yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- SEND NOTIFICATION MODAL -->
<div id="sendNotifModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="card" style="width:90%;max-width:560px;max-height:90vh;overflow-y:auto;">
        <div class="card-header" style="display:flex;justify-content:space-between;">
            <span><i class="fas fa-paper-plane"></i> Send Notification</span>
            <button onclick="toggleModal('sendNotifModal')" style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="send_notification">
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Send To *</label>
                    <select name="target" class="form-control" id="notifTarget" onchange="showTargetField(this.value)" required>
                        <option value="all">All Active Students</option>
                        <option value="course">Specific Course</option>
                        <option value="student">Specific Student</option>
                    </select>
                </div>
                <div id="courseField" style="display:none;" class="form-group">
                    <label class="form-label">Select Course</label>
                    <select name="course_id" class="form-control">
                        <option value="">-- Select Course --</option>
                        <?php while($c=$courses_list->fetch_assoc()): ?>
                        <option value="<?=$c['id']?>"><?=htmlspecialchars($c['course_name'])?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div id="studentField" style="display:none;" class="form-group">
                    <label class="form-label">Select Student</label>
                    <select name="student_id" class="form-control">
                        <option value="">-- Select Student --</option>
                        <?php while($s=$students_list->fetch_assoc()): ?>
                        <option value="<?=$s['id']?>"><?=htmlspecialchars($s['full_name'])?><?=$s['roll_number']?' ('.$s['roll_number'].')':''?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Notification Type *</label>
                    <select name="notif_type" class="form-control" required>
                        <option value="info">ℹ️ Info</option>
                        <option value="success">✅ Success</option>
                        <option value="warning">⚠️ Warning</option>
                        <option value="danger">🚨 Danger/Alert</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-control" required
                           placeholder="e.g. Exam Schedule Announced">
                </div>
                <div class="form-group">
                    <label class="form-label">Message *</label>
                    <textarea name="message" class="form-control" rows="4" required
                              placeholder="Enter your notification message here..."></textarea>
                </div>

                <!-- QUICK TEMPLATES -->
                <div style="margin-top:10px;">
                    <p style="font-size:12px;color:var(--gray);margin-bottom:8px;font-weight:600;">Quick Templates:</p>
                    <div style="display:flex;flex-wrap:wrap;gap:8px;">
                        <?php
                        $templates = [
                            ['Fee Reminder','Your fee payment is due soon. Please pay to avoid late charges.'],
                            ['Exam Notice','Examination schedule has been updated. Please check the exam section.'],
                            ['Holiday Notice','College will remain closed. Classes will resume as scheduled.'],
                            ['Result Published','Your exam results have been published. Check the results section.'],
                            ['Document Pending','Please submit pending documents to the registrar office.'],
                        ];
                        foreach($templates as $t):
                        ?>
                        <button type="button" class="btn btn-outline btn-sm"
                                onclick="setTemplate('<?=addslashes($t[0])?>','<?=addslashes($t[1])?>')">
                            <?=htmlspecialchars($t[0])?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Send Notification</button>
                <button type="button" onclick="toggleModal('sendNotifModal')" class="btn btn-outline">Cancel</button>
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
function showTargetField(val) {
    document.getElementById('courseField').style.display  = val==='course'  ? 'block' : 'none';
    document.getElementById('studentField').style.display = val==='student' ? 'block' : 'none';
}
function setTemplate(title, message) {
    document.querySelector('input[name="title"]').value    = title;
    document.querySelector('textarea[name="message"]').value = message;
}
</script>
</body></html>
