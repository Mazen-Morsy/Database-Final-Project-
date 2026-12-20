
<?php

require_once 'config/database.php';

echo "<h1>Bookstore Database Connection</h1>";

echo "<p>Successfully connected to MySQL!</p>";

$stmt = $pdo->query("SELECT COUNT(*) FROM books");

$totalBooks = $stmt->fetchColumn();

echo "<p>Total books in database: $totalBooks</p>";

?>
