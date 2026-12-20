
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

require_once '../config/database.php';

$booksCount = $pdo->query(
    "SELECT COUNT(*) FROM books"
)->fetchColumn();

$customersCount = $pdo->query(
    "SELECT COUNT(*) FROM customers"
)->fetchColumn();

$ordersCount = $pdo->query(
    "SELECT COUNT(*) FROM publisher_orders WHERE status = 'Pending'"
)->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="container">
    <h1>Admin Dashboard</h1>

    <p>Welcome, <?= htmlspecialchars($_SESSION['admin_username']) ?>!</p>

    <h3>Dashboard Overview</h3>

    <p>Total Books: <?= $booksCount ?></p>
    <p>Total Customers: <?= $customersCount ?></p>
    <p>Pending Publisher Orders: <?= $ordersCount ?></p>

    <hr>

    <h3>Management</h3>

    <p><a href="add_book.php">Add New Book</a></p>
    <p><a href="manage_books.php">Manage Books</a></p>
    <p><a href="reports.php">View Reports</a></p>

    <p><a href="logout.php">Admin Logout</a></p>
</div>

</body>
</html>
