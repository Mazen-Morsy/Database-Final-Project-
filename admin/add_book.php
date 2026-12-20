<?php
require_once '_auth.php';

$errors = [];
$ok = '';
$publishers = $pdo->query("SELECT publisher_id, name FROM publishers ORDER BY name")->fetchAll();
$v = ['isbn' => '', 'title' => '', 'authors' => '', 'publisher_id' => '', 'pub_year' => '',
      'price' => '', 'category' => '', 'quantity' => '0', 'threshold' => '5'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) {
        $v[$k] = trim($_POST[$k] ?? '');
    }

    $isbn = str_replace(['-', ' '], '', $v['isbn']);
    if (!preg_match('/^\d{10}(\d{3})?$/', $isbn)) {
        $errors[] = "ISBN must be 10 or 13 digits.";
    }
    if ($v['title'] === '' || mb_strlen($v['title']) > 200) {
        $errors[] = "Title is required (max 200 characters).";
    }
    $authors = array_values(array_unique(array_filter(array_map('trim', explode(',', $v['authors'])))));
    if (!$authors) {
        $errors[] = "Enter at least one author (separate several with commas).";
    }
    foreach ($authors as $a) {
        if (mb_strlen($a) > 100) { $errors[] = "Author name too long: " . $a; }
    }
    $stmt = $pdo->prepare("SELECT 1 FROM publishers WHERE publisher_id = ?");
    $stmt->execute([$v['publisher_id']]);
    if (!$stmt->fetchColumn()) {
        $errors[] = "Choose a valid publisher.";
    }
    if (filter_var($v['pub_year'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1000, 'max_range' => 2100]]) === false) {
        $errors[] = "Publication year must be between 1000 and 2100.";
    }
    if (!is_numeric($v['price']) || $v['price'] <= 0 || $v['price'] > 999999.99) {
        $errors[] = "Price must be greater than 0.";
    }
    if (!in_array($v['category'], CATEGORIES, true)) {
        $errors[] = "Choose a valid category.";
    }
    if (filter_var($v['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
        $errors[] = "Quantity must be 0 or more.";
    }
    if (filter_var($v['threshold'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
        $errors[] = "Threshold must be 0 or more.";
    }
    if (!$errors) {
        $stmt = $pdo->prepare("SELECT 1 FROM books WHERE isbn = ?");
        $stmt->execute([$isbn]);
        if ($stmt->fetchColumn()) {
            $errors[] = "A book with this ISBN already exists.";
        }
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare(
                "INSERT INTO books (isbn, title, publisher_id, pub_year, price, category, quantity, threshold)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            )->execute([$isbn, $v['title'], $v['publisher_id'], $v['pub_year'], $v['price'],
                        $v['category'], $v['quantity'], $v['threshold']]);
            $ins = $pdo->prepare("INSERT INTO book_authors (isbn, author_name) VALUES (?, ?)");
            foreach ($authors as $a) {
                $ins->execute([$isbn, $a]);
            }
            $pdo->commit();
            $ok = "Book \"" . $v['title'] . "\" was added successfully.";
            $v = ['isbn' => '', 'title' => '', 'authors' => '', 'publisher_id' => '', 'pub_year' => '',
                  'price' => '', 'category' => '', 'quantity' => '0', 'threshold' => '5'];
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Could not add the book: " . $e->getMessage();
        }
    }
}

page_start("Add New Book");
?>
<?php if ($ok): ?><div class="msg-ok"><?= h($ok) ?></div><?php endif; ?>
<?php foreach ($errors as $e): ?><div class="msg-err"><?= h($e) ?></div><?php endforeach; ?>

<form method="POST" class="card">
  <label>ISBN <input name="isbn" value="<?= h($v['isbn']) ?>" required></label>
  <label>Title <input name="title" size="40" value="<?= h($v['title']) ?>" required></label>
  <label>Authors (comma-separated) <input name="authors" size="40" value="<?= h($v['authors']) ?>" required></label>
  <label>Publisher
    <select name="publisher_id" required>
      <option value="">-- choose --</option>
      <?php foreach ($publishers as $p): ?>
        <option value="<?= $p['publisher_id'] ?>" <?= $v['publisher_id'] == $p['publisher_id'] ? 'selected' : '' ?>><?= h($p['name']) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Publication year <input type="number" name="pub_year" value="<?= h($v['pub_year']) ?>" required></label>
  <label>Price <input type="number" step="0.01" name="price" value="<?= h($v['price']) ?>" required></label>
  <label>Category
    <select name="category" required>
      <option value="">-- choose --</option>
      <?php foreach (CATEGORIES as $c): ?>
        <option <?= $v['category'] === $c ? 'selected' : '' ?>><?= h($c) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <label>Quantity in stock <input type="number" name="quantity" value="<?= h($v['quantity']) ?>" required></label>
  <label>Threshold (minimum stock) <input type="number" name="threshold" value="<?= h($v['threshold']) ?>" required></label>
  <br><button type="submit">Add Book</button>
</form>
<?php page_end(); ?>
