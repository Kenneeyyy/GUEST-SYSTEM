<?php
session_start();
$error = "";

$adminUser = "admin";
$adminPass = "makapasasana"; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username === $adminUser && $password === $adminPass) {
        $_SESSION['admin_logged_in'] = true;
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Invalid username or password";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Lunera — Login</title>
<style>
body{margin:0;font-family:'Times New Roman',serif;background:#ad3b3b;display:flex;justify-content:center;align-items:center;height:100vh;background-image:url('login-bckgr.jpg');background-size:cover;background-repeat:no-repeat;background-position:center;}
.login-card{background:#fff;padding:40px;border-radius:15px;box-shadow:0 8px 20px rgba(0,0,0,0.1);width:320px;}
.login-card h2{text-align:center;margin-bottom:24px;color:#2d221f;}
.login-card input{width:100%;padding:12px;margin-bottom:12px;border:1px solid #e6e0dc;border-radius:8px;font-size:16px;}
.login-card button{width:100%;padding:12px;border:none;border-radius:8px;background:#2a6fa6;color:#fff;font-size:16px;cursor:pointer;}
.login-card button:hover{background:#1f5282;}
.error-msg{color:red;text-align:center;margin-bottom:12px;}
</style>
</head>
<body style="background-image: url('login-bckgr.jpg'); background-size: cover; background-repeat: no-repeat; background-position: center;"></body>
<body>
<div class="login-card">
  <h2>Admin Login</h2>
  <?php if($error): ?>
    <div class="error-msg"><?php echo $error; ?></div>
  <?php endif; ?>
  <form method="POST">
    <input type="text" name="username" placeholder="Username" required>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit">Login</button>
  </form>
</div>
</body>
</html>
