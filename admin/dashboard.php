<?php
session_start();
if(!isset($_SESSION['user']) || $_SESSION['user']['role']!=='admin'){
    header("Location: ../login.php"); exit();
}
require_once "../config/db.php";
$adminName = $_SESSION['user']['full_name'] ?? 'Admin';

// ---------- Fetch counts ----------
$courseCount = $conn->query("SELECT COUNT(*) FROM courses")->fetchColumn();
$teacherCount = $conn->query("SELECT COUNT(*) FROM users WHERE role='teacher'")->fetchColumn();
$studentCount = $conn->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$sessionCount = $conn->query("SELECT COUNT(*) FROM attendance_sessions")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>
<link rel="stylesheet" href="../assets/css/style.css">
<!-- Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* ---------- Base / Reset ---------- */
*{margin:0;padding:0;box-sizing:border-box;font-family:Inter,Arial;}
body{background:#f4f6fa;color:#0f172a;}
a{text-decoration:none;color:inherit;}

/* ---------- Sidebar ---------- */
.sidebar{
  width:220px;background:#0f172a;color:#fff;flex-shrink:0;
  display:flex;flex-direction:column;padding:20px;position:fixed;top:0;left:0;height:100%;z-index:1000;transition:0.3s;
}
.sidebar h2{margin-bottom:16px;}
.nav a{color:#fff;padding:10px;border-radius:6px;display:block;margin:4px 0;}
.nav a.active,.nav a:hover{background:rgba(255,255,255,0.1);}

/* ---------- Mobile toggle ---------- */
.menu-toggle{
  display:none;justify-content:space-between;align-items:center;background:#0f172a;color:#fff;
  padding:12px 16px;font-weight:600;cursor:pointer;position:fixed;top:0;left:0;width:100%;z-index:1100;
}
.menu-toggle span:first-child{font-size:20px;}

/* ---------- Main ---------- */
.main{margin-left:240px;padding:24px;transition:0.3s;}
@media(max-width:768px){
  .sidebar{left:-250px;}
  .sidebar.active{left:0;}
  .menu-toggle{display:flex;}
  .main{margin-left:0;padding-top:60px;}
}

/* ---------- Dashboard Blocks ---------- */
.block-grid{
  display:grid;
  grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
  gap:16px;
}
.block{
  background:#fff;padding:20px;border-radius:12px;
  border:1px solid #e5e7eb;
  box-shadow:0 3px 10px rgba(0,0,0,0.04);
  cursor:pointer;transition:0.2s;position:relative;
  display:flex;align-items:center;gap:16px;
}
.block:hover{
  transform:translateY(-4px);
  box-shadow:0 6px 14px rgba(0,0,0,0.1);
}
.block i{
  font-size:32px;color:#0284c7;
  flex-shrink:0;
}
.block-content{
  flex-grow:1;
}
.block-content h3{margin-bottom:6px;color:#0284c7;}
.block-content p{color:#475569;font-size:14px;}
.block .count{
  background:#0284c7;color:#fff;padding:6px 12px;
  border-radius:12px;font-weight:600;font-size:14px;
  position:absolute;top:16px;right:16px;
}

/* ---------- Alerts ---------- */
.alert{padding:12px;border-radius:8px;margin-bottom:16px;font-weight:600;}
.alert-success{background:#d1fae5;color:#065f46;}
.alert-error{background:#fee2e2;color:#991b1b;}
</style>
</head>
<body>

<!-- Mobile toggle -->
<div class="menu-toggle">
  <span>☰</span>
  <span>Welcome, <?= htmlspecialchars($adminName) ?></span>
</div>

<!-- Sidebar -->
<aside class="sidebar">
    <h2>Admin</h2>
    <div class="nav">
        <a class="active" href="dashboard.php">Dashboard</a>
        <a href="courses.php">Courses</a>
        <a href="teachers.php">Teachers</a>
        <a href="students.php">Students</a>
        <a href="sessions.php">Sessions</a>
        <a href="../logout.php">Logout</a>
    </div>
</aside>

<!-- Main -->
<main class="main">
  <h2 style="text-align:center;margin-bottom:24px;">Dashboard</h2>

  <div class="block-grid">
    <a class="block" href="courses.php">
      <i class="fas fa-book"></i>
      <div class="block-content">
        <h3>Courses</h3>
        <p>Manage all courses</p>
      </div>
      <div class="count" data-target="<?= (int)$courseCount ?>">0</div>
    </a>

    <a class="block" href="teachers.php">
      <i class="fas fa-chalkboard-teacher"></i>
      <div class="block-content">
        <h3>Teachers</h3>
        <p>Manage all teachers</p>
      </div>
      <div class="count" data-target="<?= (int)$teacherCount ?>">0</div>
    </a>

    <a class="block" href="students.php">
      <i class="fas fa-user-graduate"></i>
      <div class="block-content">
        <h3>Students</h3>
        <p>Manage all students</p>
      </div>
      <div class="count" data-target="<?= (int)$studentCount ?>">0</div>
    </a>

    <a class="block" href="sessions.php">
      <i class="fas fa-calendar-check"></i>
      <div class="block-content">
        <h3>Sessions</h3>
        <p>Manage attendance sessions</p>
      </div>
      <div class="count" data-target="<?= (int)$sessionCount ?>">0</div>
    </a>
  </div>
</main>

<script>
// ---------- Mobile Sidebar Toggle ----------
document.querySelector('.menu-toggle').addEventListener('click', function(){
  document.querySelector('.sidebar').classList.toggle('active');
});

// ---------- Count Up Animation ----------
function animateCounts(){
  const counters = document.querySelectorAll('.count');
  counters.forEach(counter => {
    const target = +counter.getAttribute('data-target');
    let count = 0;
    const increment = Math.ceil(target / 50);
    const update = () => {
      count += increment;
      if(count > target) count = target;
      counter.innerText = count;
      if(count < target) requestAnimationFrame(update);
    };
    requestAnimationFrame(update);
  });
}
window.addEventListener('DOMContentLoaded', animateCounts);
</script>

</body>
</html>
