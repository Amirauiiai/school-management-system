<?php
session_start();
if(!isset($_SESSION['user']) || $_SESSION['user']['role']!=='teacher'){
    header("Location: ../login.php"); exit();
}
require_once "../config/db.php";

$teacherName = $_SESSION['user']['full_name'] ?? 'Teacher';
$teacherId = $_SESSION['user']['id'];

// ------------------ Fetch teacher courses ------------------
$stmt = $conn->prepare("
    SELECT c.id, c.course_name,
           (SELECT COUNT(*) FROM student_courses sc WHERE sc.course_id=c.id) AS student_count
    FROM courses c
    WHERE c.teacher_id=?
    ORDER BY c.course_name
");
$stmt->execute([$teacherId]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher — Courses</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
body{margin:0;font-family:Inter,Arial;background:#f4f6fa;color:#0f172a;}
a{text-decoration:none;color:inherit;}

/* Sidebar */
.sidebar{width:220px;background:#0f172a;color:#fff;flex-shrink:0;display:flex;flex-direction:column;padding:20px;position:fixed;top:0;left:0;height:100%;z-index:1000;transition:0.3s;}
.sidebar h2{margin-bottom:16px;}
.nav a{color:#fff;padding:10px;border-radius:6px;display:block;margin:4px 0;}
.nav a.active,.nav a:hover{background:rgba(255,255,255,0.1);}

/* Mobile toggle */
.menu-toggle{display:none;justify-content:space-between;align-items:center;background:#0f172a;color:#fff;padding:12px 16px;font-weight:600;cursor:pointer;position:fixed;top:0;left:0;width:100%;z-index:1100;}
.menu-toggle span:first-child{font-size:20px;}

/* Main */
.main{margin-left:240px;padding:24px;transition:0.3s;}
@media(max-width:768px){.sidebar{left:-250px;}.sidebar.active{left:0;}.menu-toggle{display:flex;}.main{margin-left:0;padding-top:60px;}}

/* Alerts */
.alert{padding:12px;border-radius:8px;margin-bottom:16px;font-weight:600;}
.alert-success{background:#d1fae5;color:#065f46;}
.alert-error{background:#fee2e2;color:#991b1b;}

/* Table */
.modern-table{width:100%;border-collapse:separate;border-spacing:0;border-radius:12px;overflow:hidden;box-shadow:0 4px 15px rgba(0,0,0,0.08);background:#fff;}
.modern-table thead{background:#0284c7;color:#fff;font-weight:600;}
.modern-table th, .modern-table td{padding:12px 16px;text-align:left;border-bottom:1px solid #eef2ff;}
.modern-table tbody tr:hover{background:#f7fbff;}
.btn-action{padding:6px 12px;border:none;border-radius:6px;cursor:pointer;margin-right:6px;}
.btn-view{background:#0284c7;color:white;}
</style>
</head>
<body>

<div class="menu-toggle">
  <span>☰</span>
  <span>Welcome, <?= htmlspecialchars($teacherName) ?></span>
</div>

<aside class="sidebar">
    <h2>Teacher</h2>
    <div class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a href="attendance.php">Mark Attendance</a>
        <a class="active" href="courses.php">Courses</a>
        <a href="sessions.php">Sessions</a>
        <a href="report.php">Reports</a>
        <a href="../logout.php">Logout</a>
    </div>
</aside>

<div class="main">
<h2 style="text-align:center;margin-bottom:24px;">Courses</h2>

<div style="overflow-x:auto;">
<table class="modern-table">
<thead>
<tr>
<th>ID</th>
<th>Course Name</th>
<th># Students</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach($courses as $c): ?>
<tr>
<td><?= $c['id'] ?></td>
<td><?= htmlspecialchars($c['course_name']) ?></td>
<td><?= $c['student_count'] ?></td>
<td>
<a href="sessions.php?course_id=<?= $c['id'] ?>"><button class="btn-action btn-view">View Sessions</button></a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>

<script>
// Mobile Sidebar
document.querySelector('.menu-toggle').addEventListener('click', function(){
  document.querySelector('.sidebar').classList.toggle('active');
});
</script>

</body>
</html>
