<?php
require_once '../includes/db.php';
requireLogin();

$student_id = $_SESSION['student_id'];

// Get all applications with course info
$applications = $conn->query("
    SELECT a.*, c.course_name, c.course_code, c.duration, c.fees
    FROM applications a 
    JOIN courses c ON a.course_id = c.id 
    WHERE a.student_id = $student_id 
    ORDER BY a.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Applications - METI Portal</title>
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
            <div class="page-icon"><i class="fas fa-file-alt"></i></div>
            My Applications
        </div>
        <a href="../courses.php" class="btn btn-accent btn-sm"><i class="fas fa-plus-circle"></i> Apply for New Course</a>
    </div>

    <?php if($applications->num_rows === 0): ?>
    <div class="card">
        <div class="card-body" style="text-align:center; padding:60px 20px;">
            <i class="fas fa-folder-open" style="font-size:64px; color:#ddd; margin-bottom:20px;"></i>
            <h3 style="color:var(--gray); margin-bottom:10px;">No Applications Yet</h3>
            <p style="color:var(--gray); margin-bottom:25px;">You haven't applied for any course yet. Browse available courses and apply now!</p>
            <a href="../courses.php" class="btn btn-primary btn-lg"><i class="fas fa-search"></i> Browse Courses</a>
        </div>
    </div>
    <?php else: 
        while($app = $applications->fetch_assoc()):
        $badge = [
            'Saved'          => ['secondary','fas fa-save',        'Saved as Draft'],
            'Payment_Pending'=> ['warning',  'fas fa-clock',       'Payment Pending'],
            'Submitted'      => ['info',     'fas fa-paper-plane', 'Submitted'],
            'Under_Review'   => ['primary',  'fas fa-eye',         'Under Review'],
            'Accepted'       => ['success',  'fas fa-check-circle','Accepted'],
            'Rejected'       => ['danger',   'fas fa-times-circle','Rejected'],
            'Withheld'       => ['warning',  'fas fa-pause-circle','Withheld'],
        ];
        $b = $badge[$app['status']] ?? ['secondary','fas fa-question','Unknown'];

        // Status steps for timeline
        $steps = ['Saved','Submitted','Under_Review','Accepted'];
        $currentIdx = array_search($app['status'], $steps);
    ?>
    <div class="card mb-3">
        <div class="card-header" style="justify-content:space-between;">
            <span><i class="fas fa-book"></i> <?= htmlspecialchars($app['course_name']) ?></span>
            <span class="badge badge-<?= $b[0] ?>"><i class="<?= $b[1] ?>"></i> <?= $b[2] ?></span>
        </div>
        <div class="card-body">
            <!-- Application Info Row -->
            <div style="display:flex; gap:20px; flex-wrap:wrap; margin-bottom:20px; background:#f8f9fa; border-radius:8px; padding:15px;">
                <div style="font-size:13px;">
                    <div style="color:var(--gray); font-size:11px; text-transform:uppercase; font-weight:600; margin-bottom:3px;">Application ID</div>
                    <strong style="color:var(--primary);"><?= htmlspecialchars($app['application_id']) ?></strong>
                </div>
                <div style="font-size:13px;">
                    <div style="color:var(--gray); font-size:11px; text-transform:uppercase; font-weight:600; margin-bottom:3px;">Course Code</div>
                    <strong><?= htmlspecialchars($app['course_code']) ?></strong>
                </div>
                <div style="font-size:13px;">
                    <div style="color:var(--gray); font-size:11px; text-transform:uppercase; font-weight:600; margin-bottom:3px;">Duration</div>
                    <strong><?= htmlspecialchars($app['duration']) ?></strong>
                </div>
                <div style="font-size:13px;">
                    <div style="color:var(--gray); font-size:11px; text-transform:uppercase; font-weight:600; margin-bottom:3px;">Course Fee</div>
                    <strong>₹<?= number_format($app['fees'], 2) ?></strong>
                </div>
                <div style="font-size:13px;">
                    <div style="color:var(--gray); font-size:11px; text-transform:uppercase; font-weight:600; margin-bottom:3px;">Applied On</div>
                    <strong><?= date('d M Y', strtotime($app['created_at'])) ?></strong>
                </div>
            </div>

            <!-- Status Timeline -->
            <?php if($app['status'] !== 'Rejected' && $app['status'] !== 'Withheld'): ?>
            <div class="status-timeline">
                <?php foreach($steps as $i => $step): 
                    $isDone   = $currentIdx !== false && $i < $currentIdx;
                    $isActive = $currentIdx !== false && $i === $currentIdx;
                    $stepClass = $isDone ? 'done' : ($isActive ? 'active' : '');
                    $labels = ['Saved','Submitted','Under Review','Accepted'];
                    $icons  = ['fas fa-save','fas fa-paper-plane','fas fa-eye','fas fa-check'];
                ?>
                <?php if($i > 0): ?>
                <div class="status-connector <?= $isDone ? 'done' : ($isActive ? 'active' : '') ?>"></div>
                <?php endif; ?>
                <div class="status-step <?= $stepClass ?>">
                    <div class="status-step-circle">
                        <?php if($isDone): ?><i class="fas fa-check"></i>
                        <?php else: ?><i class="<?= $icons[$i] ?>"></i>
                        <?php endif; ?>
                    </div>
                    <div class="status-step-label"><?= $labels[$i] ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php elseif($app['status'] === 'Rejected'): ?>
            <div class="alert alert-danger" style="margin:0;">
                <i class="fas fa-times-circle"></i>
                <div>
                    <strong>Application Rejected</strong><br>
                    <?= $app['rejection_reason'] ? htmlspecialchars($app['rejection_reason']) : 'Please contact the METI office for more information.' ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div style="display:flex; gap:10px; margin-top:20px; flex-wrap:wrap;">
                <a href="../apply.php?view=<?= $app['id'] ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-eye"></i> View Details
                </a>
                <?php if($app['status'] === 'Saved'): ?>
                <a href="../apply.php?edit=<?= $app['id'] ?>" class="btn btn-accent btn-sm">
                    <i class="fas fa-edit"></i> Continue Editing
                </a>
                <?php endif; ?>
                <?php if($app['status'] === 'Payment_Pending' || $app['status'] === 'Saved'): ?>
                <a href="fees.php?app=<?= $app['id'] ?>" class="btn btn-success btn-sm">
                    <i class="fas fa-rupee-sign"></i> Pay Fees
                </a>
                <?php endif; ?>
                <a href="javascript:void(0)" onclick="printApp(<?= $app['id'] ?>)" class="btn btn-sm" style="background:#f8f9fa; border:1px solid var(--border); color:var(--dark);">
                    <i class="fas fa-print"></i> Print
                </a>
            </div>
        </div>
    </div>
    <?php endwhile; endif; ?>

</main>
</div>
<?php include 'partials/footer.php'; ?>
<script>
function printApp(id) {
    window.open('../apply.php?print='+id, '_blank', 'width=900,height=700');
}
</script>
</body>
</html>
