
<?php
session_start();

require_once '../config/database.php';

// Make sure the customer is logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];
$message = "";
$message_type = "";

// Get the customer's current information
$stmt = $pdo->prepare("
    SELECT username, first_name, last_name, email, phone, shipping_address
    FROM customers
    WHERE customer_id = ?
");
$stmt->execute([$customer_id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

// Update profile when the form is submitted
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['shipping_address'] ?? '');

    if ($first_name === '' || $last_name === '' || $email === '') {
        $message = "Please fill in all required fields.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";
    } else {
        try {
            $update = $pdo->prepare("
                UPDATE customers
                SET first_name = ?,
                    last_name = ?,
                    email = ?,
                    phone = ?,
                    shipping_address = ?
                WHERE customer_id = ?
            ");

            $update->execute([
                $first_name,
                $last_name,
                $email,
                $phone,
                $address,
                $customer_id
            ]);

            $message = "Your profile was updated successfully!";
            $message_type = "success";

            // Refresh displayed information
            $stmt->execute([$customer_id]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $message = "This email address is already being used.";
            } else {
                $message = "Something went wrong. Please try again.";
            }
            $message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Book Haven</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container">
    <h1>My Profile</h1>
    <p>View and update your personal information.</p>

    <?php if ($message): ?>
        <p>
            <?= htmlspecialchars($message) ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="profile.php">

        <label>Username</label>
        <input
            type="text"
            value="<?= htmlspecialchars($customer['username']) ?>"
            disabled
        >

        <label>First Name *</label>
        <input
            type="text"
            name="first_name"
            value="<?= htmlspecialchars($customer['first_name']) ?>"
            required
        >

        <label>Last Name *</label>
        <input
            type="text"
            name="last_name"
            value="<?= htmlspecialchars($customer['last_name']) ?>"
            required
        >

        <label>Email *</label>
        <input
            type="email"
            name="email"
            value="<?= htmlspecialchars($customer['email']) ?>"
            required
        >

        <label>Phone</label>
        <input
            type="text"
            name="phone"
            value="<?= htmlspecialchars($customer['phone'] ?? '') ?>"
        >

        <label>Shipping Address</label>
        <textarea name="shipping_address"><?= htmlspecialchars($customer['shipping_address'] ?? '') ?></textarea>

        <button type="submit">Save Changes</button>
    </form>

    <p>
        <a href="../index.php">Back to Home</a>
    </p>
</div>

</body>
</html>
