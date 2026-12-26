<?php

// 5alebalak el file da shared by every admin page: session check, DB connection, layout helpers
session_start();
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
require_once '../config/database.php';

const CATEGORIES = ['Science', 'Art', 'Religion', 'History', 'Geography'];

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function page_start($title) { ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= h($title) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="container admin-page">
<div class="admin-nav">
  <a href="dashboard.php">Dashboard</a>
  <a href="add_book.php">Add Book</a>
  <a href="manage_books.php">Manage Books</a>
  <a href="confirm_orders.php">Publisher Orders</a>
  <a href="reports.php">Reports</a>
  <a href="logout.php">Logout</a>
</div>
<h1><?= h($title) ?></h1>
<?php }

function page_end() { echo "</div></body></html>"; }