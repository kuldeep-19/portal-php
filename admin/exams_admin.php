<?php
require_once '../includes/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

$msg = ''; $msg_type = 'success';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_exam') {
        $course_id   = (int)$_POST['course_id'];
        $exam_name   = $conn->real_escape_string($_POST['exam_name']);
        $exam_type   = $conn->real_escape_string($_POST['exam_type']);
        $exam_date   = $conn->real_escape_string($_POST['exam_date']);
        $exam_time   = $conn->real_escape_string($_POST['exam_time'] ?? '');
        $total_marks = (int)$_POST['total_marks'];
        $pass_marks  = (int)$_POST['pass_marks'];
        $venue       = $conn->real_escape_string($_POST['venue'] ?? '');
        $status      = $conn->real_escape_string($_POST['status']);
        $conn->query("INSERT INTO exams (course_id,exam_name,exam_type,exam_date,exam_time,total_marks,pass_marks,venue,status)
                      VALUES ($course_id,'$exam_name','$exam_type','$exam_date','$exam_time',$total_marks,$pass_marks,'$venue','$status')");
        $msg = 'Exam added successfully!';
    }

    if ($action === 'delete_exam') {
        $id = (int)$_POST['exam_id'];
        $conn->query("DELETE FROM exam_results WHERE exam_id=$id");
        $conn->query("DELETE FROM exams WHERE id=$id");
        $msg = 'Exam deleted.'; $msg_type = 'warning';
    }

    if ($action === 'save_results') {
        $exam_id = (int)$_POST['exam_id'];
        $exam    = $conn->query("SELECT * FROM exams WHERE id=$exam_id")->fetch_assoc();
        $results = $_POST['results'] ?? [];
        foreach ($results as $sid => $data) {
            $sid     = (int)$sid;
            $eid     = (int)($data['enrollment_id'] ?? 0);
            $marks   = $data['marks'] === '' ? 'NULL' : (float)$data['marks'];
            $st      = $conn->real_escape_string($data['status'] ?? 'Absent');
            $remarks = $conn->real_escape_string($data['remarks'] ?? '');
            // Grade calculation
            $grade = 'F';
            if ($st === 'Absent') { $grade = 'AB'; }
            elseif (is_numeric($marks) && $exam) {
                $pct = ($marks / $exam['total_marks']) * 100;
                if ($pct >= 90) $grade = 'O';
                elseif ($pct >= 75) $grade = 'A+';
                elseif ($pct >= 60) $grade = 'A';
                elseif ($pct >= 50) $grade = 'B';
                elseif ($pct >= 40) $grade = 'C';
                else $grade = 'F';
            }
            $pass_fail = ($st === 'Absent') ? 'Absent' : (($marks !== 'NULL' && $marks >= $exam['pass_marks']) ? 'Pass' : 'Fail');
            $chk = $conn->query("SELECT id FROM exam_results WHERE exam_id=$exam_id AND student_id=$sid");
            if ($chk->num_rows > 0) {
                $r = $chk->fetch_assoc();
                $conn->query("UPDATE exam_results SET marks_obtained=$marks,grade='$grade',status='$pass_fail',remarks='$remarks' WHERE id={$r['id']}");
            } else {
                $conn->query("INSERT INTO exam_results (exam_id,student_id,enrollment_id,marks_obtained,grade,status,remarks,published_at)
                              VALUES ($exam_id,$sid,$eid,$marks,'$grade','$pass_fail','$remarks',NOW())");
            }
        }
        // Mark exam completed
        $conn->query("UPDATE exams SET status='completed' WHERE id=$exam_id");
        $msg = 'Results saved and published!';
    }
}

// Filters
$sel_course = isset($_GET['course']) ? (int)$_GET['course'] : 0;
$sel_exam   = isset($_GET['exam'])   ? (int)$_GET['exam']   : 0;
$tab        = $_GET['tab'] ?? 'exams';

$courses_list = $conn->query("SELECT id,course_name,course_code FROM courses ORDER BY course_name");

// Exams list
$exams_list = [];
$query = $sel_course ? "SELECT e.*,c.course_name FROM exams e JOIN courses c ON e.course_id=c.id WHERE e.course_id=$sel_course ORDER BY e.exam_date DESC"
                     : "SELECT e.*,c.course_name FROM exams e JOIN courses c ON e.course_id=c.id ORDER BY e.exam_date DESC LIMIT 50";
