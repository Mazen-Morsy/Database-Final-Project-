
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

    <title>Admin Login | Book Haven</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .admin-login-section {
            min-height: 85vh;
            background: #f5f2ea;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 50px 20px;
        }

        .admin-login-card {
            background: #ffffff;
            width: 100%;
            max-width: 530px;
            padding: 50px 45px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.06);
        }

        .admin-login-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .admin-icon {
            font-size: 38px;
            margin-bottom: 15px;
        }

        .admin-login-header h1 {
            font-size: 36px;
            color: #263e50;
            margin-bottom: 12px;
        }

        .admin-login-header p {
            color: #888;
            font-size: 17px;
        }

        .admin-login-form label {
            display: block;
            font-weight: 600;
            margin-bottom: 10px;
            color: #333;
        }

        .admin-login-form input {
            width: 100%;
            padding: 16px;
            border: 1px solid #ddd;
            border-radius: 11px;
            font-size: 16px;
            margin-bottom: 22px;
            box-sizing: border-box;
            outline: none;
        }

        .admin-login-form input:focus {
            border-color: #315f4c;
        }

        .admin-login-button {
            width: 100%;
            padding: 17px;
            border: none;
            border-radius: 10px;
            background: #263e50;
            color: white;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }

        .admin-login-button:hover {
            background: #1c3040;
        }

        .admin-error {
            background: #fff0f0;
            color: #c0392b;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 22px;
            text-align: center;
        }

        .admin-login-footer {
            text-align: center;
            margin-top: 28px;
        }

        .admin-login-footer a {
            color: #263e50;
            text-decoration: none;
            font-weight: 600;
        }

        .admin-login-footer a:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            .admin-login-card {
                padding: 35px 25px;
            }

            .admin-login-header h1 {
                font-size: 29px;
            }
        }
    </style>
</head>

<body>

<?php include '../includes/header.php'; ?>

<main class="admin-login-section">

    <div class="admin-login-card">

        <div class="admin-login-header">

            <div class="admin-icon">⚙️</div>

            <h1>Welcome, Admin!</h1>

            <p>Sign in to manage your Book Haven store.</p>

        </div>

        <?php if ($error): ?>
            <div class="admin-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="admin-login-form">

            <label for="username">Admin Username</label>

            <input
                type="text"
                id="username"
                name="username"
                placeholder="Enter your username"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button type="submit" class="admin-login-button">
                Login to Admin Dashboard
            </button>

        </form>

        <div class="admin-login-footer">
            <a href="../choose_role.php">← Back to account selection</a>
        </div>

    </div>

</main>

</body>
</html>
