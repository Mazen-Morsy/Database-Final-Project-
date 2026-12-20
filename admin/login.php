<?php
session_start();
require_once '../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare(
        "SELECT * FROM admins WHERE username = ?"
    );
    $stmt->execute([$username]);

    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {

        session_regenerate_id(true);

        $_SESSION['admin_id'] = $admin['admin_id'];
        $_SESSION['admin_username'] = $admin['username'];

        header("Location: dashboard.php");
        exit();

    } else {
        $error = "Invalid username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        body { min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-box { background: #fff; border: 1px solid #eee; border-radius: 7px; padding: 35px; width: 100%; max-width: 380px; }
        .login-box .logo { display: block; text-align: center; margin-bottom: 6px; }
        .login-box h2 { text-align: center; font-size: 18px; color: #777; font-weight: 500; margin-bottom: 22px; }
        .login-box input { width: 100%; padding: 12px; margin-bottom: 14px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; }
        .login-box button { width: 100%; padding: 12px; background: #315747; color: #fff; border: 0; border-radius: 5px; font-size: 15px; cursor: pointer; }
        .login-error { background: #fdecea; color: #b3261e; padding: 10px; border-radius: 5px; margin-bottom: 14px; font-size: 14px; }
    </style>
</head>
<body>

<div class="login-box">
    <span class="logo">Book<span>Haven.</span></span>
    <h2>Admin Login</h2>

    <?php if ($error): ?>
        <div class="login-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="username" placeholder="Admin Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
</div>

</body>
</html>