
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Customer must be logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

$customerId = $_SESSION['customer_id'];
$message = '';
$success = false;
$orderId = null;

// Get customer information
$stmt = $pdo->prepare("
    SELECT first_name, last_name, email, phone, shipping_address
    FROM customers
    WHERE customer_id = ?
");
$stmt->execute([$customerId]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$customer) {
    session_unset();
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

// Handle successful order redirect
if (isset($_GET['success'], $_GET['order_id'])) {
    $success = true;
    $orderId = (int)$_GET['order_id'];
}

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Place order
if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['place_order'])) {

    if (empty($_SESSION['cart'])) {
        $message = "Your cart is empty.";
    } elseif (empty(trim($customer['shipping_address'] ?? ''))) {
        $message = "Please add a shipping address to your profile first.";
    } else {
        try {
            $pdo->beginTransaction();

            // Lock and check every book before purchasing
            $cartBooks = [];
            $total = 0;

            foreach ($_SESSION['cart'] as $isbn => $cartQuantity) {
                $cartQuantity = (int)$cartQuantity;

                if ($cartQuantity < 1) {
                    throw new Exception("Invalid book quantity.");
                }

                $stmt = $pdo->prepare("
                    SELECT isbn, title, price, quantity
                    FROM books
                    WHERE isbn = ?
                    FOR UPDATE
                ");
                $stmt->execute([$isbn]);
                $book = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$book) {
                    throw new Exception("A book in your cart no longer exists.");
                }

                if ($book['quantity'] < $cartQuantity) {
                    throw new Exception(
                        "Not enough stock for: " . $book['title']
                    );
                }

                $cartBooks[] = [
                    'isbn' => $book['isbn'],
                    'quantity' => $cartQuantity,
                    'price' => $book['price']
                ];

                $total += $book['price'] * $cartQuantity;
            }

            // Create sale record
            $stmt = $pdo->prepare("
                INSERT INTO sales (customer_id)
                VALUES (?)
            ");
            $stmt->execute([$customerId]);

            $newOrderId = $pdo->lastInsertId();

            // Insert sale items and decrease book stock
            foreach ($cartBooks as $item) {

                $stmt = $pdo->prepare("
                    INSERT INTO sale_items
                    (sale_id, isbn, quantity, unit_price)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->execute([
                    $newOrderId,
                    $item['isbn'],
                    $item['quantity'],
                    $item['price']
                ]);

                $stmt = $pdo->prepare("
                    UPDATE books
                    SET quantity = quantity - ?
                    WHERE isbn = ?
                ");

                $stmt->execute([
                    $item['quantity'],
                    $item['isbn']
                ]);
            }

            // Commit all order changes
            $pdo->commit();

            // Empty cart after successful order
            $_SESSION['cart'] = [];

            header(
                "Location: checkout.php?success=1&order_id=" .
                $newOrderId
            );
            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = $e->getMessage();
        }
    }
}

// Calculate cart total for display
$cartBooks = [];
$total = 0;

if (!$success && !empty($_SESSION['cart'])) {

    foreach ($_SESSION['cart'] as $isbn => $quantity) {

        $stmt = $pdo->prepare("
            SELECT isbn, title, price, quantity
            FROM books
            WHERE isbn = ?
        ");
        $stmt->execute([$isbn]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($book) {
            $book['cart_quantity'] = (int)$quantity;
            $book['subtotal'] = $book['price'] * $quantity;

            $cartBooks[] = $book;
            $total += $book['subtotal'];
        }
    }
}

$pageTitle = "Checkout | Book Haven";
require_once '../includes/header.php';
?>

<style>
.checkout-page {
    background: #f8f6f2;
    min-height: 85vh;
    padding: 50px 20px;
}

.checkout-wrapper {
    max-width: 950px;
    margin: auto;
}

.checkout-wrapper h1 {
    font-family: 'Playfair Display', serif;
    color: #302b25;
    margin-bottom: 30px;
}

.checkout-grid {
    display: grid;
    grid-template-columns: 1.2fr 0.8fr;
    gap: 25px;
}

.checkout-box {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.04);
    margin-bottom: 20px;
}

.checkout-box h2 {
    font-family: 'Playfair Display', serif;
    color: #302b25;
    font-size: 21px;
    margin-top: 0;
}

.customer-details p {
    color: #665f57;
    line-height: 1.8;
}

.order-item {
    display: flex;
    justify-content: space-between;
    gap: 15px;
    padding: 13px 0;
    border-bottom: 1px solid #eee;
    color: #665f57;
}

.order-total {
    display: flex;
    justify-content: space-between;
    font-size: 21px;
    font-weight: bold;
    color: #795b3b;
    margin-top: 20px;
}

.checkout-button {
    width: 100%;
    background: #315b4d;
    color: white;
    border: none;
    padding: 15px;
    border-radius: 7px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    margin-top: 20px;
}

.checkout-button:hover {
    background: #244638;
}

.checkout-button:disabled {
    background: #999;
    cursor: not-allowed;
}

.checkout-message {
    background: #fce9e7;
    color: #a33b3b;
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.success-box {
    background: white;
    padding: 45px 25px;
    border-radius: 12px;
    text-align: center;
}

.success-box h2 {
    color: #315b4d;
    font-family: 'Playfair Display', serif;
}

.success-box p {
    color: #665f57;
    line-height: 1.8;
}

.checkout-link {
    display: inline-block;
    background: #315b4d;
    color: white;
    text-decoration: none;
    padding: 12px 22px;
    border-radius: 7px;
    margin-top: 15px;
}

@media (max-width: 700px) {
    .checkout-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<section class="checkout-page">
<div class="checkout-wrapper">

    <h1>Checkout</h1>

    <?php if ($success): ?>

        <div class="success-box">
            <h2>Order Placed Successfully!</h2>

            <p>
                Thank you for shopping with Book Haven.
            </p>

            <p>
                Your order number is:
                <strong>#<?= htmlspecialchars((string)$orderId) ?></strong>
            </p>

            <a href="../index.php" class="checkout-link">
                Continue Shopping
            </a>
        </div>

    <?php else: ?>

        <?php if ($message !== ''): ?>
            <div class="checkout-message">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cartBooks)): ?>

            <div class="checkout-box">
                <h2>Your cart is empty</h2>
                <p>Add some books before checking out.</p>

                <a href="search.php">Browse Books</a>
            </div>

        <?php else: ?>

            <div class="checkout-grid">

                <div class="checkout-box customer-details">
                    <h2>Shipping Information</h2>

                    <p>
                        <strong>Name:</strong>
                        <?= htmlspecialchars(
                            $customer['first_name'] . ' ' .
                            $customer['last_name']
                        ) ?>
                    </p>

                    <p>
                        <strong>Email:</strong>
                        <?= htmlspecialchars($customer['email']) ?>
                    </p>

                    <p>
                        <strong>Phone:</strong>
                        <?= htmlspecialchars($customer['phone'] ?? '') ?>
                    </p>

                    <p>
                        <strong>Shipping Address:</strong><br>
                        <?= nl2br(htmlspecialchars(
                            $customer['shipping_address'] ?? ''
                        )) ?>
                    </p>

                    <a href="profile.php">Edit Profile / Address</a>
                </div>

                <div class="checkout-box">
                    <h2>Your Order</h2>

                    <?php foreach ($cartBooks as $book): ?>

                        <div class="order-item">
                            <div>
                                <strong>
                                    <?= htmlspecialchars($book['title']) ?>
                                </strong>
                                <br>
                                Quantity: <?= $book['cart_quantity'] ?>
                            </div>

                            <div>
                                <?= number_format(
                                    $book['subtotal'], 2
                                ) ?> EGP
                            </div>
                        </div>

                    <?php endforeach; ?>

                    <div class="order-total">
                        <span>Total</span>
                        <span>
                            <?= number_format($total, 2) ?> EGP
                        </span>
                    </div>

                    <form method="POST">
                        <button
                            type="submit"
                            name="place_order"
                            class="checkout-button"
                            <?= empty($customer['shipping_address'])
                                ? 'disabled' : '' ?>
                        >
                            Place Order
                        </button>
                    </form>

                </div>

            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>
</section>

<?php require_once '../includes/footer.php'; ?>
