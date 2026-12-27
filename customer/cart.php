<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php'; // this loads the database connection into $pdo

// Only logged-in customers can use the cart.
if (!isset($_SESSION['customer_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

$customerId = (int) $_SESSION['customer_id'];

// Get the customer's cart. Create it if it does not exist yet.
$stmt = $pdo->prepare("SELECT cart_id FROM carts WHERE customer_id = ?");
$stmt->execute([$customerId]);
$cartId = $stmt->fetchColumn();

if (!$cartId) {
    $stmt = $pdo->prepare("INSERT INTO carts (customer_id) VALUES (?)");
    $stmt->execute([$customerId]);
    $cartId = (int) $pdo->lastInsertId();
} else {
    $cartId = (int) $cartId;
}

// Handle cart actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $isbn = trim($_POST['isbn'] ?? '');

    // Add a book to the database cart.
    if ($action === 'add') {
        $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);

        $stmt = $pdo->prepare("SELECT quantity FROM books WHERE isbn = ?");
        $stmt->execute([$isbn]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$book || $quantity === false || $quantity < 1) {
            $_SESSION['cart_message'] = "Please choose a valid book and quantity.";
        } else {
            $stmt = $pdo->prepare(
                "SELECT quantity FROM cart_items WHERE cart_id = ? AND isbn = ?"
            );
            $stmt->execute([$cartId, $isbn]);
            $currentQuantity = (int) ($stmt->fetchColumn() ?: 0);
            $newQuantity = $currentQuantity + $quantity;

            if ($newQuantity <= (int) $book['quantity']) {
                $stmt = $pdo->prepare(
                    "INSERT INTO cart_items (cart_id, isbn, quantity)
                     VALUES (?, ?, ?)
                     ON DUPLICATE KEY UPDATE quantity = VALUES(quantity)"
                );
                $stmt->execute([$cartId, $isbn, $newQuantity]);
                $_SESSION['cart_message'] = "Book added to cart!";
            } else {
                $_SESSION['cart_message'] = "Not enough stock available.";
            }
        }
    }

    // Update the quantity of a book already in the cart.
    elseif ($action === 'update') {
        $quantity = filter_var($_POST['quantity'] ?? 0, FILTER_VALIDATE_INT);

        $stmt = $pdo->prepare("SELECT quantity FROM books WHERE isbn = ?");
        $stmt->execute([$isbn]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$book || $quantity === false || $quantity < 1 || $quantity > (int) $book['quantity']) {
            $_SESSION['cart_message'] = "Invalid quantity or insufficient stock.";
        } else {
            $stmt = $pdo->prepare(
                "UPDATE cart_items
                 SET quantity = ?
                 WHERE cart_id = ? AND isbn = ?"
            );
            $stmt->execute([$quantity, $cartId, $isbn]);

            if ($stmt->rowCount() > 0) {
                $_SESSION['cart_message'] = "Cart updated successfully!";
            } else {
                $_SESSION['cart_message'] = "This book is not in your cart.";
            }
        }
    }

    // Remove a book from the database cart.
    elseif ($action === 'remove') {
        $stmt = $pdo->prepare(
            "DELETE FROM cart_items WHERE cart_id = ? AND isbn = ?"
        );
        $stmt->execute([$cartId, $isbn]);
        $_SESSION['cart_message'] = "Book removed from cart.";
    }

    header("Location: cart.php");
    exit;
}

// Read cart items from MySQL and calculate subtotals and total.
$stmt = $pdo->prepare(
    "SELECT b.isbn, b.title, b.price,
            b.quantity AS available_stock,
            ci.quantity AS cart_quantity,
            (b.price * ci.quantity) AS subtotal
     FROM cart_items ci
     JOIN books b ON b.isbn = ci.isbn
     WHERE ci.cart_id = ?
     ORDER BY b.title"
);
$stmt->execute([$cartId]);
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total = 0;
foreach ($books as $book) {
    $total += (float) $book['subtotal'];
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
            <div class="cart-item">
                <div>
                    <h3><?= htmlspecialchars($book['title']) ?></h3>
                    <p>Price: <?= number_format((float) $book['price'], 2) ?> EGP</p>
                    <p>Available stock: <?= (int) $book['available_stock'] ?></p>
                    <p>Subtotal: <?= number_format((float) $book['subtotal'], 2) ?> EGP</p>
                </div>

                <div>
                    <form method="POST">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="isbn" value="<?= htmlspecialchars($book['isbn']) ?>">
                        <input type="number" name="quantity"
                               value="<?= (int) $book['cart_quantity'] ?>"
                               min="1" max="<?= (int) $book['available_stock'] ?>" required>
                        <button type="submit">Update</button>
                    </form>

                    <form method="POST" style="margin-top:10px;">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="isbn" value="<?= htmlspecialchars($book['isbn']) ?>">
                        <button type="submit" class="remove-btn">Remove</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="cart-total">
            Total: <?= number_format($total, 2) ?> EGP
        </div>

        <div style="text-align: right; margin-top: 20px;">
            <a href="checkout.php"
               class="checkout-btn"
               style="text-decoration:none; display:inline-block;">
                Proceed to Checkout
            </a>
        </div>

        <p style="text-align:right; margin-top:20px;">
            <a href="search.php">Continue Shopping</a>
        </p>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
