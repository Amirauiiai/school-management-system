<?php
session_start();
if(!isset($_SESSION['user']) || $_SESSION['user']['role']!=='student'){
    header("Location: ../login.php"); exit();
}
require_once "../config/db.php";

$studentId = $_SESSION['user']['id'];
$studentName = $_SESSION['user']['full_name'] ?? 'Student';

// Handle file upload
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['attendance_id'], $_FILES['file'])){
    $attendanceId = $_POST['attendance_id'];
    $reason = $_POST['reason'] ?? '';
    $courseId = $_POST['course_id'];

    $file = $_FILES['file'];
    if($file['error']==0){
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'justification_'.$studentId.'_'.time().'.'.$ext;
        $dest = "../uploads/justifications/".$filename;
        move_uploaded_file($file['tmp_name'],$dest);

        $stmt = $conn->prepare("
            INSERT INTO justifications (student_id, course_id, file_path, reason, status, created_at)
            VALUES (?,?,?,?, 'pending', NOW())
        ");
        $stmt->execute([$studentId, $courseId, $dest, $reason]);
        $_SESSION['msg_type']='success';
        $_SESSION['msg_text']="Justification uploaded successfully!";
        header("Location: absences.php");
        exit;
    }
}

// Fetch absent sessions
$stmt = $conn->prepare("
    SELECT a.id AS attendance_id, c.course_name, s.session_date,
           j.file_path, j.status, j.id AS justification_id
    FROM attendance a
    JOIN attendance_sessions s ON a.session_id = s.id
    JOIN courses c ON s.course_id = c.id
    LEFT JOIN justifications j
      ON j.student_id = a.student_id AND j.course_id = s.course_id
    WHERE a.student_id=? AND a.present=0
    ORDER BY s.session_date DESC
");
$stmt->execute([$studentId]);
$absences = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student — Absences</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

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
.modern-table { width:100%; border-collapse: separate; border-spacing:0; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); background:#fff; }
.modern-table thead { background:#0284c7; color:#fff; font-weight:600; }
.modern-table th, .modern-table td { padding:12px 16px; text-align:left; border-bottom:1px solid #eef2ff; }
.modern-table tbody tr:hover { background:#f7fbff; }
input[type=file], input[type=text]{padding:6px 10px;border-radius:8px;border:1px solid #cbd5e1;width:90%;}
.btn-upload{padding:6px 12px;border:none;background:#0284c7;color:white;border-radius:8px;cursor:pointer;}
.status-pending{color:#f59e0b;font-weight:600;}
.status-approved{color:#16a34a;font-weight:600;}
.status-rejected{color:#ef4444;font-weight:600;}
</style>
</head>
<body>

<div class="menu-toggle">
  <span>☰</span>
  <span>Welcome, <?= htmlspecialchars($studentName) ?></span>
</div>

<aside class="sidebar">
    <h2>Student</h2>
    <div class="nav">
        <a href="dashboard.php" class="<?= basename($_SERVER['PHP_SELF'])=='dashboard.php'?'active':'' ?>">
            <i class="fas fa-home"></i> Dashboard
        </a>
        <a href="courses.php" class="<?= basename($_SERVER['PHP_SELF'])=='courses.php'?'active':'' ?>">
            <i class="fas fa-book"></i> Courses
        </a>
        <a href="absences.php" class="<?= basename($_SERVER['PHP_SELF'])=='absences.php'?'active':'' ?>">
            <i class="fas fa-calendar-xmark"></i> Absences
        </a>
        <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</aside>


<main class="main">
<h2 style="text-align:center;margin-bottom:24px;">Your Absences</h2>

<?php if(isset($_SESSION['msg_text'])): ?>
<div id="alertMsg" class="alert <?= $_SESSION['msg_type']=='success'?'alert-success':'alert-error' ?>">
<?= htmlspecialchars($_SESSION['msg_text']) ?>
</div>
<?php unset($_SESSION['msg_text'], $_SESSION['msg_type']); endif; ?>

<table class="modern-table">
<thead>
<tr>
<th>Course</th>
<th>Session Date</th>
<th>Justification</th>
<th>Status</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php foreach($absences as $a): ?>
<tr>
<td><?= htmlspecialchars($a['course_name']) ?></td>
<td><?= htmlspecialchars($a['session_date']) ?></td>
<td>
<?php if($a['file_path']): ?>
<a href="<?= htmlspecialchars($a['file_path']) ?>" target="_blank">View file</a>
<?php else: ?>
—
<?php endif; ?>
</td>
<td>
<?php
if(!$a['file_path']) echo 'No file';
elseif($a['status']=='pending') echo '<span class="status-pending">Pending</span>';
elseif($a['status']=='approved') echo '<span class="status-approved">Approved</span>';
elseif($a['status']=='rejected') echo '<span class="status-rejected">Rejected</span>';
?>
</td>
<td>
<?php if(!$a['file_path'] || $a['status']=='rejected'): ?>
<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="attendance_id" value="<?= $a['attendance_id'] ?>">
<input type="hidden" name="course_id" value="<?= $a['course_id'] ?? '' ?>">
<input type="file" name="file" required>
<input type="text" name="reason" placeholder="Reason" required>
<button type="submit" class="btn-upload">Upload</button>
</form>
<?php else: ?>
—
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</main>

<script>
document.querySelector('.menu-toggle').addEventListener('click',function(){
    document.querySelector('.sidebar').classList.toggle('active');
});
document.addEventListener('DOMContentLoaded', function(){
    const alertEl=document.getElementById('alertMsg');
    if(alertEl){
        setTimeout(()=>{alertEl.style.opacity=0; setTimeout(()=>alertEl.remove(),800);},3000);
    }
});
</script>

</body>
</html>
