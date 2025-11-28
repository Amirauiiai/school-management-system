<?php
session_start();
if(!isset($_SESSION['user']) || $_SESSION['user']['role']!=='admin'){
    header("Location: ../login.php"); exit();
}
require_once "../config/db.php";

// Fetch all sessions with course & teacher
$stmt = $conn->query("
    SELECT s.id, s.session_date, s.status, c.name AS course_name, u.full_name AS teacher
    FROM attendance_sessions s
    JOIN courses c ON s.course_id = c.id
    JOIN users u ON c.teacher_id = u.id
");
$sessions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin - Sessions</title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="dashboard">
  <aside class="sidebar">
    <h2>Admin</h2>
    <div class="nav">
      <a href="dashboard.php">Dashboard</a>
      <a href="courses.php">Courses</a>
      <a href="teachers.php">Teachers</a>
      <a href="students.php">Students</a>
      <a class="active" href="sessions.php">Sessions</a>
      <a href="../logout.php">Logout</a>
    </div>
  </aside>

  <main class="main">
    <h2>Attendance Sessions</h2>
    <table>
      <tr><th>ID</th><th>Course</th><th>Teacher</th><th>Date</th><th>Status</th></tr>
      <?php foreach($sessions as $s): ?>
      <tr>
        <td><?= $s['id'] ?></td>
        <td><?= $s['course_name'] ?></td>
        <td><?= $s['teacher'] ?></td>
        <td><?= $s['session_date'] ?></td>
        <td><?= $s['status'] ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
  </main>
</div>
</body>
</html>
