<?php
require_once '../includes/db.php';
requireLogin();

$student_id = $_SESSION['student_id'];
$success = $error = '';

// Mark all as read
if (isset($_GET['mark_read'])) {
    $conn->query("UPDATE notifications SET is_read=1 WHERE student_id=$student_id");
    header("Location: notifications.php");
    exit();
}

// Get notifications
$notifications = $conn->query("SELECT * FROM notifications WHERE student_id=$student_id ORDER BY created_at DESC");
$unread_count  = $conn->query("SELECT COUNT(*) as c FROM notifications WHERE student_id=$student_id AND is_read=0")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - METI Portal</title>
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
            <div class="page-icon"><i class="fas fa-bell"></i></div>
            Notifications
            <?php if($unread_count > 0): ?>
            <span class="badge badge-danger" style="font-size:12px;"><?= $unread_count ?> New</span>
            <?php endif; ?>
        </div>
        <?php if($unread_count > 0): ?>
        <a href="?mark_read=1" class="btn btn-sm btn-primary"><i class="fas fa-check-double"></i> Mark All Read</a>
        <?php endif; ?>
    </div>

    <?php if($notifications->num_rows === 0): ?>
    <div class="card">
        <div class="card-body" style="text-align:center; padding:60px;">
            <i class="fas fa-bell-slash" style="font-size:60px; opacity:0.2; display:block; margin-bottom:15px;"></i>
            <h3 style="color:var(--gray);">No Notifications</h3>
            <p style="color:var(--gray);">You're all caught up! Check back later for updates.</p>
        </div>
    </div>
    <?php else: ?>
    <div class="card">
        <div class="card-body" style="padding:0;">
            <?php
            $icons = [
                'info'    => ['fas fa-info-circle',         'var(--info)'],
                'success' => ['fas fa-check-circle',        'var(--success)'],
                'warning' => ['fas fa-exclamation-triangle','#856404'],
                'danger'  => ['fas fa-times-circle',        'var(--danger)'],
            ];
            while($n = $notifications->fetch_assoc()):
                $ic = $icons[$n['type']] ?? $icons['info'];
            ?>
            <div onclick="markRead(<?= $n['id'] ?>, this)" style="padding:18px 24px; border-bottom:1px solid #f0f0f0; display:flex; gap:18px; cursor:pointer; transition:background 0.2s; <?= !$n['is_read'] ? 'background:#f0f4ff;' : '' ?>"
                 onmouseover="this.style.background='#f8f9ff'" onmouseout="this.style.background='<?= !$n['is_read'] ? '#f0f4ff' : 'white' ?>'">
                <div style="width:44px; height:44px; border-radius:50%; background:<?= $ic[1] ?>18; color:<?= $ic[1] ?>; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; margin-top:2px;">
                    <i class="<?= $ic[0] ?>"></i>
                </div>
                <div style="flex:1;">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
                        <strong style="font-size:14px; color:var(--dark);"><?= htmlspecialchars($n['title']) ?></strong>
                        <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                            <?php if(!$n['is_read']): ?>
                            <span style="width:8px; height:8px; border-radius:50%; background:var(--primary); display:inline-block;"></span>
                            <?php endif; ?>
                            <small style="color:var(--gray); white-space:nowrap;">
                                <?= date('d M Y, h:i A', strtotime($n['created_at'])) ?>
                            </small>
                        </div>
                    </div>
                    <p style="font-size:13px; color:#555; margin-top:4px; line-height:1.6;"><?= htmlspecialchars($n['message']) ?></p>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
    <?php endif; ?>

</main>
</div>
<?php include 'partials/footer.php'; ?>
<script>
function markRead(id, el) {
    fetch('../php/mark_notification.php?id=' + id, {method:'GET'});
    el.style.background = 'white';
    const dot = el.querySelector('span[style*="border-radius:50%"]');
    if(dot) dot.remove();
}
</script>
</body>
</html>
