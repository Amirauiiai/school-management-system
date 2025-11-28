<?php
$role = $_SESSION['role'] ?? '';
?>
<nav class="sidebar">
    <div class="sidebar-header">
        <h2>Teacher Panel</h2>
        <span class="sidebar-toggle">&#9776;</span>
    </div>
    <ul class="sidebar-menu">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="sessions.php">Sessions</a></li>
        <li><a href="report.php">Reports</a></li>
        <li><a href="../logout.php">Logout</a></li>
    </ul>
</nav>
