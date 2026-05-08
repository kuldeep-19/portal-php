<?php
require_once '../includes/db.php';
requireLogin();

$student_id = $_SESSION['student_id'];
$enrollment = $conn->query("SELECT e.*, c.course_name, c.course_id FROM enrollments e JOIN courses c ON e.course_id=c.id WHERE e.student_id=$student_id AND e.status='active' LIMIT 1")->fetch_assoc();

$materials = [];
$filter_type = isset($_GET['type']) ? sanitize($conn, $_GET['type']) : '';
$search = isset($_GET['q']) ? sanitize($conn, $_GET['q']) : '';

if ($enrollment) {
    $course_id = $enrollment['course_id'];
    $where = "WHERE course_id=$course_id AND is_active=1";
    if ($filter_type) $where .= " AND material_type='$filter_type'";
    if ($search)      $where .= " AND (title LIKE '%$search%' OR subject LIKE '%$search%')";

    $res = $conn->query("SELECT * FROM study_materials $where ORDER BY created_at DESC");
    while ($row = $res->fetch_assoc()) $materials[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Study Materials - METI Portal</title>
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
            <div class="page-icon"><i class="fas fa-book-open"></i></div>
            Study Materials
        </div>
    </div>

    <?php if (!$enrollment): ?>
    <div class="alert alert-info"><i class="fas fa-info-circle"></i> Not enrolled in any course. <a href="../courses.php">Apply now</a>.</div>
    <?php else: ?>

    <div class="alert alert-info mb-3">
        <i class="fas fa-book"></i> Course: <strong><?= htmlspecialchars($enrollment['course_name']) ?></strong>
    </div>

    <!-- Search & Filter -->
    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" style="display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end;">
                <div class="form-group" style="flex:1; min-width:200px; margin-bottom:0;">
                    <label class="form-label">Search Materials</label>
                    <input type="text" name="q" class="form-control" placeholder="Search by title or subject..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="form-group" style="min-width:180px; margin-bottom:0;">
                    <label class="form-label">Filter by Type</label>
                    <select name="type" class="form-control">
                        <option value="">All Types</option>
                        <?php foreach(['Notes','Textbook','Assignment','Reference','Video','Other'] as $t): ?>
                        <option <?= $filter_type===$t?'selected':'' ?>><?= $t ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="margin-bottom:0;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
                    <a href="materials.php" class="btn btn-sm" style="background:#f0f0f0; color:var(--dark); margin-left:8px;"><i class="fas fa-times"></i> Clear</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Type Quick-filters -->
    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px;">
        <?php
        $type_info = [
            'Notes'      => ['fas fa-file-alt',    '#003087', 'Notes'],
            'Textbook'   => ['fas fa-book',        '#c8102e', 'Textbooks'],
            'Assignment' => ['fas fa-tasks',       '#f5a623', 'Assignments'],
            'Reference'  => ['fas fa-bookmark',    '#28a745', 'References'],
            'Video'      => ['fas fa-video',       '#17a2b8', 'Videos'],
            'Other'      => ['fas fa-paperclip',   '#6c757d', 'Others'],
        ];
        foreach($type_info as $type => $info):
        ?>
        <a href="?type=<?= $type ?>" class="btn btn-sm" style="background:<?= $filter_type===$type ? $info[1] : '#f0f4f8' ?>; color:<?= $filter_type===$type ? 'white' : $info[1] ?>; border:2px solid <?= $info[1] ?>22;">
            <i class="<?= $info[0] ?>"></i> <?= $info[2] ?>
        </a>
        <?php endforeach; ?>
    </div>

    <!-- Materials Grid -->
    <?php if (empty($materials)): ?>
    <div class="card">
        <div class="card-body" style="text-align:center; padding:60px 20px;">
            <i class="fas fa-folder-open" style="font-size:60px; opacity:0.2; display:block; margin-bottom:15px;"></i>
            <h3 style="color:var(--gray); margin-bottom:10px;">No Materials Found</h3>
            <p style="color:var(--gray);">No study materials have been uploaded for your course yet. Check back later.</p>
        </div>
    </div>
    <?php else: ?>
    <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(280px,1fr)); gap:20px;">
        <?php foreach($materials as $mat):
            $ti = $type_info[$mat['material_type']] ?? ['fas fa-file','#6c757d','File'];
            $ext = $mat['file_name'] ? strtoupper(pathinfo($mat['file_name'], PATHINFO_EXTENSION)) : 'FILE';
            $ext_colors = ['PDF'=>'#dc3545','DOC'=>'#003087','DOCX'=>'#003087','PPT'=>'#d24726','PPTX'=>'#d24726','XLS'=>'#1a7431','XLSX'=>'#1a7431','ZIP'=>'#6c757d','MP4'=>'#17a2b8','AVI'=>'#17a2b8'];
            $ext_color = $ext_colors[$ext] ?? '#6c757d';
        ?>
        <div class="card">
            <div style="background:<?= $ti[1] ?>18; padding:20px; display:flex; align-items:center; gap:15px; border-bottom:1px solid <?= $ti[1] ?>22;">
                <div style="width:50px; height:50px; border-radius:12px; background:<?= $ti[1] ?>; color:white; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0;">
                    <i class="<?= $ti[0] ?>"></i>
                </div>
                <div style="flex:1; min-width:0;">
                    <h4 style="font-size:14px; font-weight:700; color:var(--dark); margin-bottom:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        <?= htmlspecialchars($mat['title']) ?>
                    </h4>
                    <span style="font-size:11px; color:<?= $ti[1] ?>; font-weight:600; background:<?= $ti[1] ?>15; padding:2px 10px; border-radius:10px;">
                        <?= $mat['material_type'] ?>
                    </span>
                </div>
            </div>
            <div class="card-body" style="padding:15px;">
                <?php if ($mat['subject']): ?>
                <p style="font-size:12px; color:var(--gray); margin-bottom:8px;">
                    <i class="fas fa-tag" style="color:var(--primary);"></i> <?= htmlspecialchars($mat['subject']) ?>
                </p>
                <?php endif; ?>
                <?php if ($mat['description']): ?>
                <p style="font-size:12px; color:var(--gray); margin-bottom:12px; line-height:1.6;">
                    <?= htmlspecialchars(substr($mat['description'],0,100)) ?><?= strlen($mat['description'])>100?'...':'' ?>
                </p>
                <?php endif; ?>
                <div style="display:flex; align-items:center; justify-content:space-between; margin-top:10px;">
                    <span style="font-size:11px; color:var(--gray);">
                        <i class="fas fa-calendar"></i> <?= date('d M Y', strtotime($mat['created_at'])) ?>
                    </span>
                    <?php if ($mat['file_path']): ?>
                    <a href="../<?= htmlspecialchars($mat['file_path']) ?>" class="btn btn-primary btn-sm" download>
                        <i class="fas fa-download"></i> Download
                        <?php if($ext): ?><span style="background:<?= $ext_color ?>; color:white; font-size:9px; padding:1px 5px; border-radius:3px; margin-left:4px;"><?= $ext ?></span><?php endif; ?>
                    </a>
                    <?php else: ?>
                    <span style="font-size:12px; color:var(--gray);"><i class="fas fa-clock"></i> Coming soon</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <p class="text-muted mt-2" style="font-size:12px; text-align:right;"><?= count($materials) ?> material(s) found</p>
    <?php endif; ?>
    <?php endif; ?>

</main>
</div>
<?php include 'partials/footer.php'; ?>
</body>
</html>
