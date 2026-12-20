
<?php
require_once '../config/database.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']);
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    $password = $_POST['password'];

    if (
        empty($username) || empty($first_name) ||
        empty($last_name) || empty($email) ||
        empty($password)
    ) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters.";
    } else {
        try {
            $check = $pdo->prepare(
                "SELECT customer_id FROM customers
                 WHERE username = ? OR email = ?"
            );
            $check->execute([$username, $email]);

            if ($check->fetch()) {
                $error = "Username or email already exists.";
            } else {
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $stmt = $pdo->prepare(
                    "INSERT INTO customers
                    (username, password, first_name, last_name,
                     email, phone, shipping_address)
                    VALUES (?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $username,
                    $hashedPassword,
                    $first_name,
                    $last_name,
                    $email,
                    $phone,
                    $address
                ]);

                $success = "Registration successful!";
            }

        } catch (PDOException $e) {
            $error = "Something went wrong. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Registration</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container">
    <h2>Create Customer Account</h2>

    <?php if ($error): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <?php if ($success): ?>
        <p style="color:green;">
            <?= htmlspecialchars($success) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input type="text" name="username"
               placeholder="Username" required>

        <input type="text" name="first_name"
               placeholder="First Name" required>

        <input type="text" name="last_name"
               placeholder="Last Name" required>

        <input type="email" name="email"
               placeholder="Email" required>

        <input type="text" name="phone"
               placeholder="Phone Number">

        <input type="text" name="address"
               placeholder="Shipping Address">

        <input type="password" name="password"
               placeholder="Password (minimum 8 characters)"
               required>

        <button type="submit">Register</button>

    </form>
</div>

</body>
</html>
