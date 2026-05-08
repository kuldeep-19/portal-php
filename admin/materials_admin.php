<?php
require_once '../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$msg = ''; $msg_type = 'success';

// Handle POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_material') {
        $course_id   = (int)$_POST['course_id'];
        $title       = $conn->real_escape_string($_POST['title']);
        $description = $conn->real_escape_string($_POST['description'] ?? '');
        $subject     = $conn->real_escape_string($_POST['subject'] ?? '');
        $mat_type    = $conn->real_escape_string($_POST['material_type']);
        $uploaded_by = (int)$_SESSION['admin_id'];
        $file_path   = '';
        $file_name   = '';

        if (!empty($_FILES['material_file']['name'])) {
            $upload_dir = '../uploads/materials/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $orig_name  = basename($_FILES['material_file']['name']);
            $ext        = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
            $allowed    = ['pdf','doc','docx','ppt','pptx','xls','xlsx','jpg','png','mp4','zip'];
            if (in_array($ext, $allowed) && $_FILES['material_file']['size'] < 50*1024*1024) {
                $safe_name  = 'mat_' . time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $orig_name);
                move_uploaded_file($_FILES['material_file']['tmp_name'], $upload_dir . $safe_name);
                $file_path = 'uploads/materials/' . $safe_name;
                $file_name = $orig_name;
            } else {
                $msg = 'Invalid file type or file too large (max 50MB).'; $msg_type = 'danger';
            }
        }

        if ($msg_type !== 'danger') {
            $conn->query("INSERT INTO study_materials (course_id,title,description,subject,material_type,file_path,file_name,uploaded_by,is_active)
                          VALUES ($course_id,'$title','$description','$subject','$mat_type','$file_path','$file_name',$uploaded_by,1)");
            $msg = 'Study material added successfully!';
        }
    }

    if ($action === 'toggle_material') {
        $id = (int)$_POST['mat_id'];
        $conn->query("UPDATE study_materials SET is_active = NOT is_active WHERE id=$id");
        $msg = 'Material status updated.';
    }

    if ($action === 'delete_material') {
        $id = (int)$_POST['mat_id'];
        $mat = $conn->query("SELECT file_path FROM study_materials WHERE id=$id")->fetch_assoc();
        if ($mat && $mat['file_path'] && file_exists('../' . $mat['file_path'])) {
            unlink('../' . $mat['file_path']);
        }
        $conn->query("DELETE FROM study_materials WHERE id=$id");
        $msg = 'Material deleted.'; $msg_type = 'warning';
    }
}

// Filters
$sel_course = isset($_GET['course']) ? (int)$_GET['course'] : 0;
$sel_type   = $conn->real_escape_string($_GET['mat_type'] ?? '');

$courses_list = $conn->query("SELECT id, course_name, course_code FROM courses ORDER BY course_name");

$where = 'WHERE 1=1';
if ($sel_course) $where .= " AND sm.course_id=$sel_course";
if ($sel_type)   $where .= " AND sm.material_type='$sel_type'";

