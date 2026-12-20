
<?php
$pageTitle = $pageTitle ?? "Book Haven | Online Bookstore";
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
            <a href="/bookstore/">Browse Books</a>
            <a href="/bookstore/auth/login.php">Login</a>
            <a href="/bookstore/auth/register.php">Register</a>
        </nav>

        <a href="/bookstore/customer/cart.php" class="cart-link">
            My Cart
        </a>

    </div>
</header>

<main>
