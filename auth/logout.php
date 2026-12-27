<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
//We only remove the customer's authentication information from the session and delete the session cookie.

//We load the database connection because we need to execute a DELETE query.
require_once '../config/database.php';

// Clear the current customer's cart from the database before destroying the session.
if (isset($_SESSION['customer_id'])) {
    $stmt = $pdo->prepare(
        //The inner query retrieves the customer's cart ID, and the outer query deletes all items belonging to that cart.
        "DELETE FROM cart_items
         WHERE cart_id IN (
             SELECT cart_id
             FROM carts
             WHERE customer_id = ?
         )"
    );

    $stmt->execute([$_SESSION['customer_id']]);
}

// Clear all session data.
// This replaces the session array with an empty array.
$_SESSION = [];
/*This removes all stored session variables, including the customer's authentication information 
 and any shopping cart data stored in the same session.*/


// Delete the session cookie.
//A cookie is a small piece of data stored in the customer's browser.
//The session ID connects the browser to the stored session data.During logout, we want to remove this connection.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Destroy the session.
session_destroy();

$pageTitle = "Logout | Book Haven";
require_once '../includes/header.php';
?>

<style>
.logout-page {
    min-height: 70vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 30px 20px;
    background: #f5f2ec;
}

.logout-card {
    max-width: 450px;
    width: 100%;
    background: white;
    padding: 45px 30px;
    border-radius: 16px;
    text-align: center;
    box-shadow: 0 8px 30px rgba(0,0,0,.08);
}

.logout-icon {
    font-size: 55px;
    margin-bottom: 15px;
}

.logout-card h1 {
    color: #263b50;
    margin-bottom: 12px;
}

.logout-card p {
    color: #666;
    line-height: 1.6;
}

.logout-button {
    display: inline-block;
    margin-top: 20px;
    padding: 13px 28px;
    background: #263b50;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: bold;
}

.logout-button:hover {
    background: #3b5874;
}
</style>

<div class="logout-page">
    <div class="logout-card">

        <div class="logout-icon">📚</div>

        <h1>You Have Logged Out!</h1>

        <p>
            Thank you for visiting Book Haven.
            We hope to see you again soon!
        </p>

        <a href="login.php" class="logout-button">
            Login Again
        </a>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>