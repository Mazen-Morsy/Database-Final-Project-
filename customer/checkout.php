
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Customers must be logged in.
if (!isset($_SESSION['customer_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Get the customer's database cart.
$customerId = (int) $_SESSION['customer_id'];
$cartStmt = $pdo->prepare("SELECT cart_id FROM carts WHERE customer_id = ?");
$cartStmt->execute([$customerId]);
$cartId = (int) $cartStmt->fetchColumn();

$error = '';
$success = isset($_GET['success']) && $_GET['success'] === '1';
$orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;

// Get customer information.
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

// Process checkout.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {

    $cardNumber = preg_replace('/\D/', '', $_POST['card_number'] ?? '');
    $expiry = trim($_POST['expiry_date'] ?? '');

    // Our simulated test card.
    $validTestCard = '4242424242424242';

    // Check card number.
    if ($cardNumber !== $validTestCard) {
        $error = "Invalid card number. Please use the demo test card.";
    }

    // Check expiry format.
    elseif (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $expiry, $matches)) {
        $error = "Please enter the expiry date in MM/YY format.";
    }

    // Check whether the card has expired.
    else {
        $month = (int) $matches[1];
        $year = 2000 + (int) $matches[2];

        $expiryDate = DateTimeImmutable::createFromFormat(
            '!Y-n-j',
            "$year-$month-1"
        );

        $currentMonth = new DateTimeImmutable('first day of this month');

        if (!$expiryDate || $expiryDate < $currentMonth) {
            $error = "This card has expired. Please enter a future expiry date.";
        }
    }

    $cartItemsStmt = $pdo->prepare("SELECT isbn, quantity FROM cart_items WHERE cart_id = ?");
    $cartItemsStmt->execute([$cartId]);
    $cartItems = $cartItemsStmt->fetchAll(PDO::FETCH_ASSOC);

    if ($error === '' && empty($cartItems)) {
        $error = "Your cart is empty.";
    }

    if ($error === '' && empty(trim($customer['shipping_address'] ?? ''))) {
        $error = "Please add a shipping address to your profile before checkout.";
    }

    // Only proceed if the simulated card is valid.
    if ($error === '') {
        try {
            $pdo->beginTransaction();

            $total = 0;
            $books = [];

            // Lock books and check their stock.
            foreach ($cartItems as $cartItem) {
                $isbn = $cartItem['isbn'];
                $quantity = (int) $cartItem['quantity'];

                if ($quantity < 1) {
                    throw new Exception("Invalid quantity in your cart.");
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
                    throw new Exception("A book in your cart could not be found.");
                }

                if ($quantity > (int) $book['quantity']) {
                    throw new Exception(
                        "Not enough stock for " . $book['title'] .
                        ". Available quantity: " . $book['quantity']
                    );
                }

                $book['cart_quantity'] = $quantity;
                $books[] = $book;

                $total += (float) $book['price'] * $quantity;
            }

            // Create the sale.
            $stmt = $pdo->prepare("
                INSERT INTO sales (customer_id)
                VALUES (?)
            ");
            $stmt->execute([$customerId]);

            $saleId = (int) $pdo->lastInsertId();

            // Record the purchased books and deduct their stock.
            $saleItemStmt = $pdo->prepare("
                INSERT INTO sale_items
                    (sale_id, isbn, quantity, unit_price)
                VALUES (?, ?, ?, ?)
            ");

            $stockStmt = $pdo->prepare("
                UPDATE books
                SET quantity = quantity - ?
                WHERE isbn = ?
            ");

            foreach ($books as $book) {
                $saleItemStmt->execute([
                    $saleId,
                    $book['isbn'],
                    $book['cart_quantity'],
                    $book['price']
                ]);

                $stockStmt->execute([
                    $book['cart_quantity'],
                    $book['isbn']
                ]);
            }

            // Record the simulated payment.
            // Card details are deliberately NOT stored.
            $transactionReference = 'DEMO-' . strtoupper(bin2hex(random_bytes(8)));

            $paymentStmt = $pdo->prepare("
                INSERT INTO payments
                    (sale_id, payment_method, payment_status,
                     transaction_reference, amount)
                VALUES (?, 'Card', 'Simulated', ?, ?)
            ");

            $paymentStmt->execute([
                $saleId,
                $transactionReference,
                $total
            ]);

            // Remove purchased items from the customer's database cart.
            $clearCartStmt = $pdo->prepare("DELETE FROM cart_items WHERE cart_id = ?");
            $clearCartStmt->execute([$cartId]);

            // Finish the transaction.
            $pdo->commit();

            header(
                "Location: checkout.php?success=1&order_id=" . $saleId
            );
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();   // Roll back the transaction on error
            }

            $error = $e->getMessage();
        }
    }

    // Do not retain card details in the session.
    unset($_POST['card_number'], $_POST['expiry_date']);
}

// Load current cart information from MySQL for display.
$cartBooks = [];
$total = 0;

if ($cartId > 0) {
    $stmt = $pdo->prepare("
        SELECT b.isbn, b.title, b.price,
               ci.quantity AS cart_quantity,
               (b.price * ci.quantity) AS subtotal
        FROM cart_items ci
        JOIN books b ON b.isbn = ci.isbn
        WHERE ci.cart_id = ?
        ORDER BY b.title
    ");
    $stmt->execute([$cartId]);
    $cartBooks = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($cartBooks as $book) {
        $total += (float) $book['subtotal'];
    }
}

$pageTitle = "Checkout | Book Haven";
require_once '../includes/header.php';
?>

<style>
.checkout-container {
    max-width: 850px;
    margin: 35px auto;
    padding: 25px;
}

.checkout-section {
    background: #fff;
    padding: 25px;
    margin-bottom: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.07);
}

.checkout-section h2 {
    margin-top: 0;
    color: #263b50;
}

.checkout-table {
    width: 100%;
    border-collapse: collapse;
}

.checkout-table th,
.checkout-table td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

.checkout-total {
    text-align: right;
    font-size: 22px;
    font-weight: bold;
    margin-top: 20px;
}

.checkout-form label {
    display: block;
    margin: 15px 0 7px;
    font-weight: bold;
}

.checkout-form input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 7px;
    box-sizing: border-box;
}

.checkout-button {
    width: 100%;
    padding: 14px;
    margin-top: 22px;
    border: none;
    border-radius: 7px;
    background: #263b50;
    color: white;
    font-size: 16px;
    cursor: pointer;
}

.checkout-button:hover {
    background: #385675;
}

.checkout-error {
    padding: 13px;
    margin-bottom: 18px;
    background: #ffe5e5;
    color: #a00000;
    border-radius: 7px;
}

.checkout-success {
    padding: 22px;
    background: #e5f7e9;
    color: #17652b;
    border-radius: 9px;
    margin-bottom: 20px;
}

.demo-note {
    background: #eef4fb;
    padding: 13px;
    border-radius: 7px;
    margin-top: 15px;
    font-size: 14px;
}

.checkout-link {
    display: inline-block;
    margin-top: 15px;
    color: #263b50;
    font-weight: bold;
}
</style>

<div class="checkout-container">

    <h1>Checkout</h1>

    <?php if ($success): ?>

        <div class="checkout-success">
            <h2>Payment Successful!</h2>
            <p>Your simulated credit card payment was accepted.</p>
            <p>Your order number is:
                <strong>#<?= htmlspecialchars((string) $orderId) ?></strong>
            </p>
            <p>Your books have been purchased and stock has been updated.</p>
        </div>

        <a class="checkout-link" href="../index.php">
            Continue Shopping
        </a>

    <?php else: ?>

        <?php if ($error !== ''): ?>
            <div class="checkout-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cartBooks)): ?>

            <div class="checkout-section">
                <p>Your shopping cart is empty.</p>
                <a href="search.php">Browse Books</a>
            </div>

        <?php else: ?>

            <div class="checkout-section">
                <h2>Order Summary</h2>

                <table class="checkout-table">
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>Unit Price</th>
                            <th>Quantity</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($cartBooks as $book): ?>
                            <tr>
                                <td><?= htmlspecialchars($book['title']) ?></td>
                                <td>
                                    EGP <?= number_format($book['price'], 2) ?>
                                </td>
                                <td><?= $book['cart_quantity'] ?></td>
                                <td>
                                    EGP <?= number_format($book['subtotal'], 2) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="checkout-total">
                    Total: EGP <?= number_format($total, 2) ?>
                </div>
            </div>

            <div class="checkout-section">
                <h2>Shipping Information</h2>

                <p>
                    <strong>Customer:</strong>
                    <?= htmlspecialchars(
                        $customer['first_name'] . ' ' . $customer['last_name']
                    ) ?>
                </p>

                <p>
                    <strong>Email:</strong>
                    <?= htmlspecialchars($customer['email']) ?>
                </p>

                <p>
                    <strong>Phone:</strong>
                    <?= htmlspecialchars($customer['phone'] ?? 'Not provided') ?>
                </p>

                <p>
                    <strong>Address:</strong>
                    <?= htmlspecialchars(
                        $customer['shipping_address'] ?? 'Not provided'
                    ) ?>
                </p>

                <a href="profile.php">Edit Profile / Address</a>
            </div>

            <div class="checkout-section">
                <h2>Credit Card Payment</h2>

                <form method="POST" class="checkout-form"
                      action="checkout.php" autocomplete="off">

                    <label for="card_number">Credit Card Number</label>
                    <input
                        type="text"
                        id="card_number"
                        name="card_number"
                        placeholder="4242 4242 4242 4242"
                        inputmode="numeric"
                        maxlength="19"
                        pattern="[0-9 ]{13,19}"
                        required
                    >

                    <label for="expiry_date">Expiry Date (MM/YY)</label>
                    <input
                        type="text"
                        id="expiry_date"
                        name="expiry_date"
                        placeholder="MM/YY"
                        maxlength="5"
                        pattern="(0[1-9]|1[0-2])/[0-9]{2}"
                        required
                    >

                    <div class="demo-note">
                        <strong>University project demo:</strong><br>
                        Use card number 4242 4242 4242 4242
                        and any future expiry date in MM/YY format.
                        No real payment will be processed.
                    </div>

                    <button
                        type="submit"
                        name="place_order"
                        class="checkout-button"
                    >
                        Pay EGP <?= number_format($total, 2) ?> & Place Order
                    </button>

                </form>
            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>

<?php require_once '../includes/footer.php'; ?>
