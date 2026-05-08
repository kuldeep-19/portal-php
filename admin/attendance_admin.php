<?php
require_once '../includes/db.php';
// Admin auth check
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login.php'); exit; }

// Handle mark attendance POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'mark') {
        $enrollment_id = (int)$_POST['enrollment_id'];
        $student_id    = (int)$_POST['student_id'];
        $course_id     = (int)$_POST['course_id'];
        $date          = $conn->real_escape_string($_POST['date']);
        $subject       = $conn->real_escape_string($_POST['subject'] ?? '');
        $status        = $conn->real_escape_string($_POST['status']);
        $remarks       = $conn->real_escape_string($_POST['remarks'] ?? '');
        // Upsert
        $check = $conn->query("SELECT id FROM attendance WHERE student_id=$student_id AND date='$date' AND subject='$subject'");
        if ($check->num_rows > 0) {
            $row = $check->fetch_assoc();
            $conn->query("UPDATE attendance SET status='$status', remarks='$remarks' WHERE id={$row['id']}");
        } else {
            $conn->query("INSERT INTO attendance (enrollment_id,student_id,course_id,date,subject,status,marked_by,remarks)
                          VALUES ($enrollment_id,$student_id,$course_id,'$date','$subject','$status',{$_SESSION['admin_id']},'$remarks')");
        }
        header('Location: attendance_admin.php?saved=1&course='.$_POST['course_id'].'&date='.$date);
        exit;
    }
    if ($_POST['action'] === 'bulk_mark') {
        $date     = $conn->real_escape_string($_POST['date']);
        $course_id= (int)$_POST['course_id'];
        $subject  = $conn->real_escape_string($_POST['subject'] ?? '');
        $records  = $_POST['records'] ?? [];
        foreach ($records as $sid => $rec) {
            $sid  = (int)$sid;
            $eid  = (int)($rec['enrollment_id'] ?? 0);
            $st   = $conn->real_escape_string($rec['status'] ?? 'Absent');
            $rem  = $conn->real_escape_string($rec['remarks'] ?? '');
            $chk  = $conn->query("SELECT id FROM attendance WHERE student_id=$sid AND date='$date' AND subject='$subject'");
            if ($chk->num_rows > 0) {
                $r = $chk->fetch_assoc();
                $conn->query("UPDATE attendance SET status='$st', remarks='$rem' WHERE id={$r['id']}");
            } else {
                $conn->query("INSERT INTO attendance (enrollment_id,student_id,course_id,date,subject,status,marked_by,remarks)
                              VALUES ($eid,$sid,$course_id,'$date','$subject','$st',{$_SESSION['admin_id']},'$rem')");
            }
        }
        header('Location: attendance_admin.php?saved=1&course='.$course_id.'&date='.$date);
        exit;
    }
}

// Filters
$sel_course = isset($_GET['course']) ? (int)$_GET['course'] : 0;
$sel_date   = isset($_GET['date'])   ? $_GET['date']        : date('Y-m-d');
$sel_subject= isset($_GET['subject'])? $conn->real_escape_string($_GET['subject']) : '';

// All courses
$courses_list = $conn->query("SELECT id, course_name, course_code FROM courses WHERE status='active' ORDER BY course_name");

