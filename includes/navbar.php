<?php
if(!isset($_SESSION)) session_start();
?>
<nav class="navbar">
    <div class="nav-left">
        <a href="/attendance-system/index.php">Attendance System</a>
    </div>
    <div class="nav-right">
        <?php if(isset($_SESSION['role'])): ?>
            <span>Hi, <?= htmlspecialchars($_SESSION['full_name']) ?></span>
            <a href="/attendance-system/logout.php">Logout</a>
        <?php else: ?>
            <a href="/attendance-system/index.php">Login</a>
        <?php endif; ?>
    </div>
</nav>
