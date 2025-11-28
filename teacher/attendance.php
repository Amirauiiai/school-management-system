<?php
session_start();
if(!isset($_SESSION['user']) || $_SESSION['user']['role']!=='teacher'){
    header("Location: ../login.php"); exit();
}
require_once "../config/db.php";

$teacherId = $_SESSION['user']['id'];
$teacherName = $_SESSION['user']['full_name'] ?? 'Teacher';

// Fetch courses for teacher
$coursesStmt = $conn->prepare("SELECT id, course_name FROM courses WHERE teacher_id=? ORDER BY course_name");
$coursesStmt->execute([$teacherId]);
$courses = $coursesStmt->fetchAll(PDO::FETCH_ASSOC);

// Get selected course/session
$courseId = $_GET['course_id'] ?? null;
$selectedSession = $_GET['session_id'] ?? null;

// If session_id is set but course_id missing, fetch course_id
if($selectedSession && !$courseId){
    $stmt = $conn->prepare("SELECT course_id FROM attendance_sessions WHERE id=?");
    $stmt->execute([$selectedSession]);
    $courseId = $stmt->fetchColumn();
}

// Fetch course name and sessions
$courseName = '';
$sessions = [];
if($courseId){
    $courseNameStmt = $conn->prepare("SELECT course_name FROM courses WHERE id=?");
    $courseNameStmt->execute([$courseId]);
    $courseName = $courseNameStmt->fetchColumn();

    $stmt = $conn->prepare("SELECT id, session_date FROM attendance_sessions WHERE course_id=? ORDER BY session_date DESC");
    $stmt->execute([$courseId]);
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch sessions that already have attendance
$attendedSessions = [];
if($courseId){
    $attStmt = $conn->prepare("SELECT DISTINCT session_id FROM attendance WHERE course_id=?");
    $attStmt->execute([$courseId]);
    $attendedSessions = $attStmt->fetchAll(PDO::FETCH_COLUMN);
}

// Fetch students and existing attendance
$students = [];
$existingAttendance = [];
if($courseId && $selectedSession){
    $studStmt = $conn->prepare("
        SELECT DISTINCT u.id, u.full_name
        FROM users u
        JOIN student_courses sc ON u.id = sc.student_id
        WHERE sc.course_id = ?
        ORDER BY u.full_name
    ");
    $studStmt->execute([$courseId]);
    $students = $studStmt->fetchAll(PDO::FETCH_ASSOC);

    $attStmt = $conn->prepare("SELECT * FROM attendance WHERE session_id=?");
    $attStmt->execute([$selectedSession]);
    foreach($attStmt->fetchAll(PDO::FETCH_ASSOC) as $a){
        $existingAttendance[$a['student_id']] = $a;
    }
}

// Save attendance
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['session_id'], $_POST['students'])){
    $sessId = $_POST['session_id'];
    $course_id = $_POST['course_id'];
    $studentsData = $_POST['students'];

    $conn->prepare("DELETE FROM attendance WHERE session_id=?")->execute([$sessId]);

    $insertStmt = $conn->prepare("INSERT INTO attendance (course_id, session_id, student_id, present, participated, comment) VALUES (?,?,?,?,?,?)");
    foreach($studentsData as $sid => $data){
        $insertStmt->execute([
            $course_id,
            $sessId,
            $sid,
            $data['present'] ?? 0,
            $data['participated'] ?? 0,
            $data['comment'] ?? ''
        ]);
    }

    $_SESSION['msg_type']='success';
    $_SESSION['msg_text']="Attendance saved successfully!";
    header("Location: attendance.php?course_id=$course_id&session_id=$sessId");
    exit;
}

