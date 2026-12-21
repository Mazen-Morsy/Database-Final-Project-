
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? "Book Haven | Online Bookstore";
$isLoggedIn = isset($_SESSION['customer_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>

    <link rel="stylesheet" href="/bookstore/assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
</head>
<body>

<header class="main-header">
    <div class="container header-content">

        <a href="/bookstore/" class="logo">
            Book<span>Haven.</span>
        </a>

        <nav class="main-nav">
            <a href="/bookstore/">Home</a>
            <a href="/bookstore/customer/search.php">Browse Books</a>
            <?php if ($isLoggedIn): ?>
                <a href="/bookstore/customer/profile.php">My Profile</a>
                <a href="/bookstore/customer/orders.php">My Orders</a>
                <a href="/bookstore/auth/logout.php">Logout</a>
            <?php else: ?>
                <a href="/bookstore/choose_role.php">Login</a>
                <a href="/bookstore/auth/register.php">Register</a>
            <?php endif; ?>
        </nav>

        <a href="/bookstore/customer/cart.php" class="cart-link">
            My Cart
        </a>

    </div>
</header>

<main>