$materials = $conn->query("SELECT sm.*, c.course_name, a.name as uploader_name
    FROM study_materials sm
    JOIN courses c ON sm.course_id=c.id
    LEFT JOIN admin_users a ON sm.uploaded_by=a.id
    $where ORDER BY sm.created_at DESC");

// Stats
$stats = $conn->query("SELECT material_type, COUNT(*) as cnt FROM study_materials WHERE is_active=1 GROUP BY material_type");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Study Materials - METI Admin</title>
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
    <div class="page-title"><div class="page-icon"><i class="fas fa-book-open"></i></div> Study Materials</div>
    <button class="btn btn-primary btn-sm" onclick="toggleModal('addMatModal')">
        <i class="fas fa-plus"></i> Upload Material
    </button>
</div>

<!-- TYPE STATS -->
<?php if($stats && $stats->num_rows > 0): ?>
<div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:20px;">
    <?php
    $type_icons = ['Notes'=>'fas fa-file-alt','Textbook'=>'fas fa-book','Assignment'=>'fas fa-tasks',
                   'Reference'=>'fas fa-bookmark','Video'=>'fas fa-video','Other'=>'fas fa-file'];
    $type_colors = ['Notes'=>'#2196F3','Textbook'=>'#4CAF50','Assignment'=>'#FF9800',
                    'Reference'=>'#9C27B0','Video'=>'#E91E63','Other'=>'#607D8B'];
    while($s=$stats->fetch_assoc()):
        $clr = $type_colors[$s['material_type']] ?? '#999';
        $ico = $type_icons[$s['material_type']] ?? 'fas fa-file';
    ?>
    <div style="background:#f8f9fa;border-radius:10px;padding:12px 20px;display:flex;align-items:center;gap:12px;border-left:4px solid <?=$clr?>;">
        <i class="<?=$ico?>" style="color:<?=$clr?>;font-size:20px;"></i>
        <div><div style="font-weight:700;font-size:16px;"><?=$s['cnt']?></div>
        <div style="font-size:12px;color:var(--gray);"><?=$s['material_type']?></div></div>
    </div>
    <?php endwhile; ?>
</div>
<?php endif; ?>

<!-- FILTERS -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" style="display:flex;gap:15px;flex-wrap:wrap;align-items:flex-end;">
            <div class="form-group" style="margin:0;flex:2;min-width:200px;">
                <label class="form-label">Filter by Course</label>
                <select name="course" class="form-control" onchange="this.form.submit()">
                    <option value="">-- All Courses --</option>
                    <?php $courses_list->data_seek(0); while($c=$courses_list->fetch_assoc()): ?>
                    <option value="<?=$c['id']?>" <?=$sel_course==$c['id']?'selected':''?>><?=htmlspecialchars($c['course_name'])?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:150px;">
                <label class="form-label">Material Type</label>
                <select name="mat_type" class="form-control" onchange="this.form.submit()">
                    <option value="">All Types</option>
                    <?php foreach(['Notes','Textbook','Assignment','Reference','Video','Other'] as $t): ?>
                    <option value="<?=$t?>" <?=$sel_type===$t?'selected':''?>><?=$t?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <a href="materials_admin.php" class="btn btn-outline">Reset</a>
        </form>
    </div>
</div>

<!-- MATERIALS TABLE -->
<div class="card">
    <div class="card-header"><i class="fas fa-list"></i> Materials
        (<?=$materials?$materials->num_rows:0?> found)
    </div>
    <div class="table-responsive">
    <table class="table table-hover">
        <thead><tr><th>#</th><th>Title</th><th>Course</th><th>Subject</th><th>Type</th><th>File</th><th>Uploaded By</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if($materials && $materials->num_rows > 0):
            $i = 1;
            while($m=$materials->fetch_assoc()):
                $ext_icon = ['pdf'=>'fas fa-file-pdf','doc'=>'fas fa-file-word','docx'=>'fas fa-file-word',
                             'ppt'=>'fas fa-file-powerpoint','pptx'=>'fas fa-file-powerpoint',
                             'mp4'=>'fas fa-video','jpg'=>'fas fa-image','png'=>'fas fa-image','zip'=>'fas fa-file-archive'];
                $ext = strtolower(pathinfo($m['file_name']??'', PATHINFO_EXTENSION));
                $icon = $ext_icon[$ext] ?? 'fas fa-file';
        ?>
        <tr>
            <td><?=$i++?></td>
            <td>
                <strong><?=htmlspecialchars($m['title'])?></strong>
                <?php if($m['description']): ?>
                <br><small class="text-muted"><?=htmlspecialchars(substr($m['description'],0,60))?></small>
                <?php endif; ?>
            </td>
            <td><?=htmlspecialchars($m['course_name'])?></td>
            <td><?=htmlspecialchars($m['subject']??'—')?></td>
            <td><span class="badge badge-secondary"><?=$m['material_type']?></span></td>
            <td>
                <?php if($m['file_path']): ?>
                <a href="../<?=htmlspecialchars($m['file_path'])?>" target="_blank" style="color:var(--primary);">
                    <i class="<?=$icon?>"></i> <?=htmlspecialchars(substr($m['file_name']??'file',0,25))?>
                </a>
                <?php else: ?>
                <span class="text-muted">No file</span>
                <?php endif; ?>
            </td>
            <td><?=htmlspecialchars($m['uploader_name']??'Admin')?></td>
            <td style="font-size:12px;"><?=date('d M Y',strtotime($m['created_at']))?></td>
            <td>
                <span class="badge badge-<?=$m['is_active']?'success':'secondary'?>">
                    <?=$m['is_active']?'Active':'Hidden'?>
                </span>
            </td>
            <td style="white-space:nowrap;">
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle_material">
                    <input type="hidden" name="mat_id" value="<?=$m['id']?>">
                    <button class="btn btn-<?=$m['is_active']?'warning':'success'?> btn-sm">
                        <i class="fas fa-<?=$m['is_active']?'eye-slash':'eye'?>"></i>
                    </button>
                </form>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this material?')">
                    <input type="hidden" name="action" value="delete_material">
                    <input type="hidden" name="mat_id" value="<?=$m['id']?>">
                    <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                </form>
            </td>
        </tr>
        <?php endwhile; else: ?>
        <tr><td colspan="10" class="text-center" style="padding:30px;color:var(--gray);">No study materials found.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- ADD MATERIAL MODAL -->
<div id="addMatModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:1000;align-items:center;justify-content:center;">
    <div class="card" style="width:90%;max-width:560px;max-height:90vh;overflow-y:auto;">
        <div class="card-header" style="display:flex;justify-content:space-between;">
            <span><i class="fas fa-upload"></i> Upload Study Material</span>
            <button onclick="toggleModal('addMatModal')" style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add_material">
            <div class="card-body">
                <div class="form-group">
                    <label class="form-label">Course *</label>
                    <select name="course_id" class="form-control" required>
                        <option value="">-- Select Course --</option>
                        <?php $courses_list->data_seek(0); while($c=$courses_list->fetch_assoc()): ?>
                        <option value="<?=$c['id']?>"><?=htmlspecialchars($c['course_name'])?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Title *</label>
                    <input type="text" name="title" class="form-control" required placeholder="e.g. Navigation Module 1 Notes">
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                    <div class="form-group">
                        <label class="form-label">Subject</label>
                        <input type="text" name="subject" class="form-control" placeholder="e.g. Navigation">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Material Type *</label>
                        <select name="material_type" class="form-control" required>
                            <?php foreach(['Notes','Textbook','Assignment','Reference','Video','Other'] as $t): ?>
                            <option value="<?=$t?>"><?=$t?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Brief description..."></textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Upload File (PDF, DOC, PPT, Video, ZIP — max 50MB)</label>
                    <input type="file" name="material_file" class="form-control"
                           accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.png,.mp4,.zip">
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-upload"></i> Upload Material</button>
                <button type="button" onclick="toggleModal('addMatModal')" class="btn btn-outline">Cancel</button>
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
</script>
</body></html>
