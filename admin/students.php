<?php
session_start();
require_once "../config/db.php";

// Admin name for welcome
$adminName = $_SESSION['user']['full_name'] ?? 'Admin';

// ------------------ Add Student ------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['full_name']) && !isset($_POST['edit_id'])) {
    $full = $_POST['full_name'];
    $email = $_POST['email'];
    $matricule = $_POST['matricule'];
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Check if email exists
    $check = $conn->prepare("SELECT * FROM users WHERE email=?");
    $check->execute([$email]);
    if($check->rowCount()>0){
        $_SESSION['msg_type'] = 'error';
        $_SESSION['msg_text'] = "Email already exists. Please use a different email.";
    } else {
        $stmt = $conn->prepare("INSERT INTO users (matricule, role, full_name, email, password) VALUES (?, 'student', ?, ?, ?)");
        $stmt->execute([$matricule,$full,$email,$pass]);
        $_SESSION['msg_type'] = 'success';
        $_SESSION['msg_text'] = "Student added successfully!";
    }
    header("Location: students.php");
    exit;
}

// ------------------ Edit Student ------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_id'])) {
    $id = $_POST['edit_id'];
    $stmt = $conn->prepare("UPDATE users SET full_name=?, email=?, matricule=? WHERE id=? AND role='student'");
    $stmt->execute([$_POST['full_name'], $_POST['email'], $_POST['matricule'], $id]);
    $_SESSION['msg_type'] = 'success';
    $_SESSION['msg_text'] = "Student updated successfully!";
    header("Location: students.php");
    exit;
}

// ------------------ Delete Student ------------------
if (isset($_GET['delete_id'])) {
    $id = $_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM users WHERE id=? AND role='student'");
    $stmt->execute([$id]);
    $_SESSION['msg_type'] = 'success';
    $_SESSION['msg_text'] = "Student deleted successfully!";
    header("Location: students.php");
    exit;
}

