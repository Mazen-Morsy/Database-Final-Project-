<?php
require_once '_auth.php';

$booksCount = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$customersCount = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$ordersCount = $pdo->query(
    "SELECT COUNT(*) FROM publisher_orders WHERE status = 'Pending'"
)->fetchColumn();

page_start("Admin Dashboard");
?>
<p>Welcome, <?= h($_SESSION['admin_username']) ?>!</p>

<div class="stats">
  <div class="stat"><strong><?= (int)$booksCount ?></strong><span>Total Books</span></div>
  <div class="stat"><strong><?= (int)$customersCount ?></strong><span>Total Customers</span></div>
  <div class="stat"><strong><?= (int)$ordersCount ?></strong><span>Pending Publisher Orders</span></div>
</div>

<div class="dash-links">
  <a href="add_book.php">Add New Book</a>
  <a href="manage_books.php">Manage Books</a>
  <a href="confirm_orders.php">Confirm Publisher Orders</a>
  <a href="reports.php">View Reports</a>
</div>
<?php page_end(); ?>