<?php
// Shared by every admin page: session check, DB connection, layout helpers.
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
<link rel="stylesheet" href="../assets/css/style.css">
<style>
 .container{padding:25px 0}
 .admin-nav{display:flex;gap:18px;flex-wrap:wrap;margin-bottom:20px;padding-bottom:12px;border-bottom:1px solid #ddd}
 .admin-nav a{color:#315747;text-decoration:none;font-weight:600}
 table{width:100%;border-collapse:collapse;background:#fff;margin:12px 0}
 th,td{padding:8px 10px;border:1px solid #e3e3e3;text-align:left;font-size:14px;vertical-align:top}
 th{background:#edf2ee}
 label{display:block;margin-top:10px;font-size:14px}
 input,select{padding:8px;border:1px solid #ccc;border-radius:5px;margin:4px 6px 4px 0}
 button{background:#315747;color:#fff;border:0;padding:9px 16px;border-radius:5px;cursor:pointer}
 .msg-ok{background:#e6f4ea;color:#1e6b3a;padding:10px;border-radius:5px;margin:10px 0}
 .msg-err{background:#fdecea;color:#b3261e;padding:10px;border-radius:5px;margin:10px 0}
 .card{background:#fff;border:1px solid #eee;border-radius:7px;padding:18px;margin-bottom:18px}
 h1{margin-bottom:15px} h3{margin-bottom:8px}
</style>
</head>
<body>
<div class="container">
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
