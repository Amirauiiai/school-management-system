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

// Selected course/session
$courseId = $_GET['course_id'] ?? null;
$sessionId = $_GET['session_id'] ?? null;
$courseName = $sessionDate = '';

// Get course name
if($courseId){
    $stmt = $conn->prepare("SELECT course_name FROM courses WHERE id=?");
    $stmt->execute([$courseId]);
    $courseName = $stmt->fetchColumn() ?? '';
}

// Get session date
if($sessionId){
    $stmt = $conn->prepare("SELECT session_date FROM attendance_sessions WHERE id=?");
    $stmt->execute([$sessionId]);
    $sessionDate = $stmt->fetchColumn() ?? '';
}

// Fetch sessions for dropdown
$sessions = [];
if($courseId){
    $stmt = $conn->prepare("SELECT id, session_date FROM attendance_sessions WHERE course_id=? ORDER BY session_date DESC");
    $stmt->execute([$courseId]);
    $sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch attendance
$attendanceData = [];
if($courseId && $sessionId){
    $stmt = $conn->prepare("
        SELECT s.id AS student_id, s.full_name,
            a.present, a.participated
        FROM student_courses sc
        JOIN users s ON sc.student_id=s.id
        LEFT JOIN attendance a ON a.student_id=s.id AND a.session_id=?
        WHERE sc.course_id=?
        ORDER BY s.full_name
    ");
    $stmt->execute([$sessionId, $courseId]);
    $attendanceData = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Export Excel
if(isset($_GET['export']) && $courseId && $sessionId){
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=attendance_report_".date('Ymd_His').".xls");
    echo "Student Name\tPresent\tParticipated\n";
    foreach($attendanceData as $a){
        $name = str_replace(["\r","\n","\t"],' ',$a['full_name']);
        $present = $a['present'] ? 'Yes' : 'No';
        $participated = $a['participated'] ? 'Yes' : 'No';
        echo "$name\t$present\t$participated\n";
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Teacher — Reports</title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
select {
    padding:10px 14px; border-radius:12px; border:2px solid #0284c7; font-size:16px; margin:0 12px;
    min-width:220px; text-align:center;
}
#exportBtn{padding:10px 16px;background:#0284c7;color:white;border:none;border-radius:8px;cursor:pointer;margin-bottom:16px; display:block; margin:auto;}
canvas{
    background:#fff;border-radius:12px;box-shadow:0 4px 20px rgba(0,0,0,0.1);padding:16px;margin:20px auto;display:block;
}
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
        <a href="sessions.php">Sessions</a>
        <a class="active" href="report.php">Reports</a>
        <a href="../logout.php">Logout</a>
    </div>
</aside>

<main class="main">
<h2 style="text-align:center;margin-bottom:24px;">Attendance Reports</h2>

<?php if(isset($_SESSION['msg_text'])): ?>
<div id="alertMsg" class="alert <?= $_SESSION['msg_type']=='success'?'alert-success':'alert-error' ?>">
<?= htmlspecialchars($_SESSION['msg_text'] ?? '') ?>
</div>
<?php unset($_SESSION['msg_text'], $_SESSION['msg_type']); endif; ?>

<form method="GET" style="text-align:center;margin-bottom:24px;">
    <select name="course_id" onchange="this.form.submit()">
        <option value="">-- Select course --</option>
        <?php foreach($courses as $c): ?>
            <option value="<?= $c['id'] ?>" <?= ($c['id']==$courseId)?'selected':'' ?>><?= htmlspecialchars($c['course_name'] ?? '') ?></option>
        <?php endforeach; ?>
    </select>

    <?php if($courseId && $sessions): ?>
    <select name="session_id" onchange="this.form.submit()">
        <option value="">-- Select session --</option>
        <?php foreach($sessions as $s):
            $savedStmt = $conn->prepare("SELECT COUNT(*) FROM attendance WHERE session_id=?");
            $savedStmt->execute([$s['id']]);
            $savedCount = $savedStmt->fetchColumn();
        ?>
            <option value="<?= $s['id'] ?>" <?= ($s['id']==$sessionId)?'selected':'' ?> <?= $savedCount ? 'style="color:green;font-weight:bold;"':'' ?>>
                <?= htmlspecialchars($s['session_date'] ?? '') ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php endif; ?>
</form>

<?php if($attendanceData): ?>
<button id="exportBtn" onclick="window.location='report.php?course_id=<?= htmlspecialchars($courseId ?? '') ?>&session_id=<?= htmlspecialchars($sessionId ?? '') ?>&export=1'">Export to Excel</button>

<canvas id="attendanceChart" width="900" height="400"></canvas>

<script>
const ctx = document.getElementById('attendanceChart').getContext('2d');

const data = {
    labels: <?= json_encode(array_column($attendanceData,'full_name')) ?>,
    datasets: [
        { label: 'Present', data: <?= json_encode(array_map(fn($a)=> (int)$a['present'], $attendanceData)) ?>, backgroundColor: '#16a34a' },
        { label: 'Participated', data: <?= json_encode(array_map(fn($a)=> (int)$a['participated'], $attendanceData)) ?>, backgroundColor: '#2563eb' },
        { label: 'Absent', data: <?= json_encode(array_map(fn($a)=> $a['present']?0:1, $attendanceData)) ?>, backgroundColor: '#ef4444' }
    ]
};

new Chart(ctx,{
    type:'bar',
    data,
    options:{
        responsive:true,
        plugins:{legend:{position:'top'},title:{display:true,text:'Attendance per Student'}},
        scales:{y:{beginAtZero:true,stepSize:1}}
    }
});
</script>
<?php else: ?>
<!-- Placeholder chart if no course/session selected -->
<canvas id="attendanceChart" width="900" height="400"></canvas>
<script>
const ctxPlaceholder = document.getElementById('attendanceChart').getContext('2d');
new Chart(ctxPlaceholder,{
    type:'bar',
    data:{labels:['No Data'],datasets:[{label:'Attendance',data:[0],backgroundColor:'#cbd5e1'}]},
    options:{responsive:true,plugins:{legend:{display:false},title:{display:true,text:'Select a course and session to view report'}},scales:{y:{beginAtZero:true,stepSize:1}}}
});
</script>
<?php endif; ?>

</main>

<script>
document.querySelector('.menu-toggle').addEventListener('click', function(){
  document.querySelector('.sidebar').classList.toggle('active');
});

// Fade alert
document.addEventListener('DOMContentLoaded', function(){
    const alertEl = document.getElementById('alertMsg');
    if(alertEl){
        setTimeout(()=>{ alertEl.style.opacity=0; setTimeout(()=>alertEl.remove(),800); },3000);
    }
});
</script>

</body>
</html>