// ------------------ Fetch Students ------------------
$search = $_GET['search'] ?? '';
if($search){
    $stmt = $conn->prepare("SELECT * FROM users WHERE role='student' AND (full_name LIKE ? OR email LIKE ? OR matricule LIKE ?)");
    $stmt->execute(["%$search%","%$search%","%$search%"]);
}else{
    $stmt = $conn->query("SELECT * FROM users WHERE role='student'");
}
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ------------------ Export ------------------
if(isset($_GET['export'])){
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=students.xls");
    echo "ID\tMatricule\tName\tEmail\n";
    foreach($students as $s){
        echo "{$s['id']}\t{$s['matricule']}\t{$s['full_name']}\t{$s['email']}\n";
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin — Students</title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
body{margin:0;font-family:Inter,Arial;background:#f4f6fa;color:#0f172a;}
a{text-decoration:none;color:inherit;}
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
.block.add-card{border:2px dashed #0284c7;cursor:pointer;transition:0.3s;text-align:center;margin-bottom:16px;padding:20px;border-radius:12px;background:#fff;box-shadow:0 3px 10px rgba(0,0,0,0.04);}
.block.add-card:hover{background:#f0f9ff;}
#exportBtn{padding:10px 16px;background:#0284c7;color:white;border:none;border-radius:8px;cursor:pointer;margin-bottom:16px;}
.modern-table { width:100%; border-collapse: separate; border-spacing:0; border-radius:12px; overflow:hidden; box-shadow:0 4px 15px rgba(0,0,0,0.08); background:#fff; }
.modern-table thead { background:#0284c7; color:#fff; font-weight:600; }
.modern-table th, .modern-table td { padding:12px 16px; text-align:left; border-bottom:1px solid #eef2ff; }
.modern-table tbody tr:hover { background:#f7fbff; }
.btn-action{padding:6px 12px;border:none;border-radius:6px;cursor:pointer;margin-right:6px;}
.btn-edit{background:#0284c7;color:white;}
.btn-delete{background:#ef4444;color:white;}
#searchInput { width:100%; padding:12px; border-radius:12px; border:1px solid #cbd5e1; margin-bottom:16px; box-sizing:border-box; }
.modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.4);justify-content:center;align-items:center;z-index:1200;}
.modal-content{background:#fff;padding:20px;border-radius:12px;width:420px;max-width:92%;position:relative;box-shadow:0 8px 30px rgba(2,6,23,0.15);}
.modal-content input{width:100%;padding:10px;margin-top:6px;border-radius:8px;border:1px solid #cbd5e1;}
.modal-content .btn-add,.modal-content .btn-edit{width:100%;padding:10px;margin-top:12px;background:linear-gradient(90deg,#0284c7,#0ea5a4);border:none;color:white;border-radius:8px;cursor:pointer;}
.close{position:absolute;top:10px;right:14px;font-size:20px;cursor:pointer;}
@media(max-width:420px){.modal-content{width:92%;}}
</style>
</head>
<body>

<div class="menu-toggle">
  <span>☰</span>
  <span>Welcome, <?= htmlspecialchars($adminName) ?></span>
</div>

<aside class="sidebar">
    <h2>Admin</h2>
    <div class="nav">
        <a href="dashboard.php">Dashboard</a>
        <a class="active" href="students.php">Students</a>
        <a href="teachers.php">Teachers</a>
        <a href="courses.php">Courses</a>
        <a href="sessions.php">Sessions</a>
        <a href="../logout.php">Logout</a>
    </div>
</aside>

<div class="main">
  <h2 style="text-align:center; margin-top:20px; margin-bottom:24px;">Students</h2>

  <!-- Alert -->
  <?php if(isset($_SESSION['msg_text'])): ?>
    <div id="alertMsg" class="alert <?= $_SESSION['msg_type']=='success' ? 'alert-success':'alert-error' ?>">
      <?= htmlspecialchars($_SESSION['msg_text']) ?>
    </div>
    <?php 
      unset($_SESSION['msg_text']);
      unset($_SESSION['msg_type']);
    ?>
  <?php endif; ?>

  <input type="text" id="searchInput" placeholder="Search students..." />

  <div class="block add-card" onclick="openAddModal()">
    <h3>➕ Add Student</h3>
    <p>Click to add a new student</p>
  </div>

  <div style="overflow-x:auto;">
    <table class="modern-table" id="studentsTable">
      <thead>
        <tr>
          <th>ID</th>
          <th>Matricule</th>
          <th>Name</th>
          <th>Email</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($students as $s): ?>
        <tr>
          <td><?= $s['id'] ?></td>
          <td><?= $s['matricule'] ?></td>
          <td><?= $s['full_name'] ?></td>
          <td><?= $s['email'] ?></td>
          <td>
            <button class="btn-action btn-edit" onclick="openEditModal(<?= $s['id'] ?>,'<?= addslashes($s['full_name']) ?>','<?= addslashes($s['email']) ?>','<?= addslashes($s['matricule']) ?>')">Edit</button>
            <a href="students.php?delete_id=<?= $s['id'] ?>" onclick="return confirm('Delete this student?');"><button class="btn-action btn-delete">Delete</button></a>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div style="text-align:center; margin-top:20px; margin-bottom:40px;">
    <button id="exportBtn" onclick="window.location='students.php?export=1'">Export to Excel</button>
  </div>
</div>

<!-- Add Modal -->
<div id="addModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeAddModal()">&times;</span>
    <h3>Add Student</h3>
    <form method="POST">
      <input type="text" name="full_name" placeholder="Full Name" required>
      <input type="email" name="email" placeholder="Email" required>
      <input type="text" name="matricule" placeholder="Matricule" required>
      <input type="password" name="password" placeholder="Password" required>
      <button type="submit" class="btn-add">Add Student</button>
    </form>
  </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
  <div class="modal-content">
    <span class="close" onclick="closeEditModal()">&times;</span>
    <h3>Edit Student</h3>
    <form method="POST">
      <input type="hidden" name="edit_id" id="edit_id">
      <input type="text" name="full_name" id="edit_full_name" placeholder="Full Name" required>
      <input type="email" name="email" id="edit_email" placeholder="Email" required>
      <input type="text" name="matricule" id="edit_matricule" placeholder="Matricule" required>
      <button type="submit" class="btn-edit">Save Changes</button>
    </form>
  </div>
</div>

<script>
// Mobile Sidebar
document.querySelector('.menu-toggle').addEventListener('click', function(){
  document.querySelector('.sidebar').classList.toggle('active');
});

// Modal functions
function openAddModal(){document.getElementById("addModal").style.display="flex";}
function closeAddModal(){document.getElementById("addModal").style.display="none";}
function openEditModal(id,name,email,matricule){
  document.getElementById("edit_id").value=id;
  document.getElementById("edit_full_name").value=name;
  document.getElementById("edit_email").value=email;
  document.getElementById("edit_matricule").value=matricule;
  document.getElementById("editModal").style.display="flex";
}
function closeEditModal(){document.getElementById("editModal").style.display="none";}
window.onclick=function(e){
  if(e.target==document.getElementById("addModal")) closeAddModal();
  if(e.target==document.getElementById("editModal")) closeEditModal();
}

// Fade Alert
document.addEventListener('DOMContentLoaded', function(){
  const alertEl = document.getElementById('alertMsg');
  if(alertEl){
    setTimeout(()=>{
      alertEl.style.opacity = 0;
      setTimeout(()=>alertEl.remove(), 800);
    },3000);
  }
});

// Live Search
document.getElementById("searchInput").addEventListener("input", function(){
  let query=this.value;
  fetch('students.php?search='+encodeURIComponent(query))
    .then(res=>res.text())
    .then(html=>{
      let parser=new DOMParser();
      let doc=parser.parseFromString(html,'text/html');
      const newBody=doc.getElementById("studentsTable");
      if(newBody) document.getElementById("studentsTable").innerHTML=newBody.innerHTML;
    });
});
</script>

</body>
</html>