// Export Excel
if(isset($_GET['export']) && $courseId && $selectedSession){
    $stmt = $conn->prepare("
        SELECT s.full_name, a.present, a.participated, a.comment
        FROM attendance a
        JOIN users s ON a.student_id=s.id
        WHERE a.session_id=?
    ");
    $stmt->execute([$selectedSession]);
    $attendanceData = $stmt->fetchAll(PDO::FETCH_ASSOC);

    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=attendance_".date('Ymd_His').".xls");
    echo "Student Name\tPresent\tParticipated\tComment\n";
    foreach($attendanceData as $a){
        $name = str_replace(["\r","\n","\t"], ' ', $a['full_name']);
        $present = $a['present'] ? 'Yes' : 'No';
        $participated = $a['participated'] ? 'Yes' : 'No';
        $comment = str_replace(["\r","\n","\t"], ' ', $a['comment']);
        echo "$name\t$present\t$participated\t$comment\n";
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher — Attendance</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
body{margin:0;font-family:Inter,Arial;background:#f4f6fa;color:#0f172a;}
.sidebar{width:220px;background:#0f172a;color:#fff;flex-shrink:0;display:flex;flex-direction:column;padding:20px;position:fixed;top:0;left:0;height:100%;z-index:1000;transition:0.3s;}
.sidebar h2{margin-bottom:16px;}
.nav a{color:#fff;padding:10px;border-radius:6px;display:block;margin:4px 0;}
.nav a.active,.nav a:hover{background:rgba(255,255,255,0.1);}
.menu-toggle{display:none;justify-content:space-between;align-items:center;background:#0f172a;color:#fff;padding:12px 16px;font-weight:600;cursor:pointer;position:fixed;top:0;left:0;width:100%;z-index:1100;}
.menu-toggle span:first-child{font-size:20px;}
.main{margin-left:240px;padding:24px;transition:0.3s;}
@media(max-width:768px){.sidebar{left:-250px;}.sidebar.active{left:0;}.menu-toggle{display:flex;}.main{margin-left:0;padding-top:60px;}}
.alert{padding:12px;border-radius:8px;margin-bottom:16px;font-weight:600;}
.alert-success{background:#d1fae5;color:#065f46;}
.alert-error{background:#fee2e2;color:#991b1b;}
select.custom-select{width:100%;padding:10px;border-radius:12px;border:1px solid #cbd5e1;margin-bottom:16px;}
.custom-select option.attended{background:#d1fae5;color:#065f46;font-weight:600;}
.modern-table { width:100%; border-collapse: separate; border-spacing:0; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); background:#fff; }
.modern-table thead { background:#0284c7; color:#fff; font-weight:600; }
.modern-table th, .modern-table td { padding:12px 16px; text-align:left; border-bottom:1px solid #eef2ff; }
.modern-table tbody tr:hover { background:#f7fbff; }
input[type=text]{width:100%;padding:10px;margin-bottom:16px;border-radius:12px;border:1px solid #cbd5e1;box-sizing:border-box;}
.btn-save{background:#0284c7;color:white;border-radius:8px;padding:10px 16px;border:none;cursor:pointer;margin-top:12px;margin-right:12px;}
#exportBtn{background:#16a34a;color:white;border-radius:8px;padding:10px 16px;border:none;cursor:pointer;margin-top:12px;}
</style>
</head>
<body>
<div class="menu-toggle"><span>☰</span> <span>Welcome, <?= htmlspecialchars($teacherName) ?></span></div>
<aside class="sidebar">
<h2>Teacher</h2>
<div class="nav">
<a href="dashboard.php">Dashboard</a>
<a class="active" href="attendance.php">Mark Attendance</a>
<a href="courses.php">Courses</a>
<a href="sessions.php">Sessions</a>
<a href="report.php">Reports</a>
<a href="../logout.php">Logout</a>
</div>
</aside>

<main class="main">
<h2 style="text-align:center;margin-bottom:24px;"><?= $courseName ? "Attendance for: ".htmlspecialchars($courseName) : "Select a course and session" ?></h2>

<?php if(isset($_SESSION['msg_text'])): ?>
<div id="alertMsg" class="alert <?= $_SESSION['msg_type']=='success'?'alert-success':'alert-error' ?>">
<?= htmlspecialchars($_SESSION['msg_text']) ?>
</div>
<?php unset($_SESSION['msg_text'], $_SESSION['msg_type']); endif; ?>

<form method="GET" style="margin-bottom:16px;">
<label>Select Course:</label>
<select name="course_id" class="custom-select" onchange="this.form.submit()">
<option value="">-- Select course --</option>
<?php foreach($courses as $c): ?>
<option value="<?= $c['id'] ?>" <?= ($c['id']==$courseId)?'selected':'' ?>><?= htmlspecialchars($c['course_name']) ?></option>
<?php endforeach; ?>
</select>
</form>

<?php if($courseId && $sessions): ?>
<form method="GET" style="margin-bottom:16px;">
<label>Select Session:</label>
<select name="session_id" class="custom-select" onchange="this.form.submit()">
<option value="">-- Select session --</option>
<?php foreach($sessions as $s): 
    $saved = in_array($s['id'],$attendedSessions);
?>
<option value="<?= $s['id'] ?>" <?= ($s['id']==$selectedSession)?'selected':'' ?> class="<?= $saved?'attended':'' ?>">
<?= htmlspecialchars($s['session_date']) ?>
</option>
<?php endforeach; ?>
</select>
</form>
<?php endif; ?>

<?php if($courseId && $selectedSession && $students): ?>
<input type="text" id="studentSearch" placeholder="Search students...">
<form method="POST">
<input type="hidden" name="course_id" value="<?= $courseId ?>">
<input type="hidden" name="session_id" value="<?= $selectedSession ?>">
<table class="modern-table" id="studentsTable">
<thead>
<tr>
<th>Student Name</th>
<th>Present</th>
<th>Participated</th>
<th>Comment</th>
</tr>
</thead>
<tbody>
<?php foreach($students as $s): 
    $att = $existingAttendance[$s['id']] ?? [];
?>
<tr>
<td><?= htmlspecialchars($s['full_name']) ?></td>
<td><input type="checkbox" name="students[<?= $s['id'] ?>][present]" value="1" <?= !empty($att['present'])?'checked':'' ?>></td>
<td><input type="checkbox" name="students[<?= $s['id'] ?>][participated]" value="1" <?= !empty($att['participated'])?'checked':'' ?>></td>
<td><input type="text" name="students[<?= $s['id'] ?>][comment]" value="<?= htmlspecialchars($att['comment'] ?? '') ?>" placeholder="Comment"></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<button type="submit" class="btn-save">Save Attendance</button>
<button type="button" id="exportBtn" onclick="window.location='attendance.php?course_id=<?= $courseId ?>&session_id=<?= $selectedSession ?>&export=1'">Export to Excel</button>
</form>
<?php endif; ?>
</main>

<script>
document.querySelector('.menu-toggle').addEventListener('click',function(){
    document.querySelector('.sidebar').classList.toggle('active');
});

document.addEventListener('DOMContentLoaded', function(){
    const alertEl=document.getElementById('alertMsg');
    if(alertEl){ setTimeout(()=>{ alertEl.style.opacity=0; setTimeout(()=>alertEl.remove(),800); },3000); }

    // Student search
    document.getElementById('studentSearch')?.addEventListener('input', function(){
        let query=this.value.toLowerCase();
        document.querySelectorAll('#studentsTable tbody tr').forEach(row=>{
            let name=row.cells[0].innerText.toLowerCase();
            row.style.display=name.includes(query)?'':'none';
        });
    });
});
</script>
</body>
</html>
