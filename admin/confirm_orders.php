<?php
require_once '_auth.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_var($_POST['order_id'] ?? '', FILTER_VALIDATE_INT);
    if ($id === false) {
        $err = "Invalid order.";
    } else {
        // hena el "confirm_publisher_order" trigger hwa eli by add el quantity lel book's stock
        $stmt = $pdo->prepare("UPDATE publisher_orders SET status = 'Confirmed' WHERE order_id = ? AND status = 'Pending'");
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 1) {
            $msg = "Order #$id confirmed and the stock was updated.";
        } else {
            $err = "Order #$id was not found or is already confirmed.";
        }
    }
}

$orders = $pdo->query(
    "SELECT po.order_id, po.isbn, b.title, po.quantity, po.order_date, b.quantity AS stock
     FROM publisher_orders po JOIN books b ON b.isbn = po.isbn
     WHERE po.status = 'Pending' ORDER BY po.order_date"
)->fetchAll();

page_start("Pending Publisher Orders");
?>
<?php if ($msg): ?><div class="msg-ok"><?= h($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg-err"><?= h($err) ?></div><?php endif; ?>

<?php if (!$orders): ?>
  <p>There are no pending orders.</p>
<?php else: ?>
<table>
  <tr><th>Order ID</th><th>ISBN</th><th>Title</th><th>Ordered qty</th><th>Current stock</th><th>Order date</th><th></th></tr>
  <?php foreach ($orders as $o): ?>
  <tr>
    <td><?= (int)$o['order_id'] ?></td>
    <td><?= h($o['isbn']) ?></td>
    <td><?= h($o['title']) ?></td>
    <td><?= (int)$o['quantity'] ?></td>
    <td><?= (int)$o['stock'] ?></td>
    <td><?= h($o['order_date']) ?></td>
    <td>
      <form method="POST" onsubmit="return confirm('Confirm that this order was received?');">
        <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
        <button type="submit">Confirm</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
</table>
<?php endif; ?>
<?php page_end(); ?>
