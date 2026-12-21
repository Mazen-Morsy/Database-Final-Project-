
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? '';

    // Add book
    if ($action === 'add') {
        $isbn = trim($_POST['isbn'] ?? '');
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));

        $stmt = $pdo->prepare(
            "SELECT quantity FROM books WHERE isbn = ?"
        );
        $stmt->execute([$isbn]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($book && $book['quantity'] > 0) {
            $current = $_SESSION['cart'][$isbn] ?? 0;
            $newQuantity = $current + $quantity;

            if ($newQuantity <= $book['quantity']) {
                $_SESSION['cart'][$isbn] = $newQuantity;
                $_SESSION['cart_message'] = "Book added to cart!";
            } else {
                $_SESSION['cart_message'] = "Not enough stock available.";
            }
        } else {
            $_SESSION['cart_message'] = "This book is currently unavailable.";
        }
    }

    // Update quantity
    if ($action === 'update') {
        $isbn = $_POST['isbn'] ?? '';
        $quantity = (int)($_POST['quantity'] ?? 1);

        $stmt = $pdo->prepare(
            "SELECT quantity FROM books WHERE isbn = ?"
        );
        $stmt->execute([$isbn]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($book && $quantity > 0 && $quantity <= $book['quantity']) {
            $_SESSION['cart'][$isbn] = $quantity;
        } else {
            $_SESSION['cart_message'] = "Invalid quantity or insufficient stock.";
        }
    }

    // Remove book
    if ($action === 'remove') {
        $isbn = $_POST['isbn'] ?? '';
        unset($_SESSION['cart'][$isbn]);
    }

    header("Location: cart.php");
    exit;
}

// Get cart books from database
$books = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $isbns = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($isbns), '?'));

    $stmt = $pdo->prepare(
        "SELECT isbn, title, price, quantity
         FROM books
         WHERE isbn IN ($placeholders)"
    );
    $stmt->execute($isbns);
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$pageTitle = "My Cart | Book Haven";
require_once '../includes/header.php';
?>

<style>
.cart-container {
    max-width: 1000px;
    margin: 50px auto;
    padding: 20px;
}

.cart-container h1 {
    font-family: Georgia, serif;
    margin-bottom: 25px;
}

.cart-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 20px;
    margin-bottom: 15px;
    background: white;
    border: 1px solid #eee;
    border-radius: 10px;
}

.cart-item h3 {
    margin: 0 0 8px;
}

.cart-item form {
    display: flex;
    align-items: center;
    gap: 10px;
}

.cart-item input {
    width: 65px;
    padding: 8px;
}

.cart-item button,
.checkout-btn {
    background: #315b4d;
    color: white;
    border: none;
    padding: 10px 16px;
    border-radius: 6px;
    cursor: pointer;
}

.remove-btn {
    background: #a33b3b !important;
}

.cart-total {
    text-align: right;
    margin-top: 25px;
    font-size: 22px;
    font-weight: bold;
}

.empty-cart {
    padding: 40px;
    text-align: center;
    background: white;
    border-radius: 10px;
}

.cart-message {
    background: #edf5ef;
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 6px;
}
</style>

<div class="cart-container">

    <h1>My Shopping Cart</h1>

    <?php if (!empty($_SESSION['cart_message'])): ?>
        <p class="cart-message">
            <?= htmlspecialchars($_SESSION['cart_message']) ?>
        </p>
        <?php unset($_SESSION['cart_message']); ?>
    <?php endif; ?>

    <?php if (empty($books)): ?>

        <div class="empty-cart">
            <h2>Your cart is empty</h2>
            <p>Find a book you'd love to read!</p>
            <a href="search.php">Browse Books</a>
        </div>

    <?php else: ?>

        <?php foreach ($books as $book): ?>

            <?php
            $isbn = $book['isbn'];
            $cartQuantity = $_SESSION['cart'][$isbn] ?? 0;
            $subtotal = $book['price'] * $cartQuantity;
            $total += $subtotal;
            ?>

            <div class="cart-item">

                <div>
                    <h3><?= htmlspecialchars($book['title']) ?></h3>
                    <p>Price: <?= number_format($book['price'], 2) ?> EGP</p>
                    <p>Available stock: <?= (int)$book['quantity'] ?></p>
                    <p>Subtotal: <?= number_format($subtotal, 2) ?> EGP</p>
                </div>

                <div>
                    <form method="POST">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="isbn"
                               value="<?= htmlspecialchars($isbn) ?>">

                        <input type="number" name="quantity"
                               value="<?= $cartQuantity ?>"
                               min="1"
                               max="<?= (int)$book['quantity'] ?>">

                        <button type="submit">Update</button>
                    </form>

                    <form method="POST" style="margin-top:10px;">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="isbn"
                               value="<?= htmlspecialchars($isbn) ?>">

                        <button type="submit" class="remove-btn">
                            Remove
                        </button>
                    </form>
                </div>

            </div>

        <?php endforeach; ?>

        <div class="cart-total">
            Total: <?= number_format($total, 2) ?> EGP
        </div>
        <div style="text-align: right; margin-top: 20px;">
    <a href="checkout.php"
       style="background: #315b4d;
              color: white;
              padding: 12px 22px;
              border-radius: 7px;
              text-decoration: none;
              display: inline-block;">
        Proceed to Checkout
    </a>
</div>

        <p style="text-align:right; margin-top:20px;">
            <a href="search.php">Continue Shopping</a>
        </p>

    <?php endif; ?>

</div>

<?php require_once '../includes/footer.php'; ?>
