<?php
require_once '_auth.php';

$booksCount = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$customersCount = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$ordersCount = $pdo->query(
    "SELECT COUNT(*) FROM publisher_orders WHERE status = 'Pending'"
)->fetchColumn();

page_start("Admin Dashboard");
?>
<style>
 .stats{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin:15px 0 25px}
 .stat{background:#fff;border:1px solid #eee;border-radius:7px;padding:20px}
 .stat strong{display:block;font-size:32px;color:#315747}
 .stat span{color:#777;font-size:14px}
 .links{display:grid;grid-template-columns:repeat(2,1fr);gap:15px}
 .links a{background:#315747;color:#fff;text-decoration:none;padding:18px;border-radius:7px;font-weight:600}
 @media (max-width:600px){.stats,.links{grid-template-columns:1fr}}
</style>

<p>Welcome, <?= h($_SESSION['admin_username']) ?>!</p>

<div class="stats">
  <div class="stat"><strong><?= (int)$booksCount ?></strong><span>Total Books</span></div>
  <div class="stat"><strong><?= (int)$customersCount ?></strong><span>Total Customers</span></div>
  <div class="stat"><strong><?= (int)$ordersCount ?></strong><span>Pending Publisher Orders</span></div>
</div>

<div class="links">
  <a href="add_book.php">Add New Book</a>
  <a href="manage_books.php">Manage Books</a>
  <a href="confirm_orders.php">Confirm Publisher Orders</a>
  <a href="reports.php">View Reports</a>
</div>
<?php page_end(); ?>