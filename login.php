<?php
session_start();
require_once "config/db.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST["email"];
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user["password"])) {
        $_SESSION["user"] = $user;

        switch($user["role"]) {
            case "admin": header("Location: admin/dashboard.php"); break;
            case "teacher": header("Location: teacher/dashboard.php"); break;
            case "student": header("Location: student/dashboard.php"); break;
        }
        exit();
    }

    $error = "Invalid credentials.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — School System</title>
<link rel="stylesheet" href="assets/css/style.css">
<style>
/* Reset & Body */
body {
    margin:0;
    font-family: 'Inter', Arial, sans-serif;
    background: #f0f4f8; /* soft light background */
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
}

/* Login Box */
.login-box {
    background: #ffffff;
    padding: 40px 30px;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.08);
    width: 100%;
    max-width: 400px;
    text-align: center;
    transition: transform 0.3s;
}

.login-box:hover {
    transform: translateY(-4px);
}

/* Title */
.login-box h2 {
    margin-bottom: 24px;
    color: #0284c7;
    font-size: 28px;
    font-weight: 600;
}

/* Error message */
.error-msg {
    color: #ef4444;
    margin-bottom: 16px;
    font-weight: 500;
}

/* Form */
.login-box form {
    display: flex;
    flex-direction: column;
}

.login-box label {
    text-align: left;
    margin-bottom: 6px;
    font-weight: 500;
    color: #0f172a;
}

.login-box input {
    padding: 12px 14px;
    margin-bottom: 18px;
    border-radius: 12px;
    border: 1px solid #cbd5e1;
    font-size: 14px;
    outline: none;
    transition: border-color 0.3s, box-shadow 0.3s;
}

.login-box input:focus {
    border-color: #0284c7;
    box-shadow: 0 0 0 3px rgba(2,132,199,0.2);
}

/* Button */
.login-box .btn {
    padding: 12px 0;
    background: linear-gradient(90deg, #0284c7, #0ea5e9);
    color: #fff;
    font-weight: 600;
    border: none;
    border-radius: 12px;
    cursor: pointer;
    transition: background 0.3s, transform 0.2s;
}

.login-box .btn:hover {
    background: linear-gradient(90deg, #0ea5e9, #0284c7);
    transform: translateY(-2px);
}

/* Responsive */
@media (max-width: 480px){
    .login-box {
        padding: 30px 20px;
        margin: 16px;
    }
}
</style>
</head>
<body>
<div class="login-box">
    <h2>Login</h2>

    <?php if (!empty($error)): ?>
      <div class="error-msg"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <label>Email</label>
        <input type="email" name="email" placeholder="Enter your email" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Enter your password" required>

        <button class="btn" type="submit">Login</button>
    </form>
</div>

</body>
</html>
