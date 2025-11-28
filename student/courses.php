<?php
session_start();
if(!isset($_SESSION['user']) || $_SESSION['user']['role']!=='student'){
    header("Location: ../login.php"); exit();
}
require_once "../config/db.php";

$studentId = $_SESSION['user']['id'];
$studentName = $_SESSION['user']['full_name'] ?? 'Student';

// Fetch student's courses
$stmt = $conn->prepare("
    SELECT c.id, c.course_name
    FROM courses c
    JOIN student_courses sc ON c.id = sc.course_id
    WHERE sc.student_id=?
");
$stmt->execute([$studentId]);
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle course selection
$courseId = isset($_GET['course_id']) && $_GET['course_id'] !== '' ? $_GET['course_id'] : null;
$sessions = [];
$courseName = '';

if($courseId){
    $stmt = $conn->prepare("SELECT course_name FROM courses WHERE id=?");
    $stmt->execute([$courseId]);
    $courseName = $stmt->fetchColumn() ?: '';

    $stmt = $conn->prepare("
        SELECT s.id AS session_id, s.session_date, a.present
        FROM attendance_sessions s
        LEFT JOIN attendance a ON a.session_id=s.id AND a.student_id=?
        WHERE s.course_id=?
        ORDER BY s.session_date DESC
    ");
    $stmt->execute([$studentId, $courseId]);
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Student — Courses</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link rel="stylesheet" href="../assets/css/style.css">
<style>
body {margin:0;font-family:Inter,Arial;background:#f4f6fa;color:#0f172a;}
.sidebar {width:220px;background:#0f172a;color:#fff;flex-shrink:0;display:flex;flex-direction:column;
    padding:20px;position:fixed;top:0;left:0;height:100%;z-index:1000;}
.sidebar h2 {margin-bottom:16px;}
.nav a {color:#fff;padding:10px;border-radius:6px;display:block;margin:4px 0;text-decoration:none;}
.nav a.active, .nav a:hover {background:rgba(255,255,255,0.1);}
.menu-toggle {display:none;justify-content:space-between;align-items:center;background:#0f172a;color:#fff;
    padding:12px 16px;font-weight:600;cursor:pointer;position:fixed;top:0;left:0;width:100%;z-index:1100;}
.menu-toggle span:first-child {font-size:20px;}
.main {margin-left:240px;padding:24px;}

@media(max-width:768px){
    .sidebar{left:-250px;transition:0.3s;}
    .sidebar.active{left:0;}
    .menu-toggle{display:flex;}
    .main{margin-left:0;padding-top:60px;}
}

select.custom-select{
    width:100%;padding:12px;border-radius:12px;border:1px solid #94a3b8;background:#fff;
    margin-bottom:16px;font-size:15px;
}
.modern-table {
    width:100%;border-collapse:separate;border-spacing:0;border-radius:12px;
    overflow:hidden;box-shadow:0 4px 15px rgba(0,0,0,0.08);background:#fff;
}
.modern-table thead {background:#0284c7;color:#fff;font-weight:600;}
.modern-table th, .modern-table td {padding:12px 16px;text-align:left;border-bottom:1px solid #eef2ff;}
.modern-table tbody tr:hover {background:#f7fbff;}

.status-present {color:#16a34a;font-weight:600;}
.status-absent {color:#ef4444;font-weight:600;}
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

<h2 style="text-align:center;margin-bottom:24px;">
    <?= $courseId ? "Sessions for: ".htmlspecialchars($courseName) : "Select a course" ?>
</h2>

<!-- COURSE DROPDOWN -->
<form method="GET">
    <select name="course_id" class="custom-select" onchange="this.form.submit()">
        <option value="">-- Select course --</option>
        <?php foreach($courses as $c): ?>
        <option value="<?= $c['id'] ?>" <?= ($c['id']==$courseId ? 'selected' : '') ?>>
            <?= htmlspecialchars($c['course_name']) ?>
        </option>
        <?php endforeach; ?>
    </select>
</form>

<!-- SESSION LIST -->
<?php if($courseId && $sessions): ?>
<table class="modern-table">
<thead>
<tr>
    <th>Date</th>
    <th>Status</th>
</tr>
</thead>
<tbody>
<?php foreach($sessions as $s): ?>
<tr>
    <td><?= htmlspecialchars($s['session_date']) ?></td>

    <td>
        <?php if($s['present'] === null): ?>
            <span style="color:#64748b;font-weight:600;">Pending</span>
        <?php elseif($s['present'] == 1): ?>
            <span class="status-present">Present</span>
        <?php else: ?>
            <span class="status-absent">Absent</span>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<?php elseif($courseId): ?>
<p style="text-align:center;margin-top:20px;color:#6b7280;">No sessions available for this course yet.</p>
<?php endif; ?>

</main>

<script>
document.querySelector('.menu-toggle').addEventListener('click', function(){
    document.querySelector('.sidebar').classList.toggle('active');
});
</script>

</body>
</html>
