<?php
require_once '_auth.php';

$msg = '';
$err = '';
$q = trim($_GET['q'] ?? '');

function pending_count($pdo, $isbn) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM publisher_orders WHERE isbn = ? AND status = 'Pending'");
    $s->execute([$isbn]);
    return (int)$s->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isbn  = $_POST['isbn'] ?? '';
    $qty   = filter_var($_POST['quantity'] ?? '', FILTER_VALIDATE_INT);
    $sold  = ($_POST['sold'] ?? '') === '' ? 0 : filter_var($_POST['sold'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
    $price = $_POST['price'] ?? '';
    $thr   = filter_var($_POST['threshold'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

    if ($sold === false || $thr === false || !is_numeric($price) || $price <= 0 || ($sold == 0 && $qty === false)) {
        $err = "Invalid input: price must be above 0, threshold and copies sold must be 0 or more, and quantity must be a number.";
    } else {
        try {
            $before = pending_count($pdo, $isbn);
            // "Copies sold" lowers the stock; otherwise the quantity is set directly.
            $expr  = $sold > 0 ? 'quantity - ?' : '?';
            $param = $sold > 0 ? $sold : $qty;
            $stmt = $pdo->prepare("UPDATE books SET quantity = $expr, price = ?, threshold = ? WHERE isbn = ?");
            $stmt->execute([$param, $price, $thr, $isbn]);
            $msg = "Book $isbn updated.";
            if (pending_count($pdo, $isbn) > $before) {
                $msg .= " Stock fell below the threshold, so a replenishment order for 10 copies was created automatically.";
            }
        } catch (PDOException $e) {
            // SQLSTATE 45000 comes from the prevent_negative_stock trigger
            $err = ($e->errorInfo[0] ?? '') === '45000' ? $e->errorInfo[2] : "Update failed: " . $e->getMessage();
        }
    }
}

$like = '%' . $q . '%';
$stmt = $pdo->prepare(
    "SELECT b.isbn, b.title, p.name AS publisher, b.category, b.price, b.quantity, b.threshold,
            COALESCE((SELECT GROUP_CONCAT(a.author_name ORDER BY a.author_name SEPARATOR ', ')
                      FROM book_authors a WHERE a.isbn = b.isbn), 'Not specified') AS authors
     FROM books b JOIN publishers p ON p.publisher_id = b.publisher_id
     WHERE b.isbn LIKE ? OR b.title LIKE ? OR b.category LIKE ? OR p.name LIKE ?
        OR EXISTS (SELECT 1 FROM book_authors ba WHERE ba.isbn = b.isbn AND ba.author_name LIKE ?)
     ORDER BY b.title LIMIT 50"
);
$stmt->execute(array_fill(0, 5, $like));
$books = $stmt->fetchAll();

page_start("Manage Books");
?>
<?php if ($msg): ?><div class="msg-ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg-err"><?= h($err) ?></div><?php endif; ?>

<form method="GET" class="card">
  <input name="q" size="40" placeholder="Search by ISBN, title, category, author or publisher" value="<?= h($q) ?>">
  <button type="submit">Search</button>
</form>

<?php if (!$books): ?>
  <p>No books found.</p>
<?php else: ?>
<table>
  <tr><th>Book</th><th>Stock</th><th>Update</th></tr>
  <?php foreach ($books as $b): ?>
  <tr>
    <td><strong><?= h($b['title']) ?></strong><br>ISBN: <?= h($b['isbn']) ?><br>
        <?= h($b['authors']) ?><br><?= h($b['publisher']) ?> &middot; <?= h($b['category']) ?></td>
    <td><?= (int)$b['quantity'] ?> in stock<br>threshold <?= (int)$b['threshold'] ?></td>
    <td>
      <form method="POST" action="manage_books.php?q=<?= urlencode($q) ?>">
        <input type="hidden" name="isbn" value="<?= h($b['isbn']) ?>">
        Quantity <input type="number" name="quantity" value="<?= (int)$b['quantity'] ?>" style="width:80px">
        Copies sold <input type="number" name="sold" min="0" placeholder="0" style="width:70px"><br>
        Price <input type="number" step="0.01" name="price" value="<?= h($b['price']) ?>" style="width:90px">
        Threshold <input type="number" name="threshold" min="0" value="<?= (int)$b['threshold'] ?>" style="width:70px">
        <button type="submit">Save</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<p style="font-size:13px;color:#777">If "Copies sold" is filled in, it is subtracted from the current stock; otherwise the quantity field is used.</p>
<?php endif; ?>
<?php page_end(); ?>
