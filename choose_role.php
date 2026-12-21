
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Choose Account | Book Haven</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .role-section {
            min-height: 75vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 60px 20px;
            background: #f8f9f8;
        }

        .role-container {
            width: 100%;
            max-width: 850px;
            text-align: center;
        }

        .role-label {
            color: #477663;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 15px;
        }

        .role-container h1 {
            font-size: 38px;
            color: #263d32;
            margin-bottom: 15px;
        }

        .role-description {
            color: #777;
            font-size: 16px;
            margin-bottom: 45px;
        }

        .role-cards {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
            max-width: 650px;
            margin: auto;
        }

        .role-card {
            background: #fff;
            border: 1px solid #e5e9e6;
            border-radius: 12px;
            padding: 38px 28px;
            text-align: center;
            transition: all 0.25s ease;
        }

        .role-card:hover {
            transform: translateY(-5px);
            border-color: #789b88;
            box-shadow: 0 12px 30px rgba(35, 75, 55, 0.09);
        }

        .role-icon {
            width: 65px;
            height: 65px;
            background: #edf4ef;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 22px;
            font-size: 28px;
        }

        .role-card h2 {
            color: #294b3a;
            font-size: 22px;
            margin-bottom: 12px;
        }

        .role-card p {
            color: #777;
            font-size: 14px;
            line-height: 1.7;
            min-height: 48px;
            margin-bottom: 25px;
        }

        .role-button {
            display: block;
            width: 100%;
            padding: 13px 20px;
            background: #315f4c;
            color: #fff !important;
            text-decoration: none;
            border-radius: 7px;
            font-size: 14px;
            font-weight: 600;
            transition: background 0.2s ease;
        }

        .role-button:hover {
            background: #244a39;
        }

        .role-extra {
            margin-top: 22px;
            font-size: 13px;
            color: #777;
        }

        .role-extra a {
            color: #315f4c;
            font-weight: 600;
            text-decoration: none;
        }

        .role-extra a:hover {
            text-decoration: underline;
        }

        @media (max-width: 600px) {
            .role-cards {
                grid-template-columns: 1fr;
                max-width: 350px;
            }

            .role-container h1 {
                font-size: 29px;
            }

            .role-section {
                padding: 45px 18px;
            }
        }
    </style>
</head>

<body>

<?php include 'includes/header.php'; ?>

<main class="role-section">

    <div class="role-container">

        <div class="role-label">BOOK HAVEN</div>

        <h1>Welcome to Book Haven</h1>

        <p class="role-description">
            Choose how you would like to continue.
        </p>

        <div class="role-cards">

            <!-- Customer Card -->
            <div class="role-card">

                <div class="role-icon">📚</div>

                <h2>Customer</h2>

                <p>
                    Explore our collection, discover your next
                    favorite book, and manage your orders.
                </p>

                <a href="auth/login.php" class="role-button">
                    Continue as Customer
                </a>

                <div class="role-extra">
                    Don't have an account?
                    <a href="auth/register.php">Create one</a>
                </div>

            </div>

            <!-- Admin Card -->
            <div class="role-card">

                <div class="role-icon">⚙️</div>

                <h2>Administrator</h2>

                <p>
                    Access the management dashboard, manage
                    inventory, publisher orders, and reports.
                </p>

                <a href="admin/login.php" class="role-button">
                    Continue as Admin
                </a>

                <div class="role-extra">
                    Authorized personnel only
                </div>

            </div>

        </div>

    </div>

</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>
