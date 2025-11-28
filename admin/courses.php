<?php
session_start();
require_once "../config/db.php";

// Admin name for welcome
$adminName = $_SESSION['user']['full_name'] ?? 'Admin';

// ------------------ Add Course ------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['course_name']) && !isset($_POST['edit_id'])) {
    $course_name = trim($_POST['course_name']);
    $teacher_id = $_POST['teacher_id'] ?: null;

    // Check duplicate
    $check = $conn->prepare("SELECT id FROM courses WHERE course_name=?");
    $check->execute([$course_name]);
    if($check->rowCount()>0){
        $_SESSION['msg_type'] = 'error';
        $_SESSION['msg_text'] = "A course with this name already exists.";
    } else {
        $stmt = $conn->prepare("INSERT INTO courses (course_name, teacher_id) VALUES (?,?)");
        $stmt->execute([$course_name,$teacher_id]);
        $_SESSION['msg_type'] = 'success';
        $_SESSION['msg_text'] = "Course added successfully!";
    }
    header("Location: courses.php");
    exit;
}

// ------------------ Edit Course ------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_id'])) {
    $id = (int)$_POST['edit_id'];
    $course_name = trim($_POST['course_name']);
    $teacher_id = $_POST['teacher_id'] ?: null;

    $stmt = $conn->prepare("UPDATE courses SET course_name=?, teacher_id=? WHERE id=?");
    $stmt->execute([$course_name,$teacher_id,$id]);
    $_SESSION['msg_type'] = 'success';
    $_SESSION['msg_text'] = "Course updated successfully!";
    header("Location: courses.php");
    exit;
}

// ------------------ Delete Course ------------------
if(isset($_GET['delete_id'])){
    $id = (int)$_GET['delete_id'];
    $stmt = $conn->prepare("DELETE FROM courses WHERE id=?");
    $stmt->execute([$id]);
    $_SESSION['msg_type'] = 'success';
    $_SESSION['msg_text'] = "Course deleted successfully!";
    header("Location: courses.php");
    exit;
}

// ------------------ Fetch Teachers ------------------
$teachers_stmt = $conn->prepare("SELECT id, full_name FROM users WHERE role='teacher' ORDER BY full_name");
$teachers_stmt->execute();
$teachers = $teachers_stmt->fetchAll(PDO::FETCH_ASSOC);