// Students in selected course
$students_att = [];
if ($sel_course) {
    $res = $conn->query("SELECT e.id as enrollment_id, e.roll_number, s.id as student_id, s.full_name,
                          a.status as att_status, a.remarks as att_remarks
                          FROM enrollments e
                          JOIN students s ON e.student_id=s.id
                          LEFT JOIN attendance a ON a.student_id=s.id AND a.course_id=$sel_course AND a.date='$sel_date' AND a.subject='$sel_subject'
                          WHERE e.course_id=$sel_course AND e.status='active'
                          ORDER BY s.full_name");
    while ($row = $res->fetch_assoc()) $students_att[] = $row;
}

// Stats for selected course
$att_stats = [];
if ($sel_course) {
    $s = $conn->query("SELECT status, COUNT(*) as cnt FROM attendance WHERE course_id=$sel_course GROUP BY status");
    while ($r = $s->fetch_assoc()) $att_stats[$r['status']] = $r['cnt'];
}

// Monthly summary
$monthly = [];
if ($sel_course) {
    $m = $conn->query("SELECT date, COUNT(*) as total, SUM(status='Present') as present FROM attendance WHERE course_id=$sel_course GROUP BY date ORDER BY date DESC LIMIT 30");
    while ($r = $m->fetch_assoc()) $monthly[] = $r;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Attendance Management - METI Admin</title>
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<?php include 'partials/admin_layout_start.php'; ?>
<main class="portal-content">

<?php if(isset($_GET['saved'])): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> Attendance saved successfully!</div>
<?php endif; ?>

<div class="page-header">
    <div class="page-title"><div class="page-icon"><i class="fas fa-user-check"></i></div> Attendance Management</div>
</div>

<!-- FILTERS -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" style="display:flex; gap:15px; flex-wrap:wrap; align-items:flex-end;">
            <div class="form-group" style="margin:0; flex:1; min-width:200px;">
                <label class="form-label">Course</label>
                <select name="course" class="form-control" required onchange="this.form.submit()">
                    <option value="">-- Select Course --</option>
                    <?php $courses_list->data_seek(0); while($c=$courses_list->fetch_assoc()): ?>
                    <option value="<?=$c['id']?>" <?=$sel_course==$c['id']?'selected':''?>><?=htmlspecialchars($c['course_name'])?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0; flex:1; min-width:160px;">
                <label class="form-label">Date</label>
                <input type="date" name="date" class="form-control" value="<?=htmlspecialchars($sel_date)?>" max="<?=date('Y-m-d')?>">
            </div>
            <div class="form-group" style="margin:0; flex:1; min-width:160px;">
                <label class="form-label">Subject (Optional)</label>
                <input type="text" name="subject" class="form-control" value="<?=htmlspecialchars($sel_subject)?>" placeholder="e.g. Navigation">
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
        </form>
    </div>
</div>

<?php if ($sel_course && count($students_att) > 0): ?>
<!-- STATS -->
<div class="stats-grid mb-3" style="grid-template-columns:repeat(4,1fr);">
    <div class="stat-card success"><div class="stat-icon"><i class="fas fa-check"></i></div><div class="stat-info"><h3><?=$att_stats['Present']??0?></h3><p>Present Today</p></div></div>
    <div class="stat-card danger"><div class="stat-icon"><i class="fas fa-times"></i></div><div class="stat-info"><h3><?=$att_stats['Absent']??0?></h3><p>Absent Today</p></div></div>
    <div class="stat-card warning"><div class="stat-icon"><i class="fas fa-clock"></i></div><div class="stat-info"><h3><?=$att_stats['Late']??0?></h3><p>Late</p></div></div>
    <div class="stat-card info"><div class="stat-icon"><i class="fas fa-users"></i></div><div class="stat-info"><h3><?=count($students_att)?></h3><p>Total Students</p></div></div>
</div>

<!-- BULK MARK FORM -->
<div class="card">
    <div class="card-header" style="display:flex; justify-content:space-between; align-items:center;">
        <span><i class="fas fa-clipboard-list"></i> Mark Attendance — <?=date('d M Y', strtotime($sel_date))?></span>
        <div style="display:flex; gap:10px;">
            <button type="button" onclick="markAll('Present')" class="btn btn-success btn-sm"><i class="fas fa-check"></i> All Present</button>
            <button type="button" onclick="markAll('Absent')" class="btn btn-danger btn-sm"><i class="fas fa-times"></i> All Absent</button>
        </div>
    </div>
    <form method="POST">
        <input type="hidden" name="action" value="bulk_mark">
        <input type="hidden" name="course_id" value="<?=$sel_course?>">
        <input type="hidden" name="date" value="<?=htmlspecialchars($sel_date)?>">
        <input type="hidden" name="subject" value="<?=htmlspecialchars($sel_subject)?>">
        <div class="table-responsive">
        <table class="table">
            <thead><tr>
                <th>#</th><th>Roll No</th><th>Student Name</th>
                <th>Present</th><th>Absent</th><th>Late</th><th>Excused</th>
                <th>Remarks</th>
            </tr></thead>
            <tbody>
            <?php foreach($students_att as $i => $s):
                $cur = $s['att_status'] ?? 'Absent';
            ?>
            <tr>
                <input type="hidden" name="records[<?=$s['student_id']?>][enrollment_id]" value="<?=$s['enrollment_id']?>">
                <td><?=$i+1?></td>
                <td><strong><?=htmlspecialchars($s['roll_number'] ?? 'N/A')?></strong></td>
                <td><?=htmlspecialchars($s['full_name'])?></td>
                <?php foreach(['Present','Absent','Late','Excused'] as $st): ?>
                <td style="text-align:center;">
                    <input type="radio" name="records[<?=$s['student_id']?>][status]" value="<?=$st?>"
                           class="att-radio" data-sid="<?=$s['student_id']?>"
                           <?=$cur===$st?'checked':''?>>
                </td>
                <?php endforeach; ?>
                <td><input type="text" name="records[<?=$s['student_id']?>][remarks]" class="form-control form-control-sm" value="<?=htmlspecialchars($s['att_remarks']??'')?>" placeholder="Optional"></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save Attendance</button>
        </div>
    </form>
</div>

<?php elseif($sel_course): ?>
<div class="alert alert-info"><i class="fas fa-info-circle"></i> No enrolled students found for this course.</div>
<?php else: ?>
<div class="alert alert-info"><i class="fas fa-info-circle"></i> Please select a course to manage attendance.</div>
<?php endif; ?>

<!-- MONTHLY LOG -->
<?php if($sel_course && count($monthly)): ?>
<div class="card mt-3">
    <div class="card-header"><i class="fas fa-calendar-alt"></i> Recent Attendance Log (Last 30 Days)</div>
    <div class="table-responsive">
    <table class="table">
        <thead><tr><th>Date</th><th>Total</th><th>Present</th><th>Absent</th><th>%</th></tr></thead>
        <tbody>
        <?php foreach($monthly as $m):
            $pct = $m['total']>0 ? round($m['present']/$m['total']*100) : 0;
        ?>
        <tr>
            <td><?=date('d M Y', strtotime($m['date']))?></td>
            <td><?=$m['total']?></td>
            <td style="color:var(--success); font-weight:600;"><?=$m['present']?></td>
            <td style="color:var(--danger); font-weight:600;"><?=$m['total']-$m['present']?></td>
            <td>
                <div style="display:flex; align-items:center; gap:8px;">
                    <div style="flex:1; background:#e9ecef; border-radius:10px; height:8px;">
                        <div style="width:<?=$pct?>%; background:<?=$pct>=75?'var(--success)':'var(--danger)?>'; height:8px; border-radius:10px;"></div>
                    </div>
                    <span style="font-size:12px; font-weight:600; color:<?=$pct>=75?'var(--success)':'var(--danger)'?>"><?=$pct?>%</span>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php endif; ?>

</main>
</div><!-- end portal-layout -->
<?php include '../portal/partials/footer.php'; ?>

<script>
function markAll(status) {
    document.querySelectorAll('.att-radio[value="'+status+'"]').forEach(r => r.checked = true);
}
</script>
</body></html>