$er = $conn->query($query);
while ($row = $er->fetch_assoc()) $exams_list[] = $row;

// Students for result entry
$result_students = [];
if ($sel_exam) {
    $exam_info = $conn->query("SELECT ex.*,c.course_name FROM exams ex JOIN courses c ON ex.course_id=c.id WHERE ex.id=$sel_exam")->fetch_assoc();
    $rs = $conn->query("SELECT e.id as enrollment_id,e.roll_number,s.id as student_id,s.full_name,
                         r.marks_obtained,r.grade,r.status as result_status,r.remarks
                         FROM enrollments e JOIN students s ON e.student_id=s.id
                         LEFT JOIN exam_results r ON r.exam_id=$sel_exam AND r.student_id=s.id
                         WHERE e.course_id={$exam_info['course_id']} AND e.status='active'
                         ORDER BY s.full_name");
    while ($row = $rs->fetch_assoc()) $result_students[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Exams & Results - METI Admin</title>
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
    <div class="page-title"><div class="page-icon"><i class="fas fa-clipboard-list"></i></div> Exams & Results</div>
    <button class="btn btn-primary btn-sm" onclick="toggleModal('addExamModal')"><i class="fas fa-plus"></i> Add Exam</button>
</div>

<!-- TABS -->
<div class="card mb-3">
    <div class="card-body" style="padding:10px 20px;">
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="?tab=exams<?=$sel_course?'&course='.$sel_course:''?>" class="btn btn-sm <?=$tab==='exams'?'btn-primary':'btn-outline'?>"><i class="fas fa-list"></i> Exam Schedule</a>
            <a href="?tab=results<?=$sel_course?'&course='.$sel_course:''?>" class="btn btn-sm <?=$tab==='results'?'btn-primary':'btn-outline'?>"><i class="fas fa-chart-bar"></i> Enter Results</a>
            <a href="?tab=report<?=$sel_course?'&course='.$sel_course:''?>" class="btn btn-sm <?=$tab==='report'?'btn-primary':'btn-outline'?>"><i class="fas fa-file-alt"></i> Results Report</a>
        </div>
    </div>
</div>

<!-- COURSE FILTER -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" style="display:flex; gap:15px; align-items:flex-end; flex-wrap:wrap;">
            <input type="hidden" name="tab" value="<?=$tab?>">
            <div class="form-group" style="margin:0; flex:2; min-width:200px;">
                <label class="form-label">Filter by Course</label>
                <select name="course" class="form-control" onchange="this.form.submit()">
                    <option value="">-- All Courses --</option>
                    <?php $courses_list->data_seek(0); while($c=$courses_list->fetch_assoc()): ?>
                    <option value="<?=$c['id']?>" <?=$sel_course==$c['id']?'selected':''?>><?=htmlspecialchars($c['course_name'])?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <?php if($tab==='results'): ?>
            <div class="form-group" style="margin:0; flex:2; min-width:200px;">
                <label class="form-label">Select Exam to Enter Results</label>
                <select name="exam" class="form-control" onchange="this.form.submit()">
                    <option value="">-- Select Exam --</option>
                    <?php foreach($exams_list as $ex): ?>
                    <option value="<?=$ex['id']?>" <?=$sel_exam==$ex['id']?'selected':''?>><?=htmlspecialchars($ex['exam_name'])?> — <?=htmlspecialchars($ex['course_name'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<?php if ($tab === 'exams'): ?>
<!-- EXAM SCHEDULE -->
<div class="card">
    <div class="card-header"><i class="fas fa-calendar-alt"></i> Exam Schedule (<?=count($exams_list)?> exams)</div>
    <div class="table-responsive">
    <table class="table table-hover">
        <thead><tr><th>#</th><th>Exam Name</th><th>Course</th><th>Type</th><th>Date</th><th>Total</th><th>Pass</th><th>Venue</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if(empty($exams_list)): ?>
        <tr><td colspan="10" class="text-center" style="padding:30px;color:var(--gray);">No exams scheduled.</td></tr>
        <?php else: foreach($exams_list as $i=>$ex):
            $badge = ['upcoming'=>'info','completed'=>'success','cancelled'=>'danger'];
        ?>
        <tr>
            <td><?=$i+1?></td>
            <td><strong><?=htmlspecialchars($ex['exam_name'])?></strong></td>
            <td><?=htmlspecialchars($ex['course_name'])?></td>
            <td><span class="badge badge-secondary"><?=$ex['exam_type']?></span></td>
            <td><?=$ex['exam_date']?date('d M Y',strtotime($ex['exam_date'])):'-'?>
                <?=$ex['exam_time']?' '.date('h:i A',strtotime($ex['exam_time'])):''?></td>
            <td><?=$ex['total_marks']?></td>
            <td><?=$ex['pass_marks']?></td>
            <td><?=htmlspecialchars($ex['venue']??'-')?></td>
            <td><span class="badge badge-<?=$badge[$ex['status']]??'secondary'?>"><?=ucfirst($ex['status'])?></span></td>
            <td>
                <a href="?tab=results&exam=<?=$ex['id']?>&course=<?=$ex['course_id']?>" class="btn btn-primary btn-sm"><i class="fas fa-edit"></i> Results</a>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this exam?')">
                    <input type="hidden" name="action" value="delete_exam">
                    <input type="hidden" name="exam_id" value="<?=$ex['id']?>">
                    <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i></button>
                </form>
            </td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php elseif($tab === 'results'): ?>
<!-- ENTER RESULTS -->
<?php if($sel_exam && $exam_info): ?>
<div class="card mb-3" style="background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:white;border:none;">
    <div class="card-body" style="display:flex;gap:20px;flex-wrap:wrap;">
        <div><strong style="font-size:16px;"><?=htmlspecialchars($exam_info['exam_name'])?></strong><br>
            <small><?=htmlspecialchars($exam_info['course_name'])?> | <?=$exam_info['exam_type']?></small></div>
        <div style="margin-left:auto;text-align:right;">
            <small>Total Marks: <strong><?=$exam_info['total_marks']?></strong></small><br>
            <small>Pass Marks: <strong><?=$exam_info['pass_marks']?></strong></small>
        </div>
    </div>
</div>
<div class="card">
    <div class="card-header"><i class="fas fa-edit"></i> Enter Marks — <?=count($result_students)?> Students</div>
    <form method="POST">
        <input type="hidden" name="action" value="save_results">
        <input type="hidden" name="exam_id" value="<?=$sel_exam?>">
        <div class="table-responsive">
        <table class="table">
            <thead><tr><th>#</th><th>Roll No</th><th>Student</th><th>Marks Obtained</th><th>Status</th><th>Grade</th><th>Remarks</th></tr></thead>
            <tbody>
            <?php foreach($result_students as $i=>$s): ?>
            <tr>
                <input type="hidden" name="results[<?=$s['student_id']?>][enrollment_id]" value="<?=$s['enrollment_id']?>">
                <td><?=$i+1?></td>
                <td><strong><?=htmlspecialchars($s['roll_number']??'N/A')?></strong></td>
                <td><?=htmlspecialchars($s['full_name'])?></td>
                <td style="width:130px;">
                    <input type="number" name="results[<?=$s['student_id']?>][marks]" class="form-control form-control-sm marks-input"
                           data-max="<?=$exam_info['total_marks']?>" data-pass="<?=$exam_info['pass_marks']?>"
                           value="<?=htmlspecialchars($s['marks_obtained']??'')?>"
                           min="0" max="<?=$exam_info['total_marks']?>" step="0.5" placeholder="Marks">
                </td>
                <td style="width:130px;">
                    <select name="results[<?=$s['student_id']?>][status]" class="form-control form-control-sm">
                        <?php foreach(['Pass','Fail','Absent','Withheld'] as $st): ?>
                        <option value="<?=$st?>" <?=($s['result_status']??'')===$st?'selected':''?>><?=$st?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td><span class="badge badge-<?=$s['grade']==='F'||$s['grade']==='AB'?'danger':'success'?>"><?=$s['grade']??'--'?></span></td>
                <td><input type="text" name="results[<?=$s['student_id']?>][remarks]" class="form-control form-control-sm" value="<?=htmlspecialchars($s['remarks']??'')?>" placeholder="Optional"></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save & Publish Results</button>
        </div>
    </form>
</div>
<?php else: ?>
<div class="alert alert-info"><i class="fas fa-info-circle"></i> Select a course and exam to enter results.</div>
<?php endif; ?>

<?php elseif($tab === 'report'): ?>
<!-- RESULTS REPORT -->
<div class="card">
    <div class="card-header"><i class="fas fa-chart-bar"></i> Results Summary Report</div>
    <div class="table-responsive">
    <table class="table table-hover">
        <thead><tr><th>Exam</th><th>Course</th><th>Type</th><th>Date</th><th>Total</th><th>Pass</th><th>Fail</th><th>Absent</th><th>Pass%</th></tr></thead>
        <tbody>
        <?php foreach($exams_list as $ex):
            $stats = $conn->query("SELECT COUNT(*) as total,SUM(status='Pass') as pass,SUM(status='Fail') as fail,SUM(status='Absent') as absent FROM exam_results WHERE exam_id={$ex['id']}")->fetch_assoc();
            $pct = $stats['total']>0 ? round($stats['pass']/$stats['total']*100) : 0;
        ?>
        <tr>
            <td><strong><?=htmlspecialchars($ex['exam_name'])?></strong></td>
            <td><?=htmlspecialchars($ex['course_name'])?></td>
            <td><?=$ex['exam_type']?></td>
            <td><?=$ex['exam_date']?date('d M Y',strtotime($ex['exam_date'])):'-'?></td>
            <td><?=$stats['total']?></td>
            <td style="color:var(--success);font-weight:600;"><?=$stats['pass']?></td>
            <td style="color:var(--danger);font-weight:600;"><?=$stats['fail']?></td>
            <td style="color:var(--warning-dark);font-weight:600;"><?=$stats['absent']?></td>
            <td><span style="font-weight:700;color:<?=$pct>=60?'var(--success)':'var(--danger)'?>"><?=$pct?>%</span></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

<!-- ADD EXAM MODAL -->
<div id="addExamModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000; display:none; align-items:center; justify-content:center;">
    <div class="card" style="width:90%; max-width:550px; max-height:90vh; overflow-y:auto;">
        <div class="card-header" style="display:flex; justify-content:space-between;">
            <span><i class="fas fa-plus"></i> Schedule New Exam</span>
            <button onclick="toggleModal('addExamModal')" style="background:none;border:none;font-size:20px;cursor:pointer;">×</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add_exam">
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
                    <label class="form-label">Exam Name *</label>
                    <input type="text" name="exam_name" class="form-control" required placeholder="e.g. Mid Semester Exam - Navigation">
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                    <div class="form-group">
                        <label class="form-label">Exam Type *</label>
                        <select name="exam_type" class="form-control">
                            <?php foreach(['Internal','External','Practical','Oral','Final'] as $t): ?>
                            <option><?=$t?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-control">
                            <option value="upcoming">Upcoming</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Exam Date *</label>
                        <input type="date" name="exam_date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Exam Time</label>
                        <input type="time" name="exam_time" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Total Marks *</label>
                        <input type="number" name="total_marks" class="form-control" value="100" required min="1">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pass Marks *</label>
                        <input type="number" name="pass_marks" class="form-control" value="40" required min="1">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Venue</label>
                    <input type="text" name="venue" class="form-control" placeholder="e.g. Exam Hall A, METI Campus">
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Schedule Exam</button>
                <button type="button" onclick="toggleModal('addExamModal')" class="btn btn-outline">Cancel</button>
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
    m.style.display = m.style.display === 'none' || !m.style.display ? 'flex' : 'none';
}
// Auto-set pass/fail based on marks input
document.querySelectorAll('.marks-input').forEach(function(input) {
    input.addEventListener('input', function() {
        var row = this.closest('tr');
        var pass = parseFloat(this.dataset.pass);
        var val  = parseFloat(this.value);
        var sel  = row.querySelector('select[name*="[status]"]');
        if (!isNaN(val) && sel) {
            sel.value = val >= pass ? 'Pass' : 'Fail';
        }
    });
});
</script>
</body></html>