// ------------------ Fetch Courses ------------------
$search = $_GET['search'] ?? '';
if($search){
    $q = "%$search%";
    $stmt = $conn->prepare("
        SELECT c.id, c.course_name, c.teacher_id, u.full_name AS teacher_name
        FROM courses c
        LEFT JOIN users u ON c.teacher_id = u.id
        WHERE c.course_name LIKE ? OR u.full_name LIKE ?
        ORDER BY c.course_name
    ");
    $stmt->execute([$q,$q]);
}else{
    $stmt = $conn->query("
        SELECT c.id, c.course_name, c.teacher_id, u.full_name AS teacher_name
        FROM courses c
        LEFT JOIN users u ON c.teacher_id = u.id
        ORDER BY c.course_name
    ");
}
$courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ------------------ Export ------------------
if(isset($_GET['export'])){
    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=courses.xls");
    echo "ID\tCourse Name\tTeacher ID\tTeacher Name\n";
    foreach($courses as $c){
        $name = str_replace(["\r","\n","\t"],' ',$c['course_name']);
        $tname = $c['teacher_name'] ?? '';
        $tname = str_replace(["\r","\n","\t"],' ',$tname);
        $tid = $c['teacher_id'] ?? '';
        echo "{$c['id']}\t{$name}\t{$tid}\t{$tname}\n";
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin — Courses</title>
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
.modal-content input, .modal-content select{width:100%;padding:10px;margin-top:6px;border-radius:8px;border:1px solid #cbd5e1;}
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
        <a href="students.php">Students</a>
        <a href="teachers.php">Teachers</a>
        <a class="active" href="courses.php">Courses</a>
        <a href="sessions.php">Sessions</a>
        <a href="../logout.php">Logout</a>
    </div>
</aside>

<div class="main">
<h2 style="text-align:center;margin-top:20px;margin-bottom:24px;">Courses</h2>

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

<input type="text" id="searchInput" placeholder="Search courses or teacher name..." />

<div class="block add-card" onclick="openAddModal()">
<h3>➕ Add Course</h3>
<p>Click to add a new course and assign a teacher</p>
</div>

<div style="overflow-x:auto;">
<table class="modern-table" id="coursesTable">
<thead>
<tr>
<th>ID</th>
<th>Course Name</th>
<th>Assigned Teacher</th>
<th>Actions</th>
</tr>
</thead>
<tbody>
<?php foreach($courses as $c): ?>
<tr>
<td><?= $c['id'] ?></td>
<td><?= htmlspecialchars($c['course_name']) ?></td>
<td><?= $c['teacher_name'] ?? '— Unassigned —' ?><?= $c['teacher_id'] ? " (ID: {$c['teacher_id']})":"" ?></td>
<td>
<button class="btn-action btn-edit" onclick="openEditModal(<?= $c['id'] ?>,'<?= addslashes($c['course_name']) ?>',<?= $c['teacher_id'] ?? 'null' ?>)">Edit</button>
<a href="courses.php?delete_id=<?= $c['id'] ?>" onclick="return confirm('Delete this course?');"><button class="btn-action btn-delete">Delete</button></a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<div style="text-align:center;margin-top:20px;margin-bottom:40px;">
<button id="exportBtn" onclick="window.location='courses.php?export=1'">Export to Excel</button>
</div>
</div>

<!-- Add Modal -->
<div id="addModal" class="modal">
<div class="modal-content">
<span class="close" onclick="closeAddModal()">&times;</span>
<h3>Add Course</h3>
<form method="POST">
<input type="text" name="course_name" placeholder="Course Name" required>
<label>Assign Teacher (optional)</label>
<select name="teacher_id">
<option value="">— Select teacher —</option>
<?php foreach($teachers as $t): ?>
<option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['full_name']) ?></option>
<?php endforeach; ?>
</select>
<button type="submit" class="btn-add">Add Course</button>
</form>
</div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
<div class="modal-content">
<span class="close" onclick="closeEditModal()">&times;</span>
<h3>Edit Course</h3>
<form method="POST">
<input type="hidden" name="edit_id" id="edit_id">
<input type="text" name="course_name" id="edit_course_name" placeholder="Course Name" required>
<label>Assign Teacher (optional)</label>
<select name="teacher_id" id="edit_teacher_id">
<option value="">— Select teacher —</option>
<?php foreach($teachers as $t): ?>
<option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['full_name']) ?></option>
<?php endforeach; ?>
</select>
<button type="submit" class="btn-edit">Save Changes</button>
</form>
</div>
</div>

<script>
// Mobile Sidebar
document.querySelector('.menu-toggle').addEventListener('click', function(){
  document.querySelector('.sidebar').classList.toggle('active');
});

// Modals
function openAddModal(){document.getElementById("addModal").style.display="flex";}
function closeAddModal(){document.getElementById("addModal").style.display="none";}
function openEditModal(id,name,teacherId){
  document.getElementById("edit_id").value=id;
  document.getElementById("edit_course_name").value=name;
  document.getElementById("edit_teacher_id").value=teacherId??'';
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
  fetch('courses.php?search='+encodeURIComponent(query))
    .then(res=>res.text())
    .then(html=>{
      let parser=new DOMParser();
      let doc=parser.parseFromString(html,'text/html');
      const newBody=doc.getElementById("coursesTable");
      if(newBody) document.getElementById("coursesTable").innerHTML=newBody.innerHTML;
    });
});
</script>

</body>
</html>
