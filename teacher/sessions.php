<?php
session_start();
if(!isset($_SESSION['user']) || $_SESSION['user']['role']!=='teacher'){
    header("Location: ../login.php"); exit();
}
require_once "../config/db.php";

$teacherId = $_SESSION['user']['id'];
$teacherName = $_SESSION['user']['full_name'] ?? 'Teacher';

// Fetch courses
$coursesStmt = $conn->prepare("SELECT id, course_name FROM courses WHERE teacher_id=? ORDER BY course_name");
$coursesStmt->execute([$teacherId]);
$courses = $coursesStmt->fetchAll(PDO::FETCH_ASSOC);

// Selected course
$courseId = $_GET['course_id'] ?? null;

// Fetch sessions
$sessions = [];
$courseName = '';
if($courseId){
    $stmt = $conn->prepare("SELECT id, session_date FROM attendance_sessions WHERE course_id=? ORDER BY session_date DESC");
    $stmt->execute([$courseId]);
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $courseNameStmt = $conn->prepare("SELECT course_name FROM courses WHERE id=?");
    $courseNameStmt->execute([$courseId]);
    $courseName = $courseNameStmt->fetchColumn() ?? '';
}

// Add Session
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['new_session_date'], $_POST['course_id'])){
    $newDate = $_POST['new_session_date'];
    $cid = $_POST['course_id'];

    $insertStmt = $conn->prepare("INSERT INTO attendance_sessions (course_id, session_date) VALUES (?,?)");
    $insertStmt->execute([$cid, $newDate]);

    $_SESSION['msg_type']='success';
    $_SESSION['msg_text']="Session added successfully!";
    header("Location: sessions.php?course_id=$cid");
    exit;
}

// Delete Session
if(isset($_GET['delete_id'])){
    $delId = $_GET['delete_id'];
    $conn->prepare("DELETE FROM attendance_sessions WHERE id=?")->execute([$delId]);
    $_SESSION['msg_type']='success';
    $_SESSION['msg_text']="Session deleted successfully!";
    header("Location: " . ($courseId ? "sessions.php?course_id=".$courseId : "sessions.php"));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher — Sessions</title>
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
select {padding:10px 14px;border-radius:12px;border:2px solid #0284c7;font-size:16px;min-width:220px;margin-right:12px;text-align:center;}
#addSessionBtn{padding:10px 16px;background:#0284c7;color:white;border:none;border-radius:8px;cursor:pointer;margin-bottom:16px;display:block;margin:auto;}
.modern-table { width:100%; border-collapse: separate; border-spacing:0; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); background:#fff; }
.modern-table thead { background:#0284c7; color:#fff; font-weight:600; }
.modern-table th, .modern-table td { padding:12px 16px; text-align:left; border-bottom:1px solid #eef2ff; }
.modern-table tbody tr:hover { background:#f7fbff; }
.btn-action{padding:6px 12px;border:none;border-radius:6px;cursor:pointer;margin-right:6px;}
.btn-edit{background:#0284c7;color:white;}
.btn-delete{background:#ef4444;color:white;}
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.4);justify-content:center;align-items:center;z-index:1200;}
.modal-content{background:#fff;padding:20px;border-radius:12px;width:420px;max-width:92%;position:relative;box-shadow:0 8px 30px rgba(2,6,23,0.15);}
.modal-content input{width:100%;padding:10px;margin-top:6px;border-radius:8px;border:1px solid #cbd5e1;}
.modal-content .btn-add{width:100%;padding:10px;margin-top:12px;background:linear-gradient(90deg,#0284c7,#0ea5a4);border:none;color:white;border-radius:8px;cursor:pointer;}
.close{position:absolute;top:10px;right:14px;font-size:20px;cursor:pointer;}
</style>
</head>
<body>

<div class="menu-toggle">
  <span>☰</span>
  <span>Welcome, <?= htmlspecialchars($teacherName ?? '') ?></span>
</div>

<aside class="sidebar">
    <h2>Teacher</h2>
    <div class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="attendance.php">Mark Attendance</a>
        <a href="courses.php">Courses</a>
        <a class="active" href="sessions.php">Sessions</a>
        <a href="report.php">Reports</a>
        <a href="../logout.php">Logout</a>
    </div>
</aside>

<main class="main">
<h2 style="text-align:center;margin-bottom:24px;">
<?= $courseName ? "Sessions for: ".htmlspecialchars($courseName) : "Select a course to view sessions" ?>
</h2>

<!-- Alert -->
<?php if(isset($_SESSION['msg_text'])): ?>
<div id="alertMsg" class="alert <?= $_SESSION['msg_type']=='success'?'alert-success':'alert-error' ?>">
<?= htmlspecialchars($_SESSION['msg_text'] ?? '') ?>
</div>
<?php unset($_SESSION['msg_text'], $_SESSION['msg_type']); endif; ?>

<?php if($courses): ?>
<form method="GET" style="text-align:center;margin-bottom:16px;">
    <select name="course_id" style="width: 100%;" onchange="this.form.submit()">
        <option value="">— Select course —</option>
        <?php foreach($courses as $c): ?>
            <option value="<?= $c['id'] ?>" <?= ($c['id']==$courseId)?'selected':'' ?>><?= htmlspecialchars($c['course_name'] ?? '') ?></option>
        <?php endforeach; ?>
    </select>
</form>
<?php endif; ?>

<?php if($courseId): ?>

<br>

<button id="addSessionBtn" onclick="openAddModal()">➕ Add New Session</button>

<br><br><br>
<div style="overflow-x:auto;">
<table class="modern-table">
<thead>
<tr>
<th>ID</th>
<th>Date</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach($sessions as $s):
    $savedStmt = $conn->prepare("SELECT COUNT(*) FROM attendance WHERE session_id=?");
    $savedStmt->execute([$s['id']]);
    $savedCount = $savedStmt->fetchColumn();
?>
<tr>
<td><?= $s['id'] ?></td>
<td <?= $savedCount ? 'style="color:green;font-weight:bold;"':'' ?>><?= htmlspecialchars($s['session_date']) ?></td>
<td>
<a href="attendance.php?session_id=<?= $s['id'] ?>"><button class="btn-action btn-edit">Mark Attendance</button></a>
<a href="sessions.php?delete_id=<?= $s['id'] ?>&course_id=<?= $courseId ?>" onclick="return confirm('Delete this session?')"><button class="btn-action btn-delete">Delete</button></a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<?php endif; ?>

</main>

<!-- Add Session Modal -->
<div id="addModal" class="modal">
<div class="modal-content">
<span class="close" onclick="closeAddModal()">&times;</span>
<h3>Add New Session</h3>
<form method="POST">
<input type="hidden" name="course_id" value="<?= htmlspecialchars($courseId) ?>">
<label>Date:</label>
<input type="date" name="new_session_date" required>
<button type="submit" class="btn-add">Add Session</button>
</form>
</div>
</div>

<script>
document.querySelector('.menu-toggle').addEventListener('click', function(){
  document.querySelector('.sidebar').classList.toggle('active');
});

function openAddModal(){document.getElementById("addModal").style.display="flex";}
function closeAddModal(){document.getElementById("addModal").style.display="none";}
window.onclick=function(e){if(e.target==document.getElementById("addModal")) closeAddModal();}

// Fade alert
document.addEventListener('DOMContentLoaded', function(){
    const alertEl = document.getElementById('alertMsg');
    if(alertEl){ setTimeout(()=>{ alertEl.style.opacity=0; setTimeout(()=>alertEl.remove(),800); },3000);}
});
</script>

</body>
</html>
