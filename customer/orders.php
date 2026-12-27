
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Require customer login.
if (!isset($_SESSION['customer_id'])) {
    header("Location: ../auth/login.php");
    exit;
}
/*Checks whether the customer is logged in.

If not, redirects them to the login page. */


$customerId = (int) $_SESSION['customer_id'];
//Gets the logged-in customer's ID and converts it to an integer

// Get this customer's orders and their purchased books.
$stmt = $pdo->prepare("
    SELECT
        s.sale_id,
        s.sale_date,
        si.isbn,
        si.quantity,
        si.unit_price,
        b.title,
        (
            SELECT COALESCE(SUM(si2.quantity * si2.unit_price), 0)
            FROM sale_items si2
            WHERE si2.sale_id = s.sale_id
        ) AS order_total
    FROM sales s
    LEFT JOIN sale_items si ON si.sale_id = s.sale_id
    LEFT JOIN books b ON b.isbn = si.isbn
    WHERE s.customer_id = ?
    ORDER BY s.sale_date DESC, s.sale_id DESC
");

/*This SQL query retrieves the customer's purchase history.

The tables involved:
Table	    Purpose
sales	    Stores the main order information.
sale_items	Stores the books included in each order.
books	Provides book details, such as the title.
Important parts:
- LEFT JOIN: Connects the tables while keeping orders even if they have no matching items.
- WHERE s.customer_id = ?: Retrieves only orders belonging to the logged-in customer.
- ORDER BY ... DESC: Displays the newest orders first.*/

$stmt->execute([$customerId]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
/*- Executes the SQL query using the customer's ID.
- Fetches all matching records into an associative array called $rows*/

// Group purchased books under each order.
$orders = [];

foreach ($rows as $row) {       //Checks whether this order has already been added
    $saleId = $row['sale_id'];

    if (!isset($orders[$saleId])) {
        $orders[$saleId] = [
            'sale_id' => $saleId,
            'sale_date' => $row['sale_date'],
            'total' => $row['order_total'],
            'items' => []
        ];
    }

    if ($row['isbn'] !== null) {
        $orders[$saleId]['items'][] = $row;
    }
    /*Adds the purchased book to the corresponding order.

        Why do we group them?

        Because one order can contain multiple books. We want all those books displayed under the same order instead of displaying the order multiple times.*/

}

$pageTitle = "My Orders | Book Haven";
require_once '../includes/header.php';
?>

<style>
.orders-container {
    max-width: 1000px;
    margin: 40px auto;
    padding: 20px;
}

.orders-container h1 {
    color: #263b50;
    margin-bottom: 8px;
}

.orders-subtitle {
    color: #777;
    margin-bottom: 30px;
}

.order-card {
    background: white;
    border-radius: 12px;
    padding: 22px;
    margin-bottom: 22px;
    box-shadow: 0 3px 14px rgba(0,0,0,.07);
}

.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    border-bottom: 1px solid #eee;
    padding-bottom: 15px;
    margin-bottom: 15px;
}

.order-header h3 {
    color: #263b50;
    margin: 0;
}

.order-date {
    color: #777;
    font-size: 14px;
}

.order-table {
    width: 100%;
    border-collapse: collapse;
}

.order-table th,
.order-table td {
    padding: 12px 8px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.order-table th {
    color: #555;
    font-size: 14px;
}

.order-total {
    text-align: right;
    font-size: 18px;
    font-weight: bold;
    color: #263b50;
    margin-top: 18px;
}

.empty-orders {
    background: white;
    padding: 40px 20px;
    text-align: center;
    border-radius: 12px;
    box-shadow: 0 3px 14px rgba(0,0,0,.07);
}

.empty-orders p {
    color: #777;
}

.orders-button {
    display: inline-block;
    margin-top: 15px;
    padding: 12px 22px;
    background: #263b50;
    color: white;
    text-decoration: none;
    border-radius: 7px;
}

.orders-button:hover {
    background: #3b5874;
}

@media (max-width: 600px) {
    .order-card {
        overflow-x: auto;
    }

    .order-table {
        min-width: 500px;
    }
}
</style>

<div class="orders-container">

    <h1>My Orders</h1>

    <p class="orders-subtitle">
        View your previous purchases at Book Haven.
    </p>

    <?php if (empty($orders)): ?>

        <div class="empty-orders">
            <h2>📚 No Orders Yet</h2>
            <p>You haven't purchased any books yet.</p>

            <a href="search.php" class="orders-button">
                Browse Books
            </a>
        </div>

    <?php else: ?>

        <?php foreach ($orders as $order): ?>

            <div class="order-card">

                <div class="order-header">
                    <div>
                        <h3>
                            Order #<?= htmlspecialchars((string) $order['sale_id']) ?>
                        </h3>

                        <span class="order-date">
                            <?= htmlspecialchars($order['sale_date']) ?>
                        </span>
                    </div>

                    <strong>
                        EGP <?= number_format((float) $order['total'], 2) ?>
                    </strong>
                </div>

                <table class="order-table">
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>ISBN</th>
                            <th>Quantity</th>
                            <th>Unit Price</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($order['items'] as $item): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($item['title'] ?? 'Book unavailable') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['isbn']) ?>
                                </td>

                                <td>
                                    <?= (int) $item['quantity'] ?>
                                </td>

                                <td>
                                    EGP <?= number_format((float) $item['unit_price'], 2) ?>
                                </td>

                                <td>
                                    EGP <?= number_format(
                                        (float) $item['quantity'] * (float) $item['unit_price'],
                                        2
                                    ) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="order-total">
                    Order Total: EGP <?= number_format((float) $order['total'], 2) ?>
                </div>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>

    <a href="../index.php" class="orders-button">
        Back to Home
    </a>

</div>

<?php require_once '../includes/footer.php'; ?>
