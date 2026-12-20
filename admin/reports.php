<?php
require_once '_auth.php';

$r = $_GET['r'] ?? '';
$start = $_GET['start'] ?? date('Y-m-d', strtotime('-30 days'));
$end = $_GET['end'] ?? date('Y-m-d');
$category = $_GET['category'] ?? 'Science';
$isbn = str_replace(['-', ' '], '', trim($_GET['isbn'] ?? ''));

function run($pdo, $sql, $params = []) {
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetchAll();
}

function show_table($rows) {
    if (!$rows) { echo '<p>No results.</p>'; return; }
    echo '<table><tr>';
    foreach (array_keys($rows[0]) as $c) echo '<th>' . h(str_replace('_', ' ', $c)) . '</th>';
    echo '</tr>';
    foreach ($rows as $row) {
        echo '<tr>';
        foreach ($row as $cell) echo '<td>' . h($cell) . '</td>';
        echo '</tr>';
    }
    echo '</table>';
}

function valid_date($d) {
    $x = DateTime::createFromFormat('Y-m-d', $d);
    return $x && $x->format('Y-m-d') === $d;
}

page_start("Admin Reports");
?>

<div class="card">
  <h3>A. Total sales in a time period</h3>
  <form method="GET">
    <input type="hidden" name="r" value="a">
    From <input type="date" name="start" value="<?= h($start) ?>" required>
    To <input type="date" name="end" value="<?= h($end) ?>" required>
    <button type="submit">Run</button>
  </form>
  <?php if ($r === 'a'):
      if (!valid_date($start) || !valid_date($end) || $start > $end): ?>
        <div class="msg-err">Enter a valid date range (start must not be after end).</div>
      <?php else:
        show_table(run($pdo,
          "SELECT COALESCE(SUM(si.quantity), 0) AS total_books_sold,
                  COALESCE(SUM(si.quantity * si.unit_price), 0) AS total_price
           FROM sales s JOIN sale_items si ON si.sale_id = s.sale_id
           WHERE s.sale_date >= ? AND s.sale_date < DATE_ADD(?, INTERVAL 1 DAY)", [$start, $end]));
      endif;
  endif; ?>
</div>

<div class="card">
  <h3>B. Top 5 customers (last 3 months)</h3>
  <form method="GET"><input type="hidden" name="r" value="b"><button type="submit">Run</button></form>
  <?php if ($r === 'b') show_table(run($pdo,
      "SELECT c.customer_id, c.username, CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
              COUNT(DISTINCT s.sale_id) AS number_of_orders,
              SUM(si.quantity * si.unit_price) AS total_purchase_amount
       FROM customers c
       JOIN sales s ON s.customer_id = c.customer_id
       JOIN sale_items si ON si.sale_id = s.sale_id
       WHERE s.sale_date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
       GROUP BY c.customer_id, c.username, c.first_name, c.last_name
       ORDER BY total_purchase_amount DESC LIMIT 5")); ?>
</div>

<div class="card">
  <h3>C. Top 3 selling books in a category</h3>
  <form method="GET">
    <input type="hidden" name="r" value="c">
    <select name="category">
      <?php foreach (CATEGORIES as $c): ?>
        <option <?= $category === $c ? 'selected' : '' ?>><?= h($c) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit">Run</button>
  </form>
  <?php if ($r === 'c'):
      if (!in_array($category, CATEGORIES, true)): ?>
        <div class="msg-err">Invalid category.</div>
      <?php else:
        show_table(run($pdo,
          "SELECT b.isbn, b.title, b.category, SUM(si.quantity) AS total_copies_sold
           FROM books b JOIN sale_items si ON si.isbn = b.isbn
           WHERE b.category = ?
           GROUP BY b.isbn, b.title, b.category
           ORDER BY total_copies_sold DESC LIMIT 3", [$category]));
      endif;
  endif; ?>
</div>

<div class="card">
  <h3>D. Times a book was ordered from the publisher</h3>
  <form method="GET">
    <input type="hidden" name="r" value="d">
    ISBN <input name="isbn" value="<?= h($isbn) ?>" required>
    <button type="submit">Run</button>
  </form>
  <?php if ($r === 'd'):
      $rows = run($pdo,
        "SELECT b.isbn, b.title, COUNT(po.order_id) AS times_ordered
         FROM books b LEFT JOIN publisher_orders po ON po.isbn = b.isbn
         WHERE b.isbn = ? GROUP BY b.isbn, b.title", [$isbn]);
      if (!$rows): ?>
        <div class="msg-err">No book found with this ISBN.</div>
      <?php else: show_table($rows); endif;
  endif; ?>
</div>

<div class="card">
  <h3>E. Pending publisher orders</h3>
  <form method="GET"><input type="hidden" name="r" value="e"><button type="submit">Run</button></form>
  <?php if ($r === 'e') show_table(run($pdo,
      "SELECT po.order_id, po.isbn, b.title, po.quantity AS ordered_quantity, po.order_date
       FROM publisher_orders po JOIN books b ON b.isbn = po.isbn
       WHERE po.status = 'Pending' ORDER BY po.order_date")); ?>
</div>
<?php page_end(); ?>
