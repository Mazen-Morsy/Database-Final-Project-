
<?php
session_start();

require_once '../config/database.php';

// Make sure the customer is logged in
if (!isset($_SESSION['customer_id'])) {
    header("Location: ../auth/login.php");
    exit;
}

//We retrieve the customer ID from the session.
//this ID tells us which customer we need to retrieve and update.
$customer_id = $_SESSION['customer_id'];
$message = "";
$message_type = "";

// Get the customer's current information
//The result is stored in $customer
$stmt = $pdo->prepare("
    SELECT username, first_name, last_name, email, phone, shipping_address
    FROM customers
    WHERE customer_id = ?
");

$stmt->execute([$customer_id]);
$customer = $stmt->fetch(PDO::FETCH_ASSOC);  //fetch() retrieves the first matching row from the query result.

if (!$customer) {
    session_destroy();
    header("Location: ../auth/login.php");
    exit;
}

// Update profile when the form is submitted
//This is where the updated information travels from the frontend to the backend.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['shipping_address'] ?? '');

    if ($first_name === '' || $last_name === '' || $email === '') {
        $message = "Please fill in all required fields.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";
    } else {
        //Only if the validations pass does PHP proceed to the database update.
        try {
            $update = $pdo->prepare("
                UPDATE customers
                SET first_name = ?,
                    last_name = ?,
                    email = ?,
                    phone = ?,
                    shipping_address = ?
                WHERE customer_id = ?
            ");

            $update->execute([
                $first_name,
                $last_name,
                $email,
                $phone,
                $address,
                $customer_id
            ]);

            $message = "Your profile was updated successfully!";
            $message_type = "success";

            // Refresh displayed information
            $stmt->execute([$customer_id]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $message = "This email address is already being used.";
            } else {
                $message = "Something went wrong. Please try again.";
            }
            $message_type = "error";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Book Haven</title>

    <link rel="stylesheet" href="/bookstore/assets/css/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        .profile-page {
            background: #f8f6f2;
            min-height: 85vh;
            padding: 55px 20px;
        }

        .profile-wrapper {
            max-width: 850px;
            margin: auto;
        }

        .profile-heading {
            margin-bottom: 30px;
        }

        .profile-heading h1 {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            color: #302b25;
            margin-bottom: 8px;
        }

        .profile-heading p {
            color: #77716a;
            font-size: 15px;
        }

        .profile-card {
            background: white;
            border-radius: 16px;
            padding: 35px;
            box-shadow: 0 8px 30px rgba(0,0,0,0.05);
        }

        .profile-top {
            display: flex;
            align-items: center;
            gap: 18px;
            padding-bottom: 25px;
            border-bottom: 1px solid #eee9e2;
            margin-bottom: 28px;
        }

        .profile-avatar {
            width: 65px;
            height: 65px;
            border-radius: 50%;
            background: #e9dfd1;
            color: #795b3b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            font-weight: 700;
        }

        .profile-top h2 {
            font-family: 'Playfair Display', serif;
            font-size: 23px;
            color: #302b25;
            margin: 0 0 5px;
        }

        .profile-top span {
            color: #888;
            font-size: 14px;
        }

        .profile-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-size: 14px;
            font-weight: 600;
            color: #51483e;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 13px 14px;
            border: 1px solid #e5dfd6;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
            color: #302b25;
            background: #fff;
            outline: none;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #9a7651;
        }

        .form-group input:disabled {
            background: #f5f3ef;
            color: #888;
            cursor: not-allowed;
        }

        .form-group textarea {
            min-height: 100px;
            resize: vertical;
        }

        .profile-actions {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 10px;
        }

        .save-button {
            background: #795b3b;
            color: white;
            border: none;
            padding: 13px 25px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }

        .save-button:hover {
            background: #60452c;
        }

        .back-link {
            color: #795b3b;
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }

        .back-link:hover {
            text-decoration: underline;
        }

        .profile-message {
            padding: 13px 16px;
            border-radius: 8px;
            margin-bottom: 22px;
            font-size: 14px;
        }

        .profile-message.success {
            background: #eaf5ec;
            color: #28633a;
        }

        .profile-message.error {
            background: #fcebea;
            color: #a3332c;
        }

        @media (max-width: 600px) {
            .profile-card {
                padding: 22px;
            }

            .profile-form {
                grid-template-columns: 1fr;
            }

            .profile-heading h1 {
                font-size: 29px;
            }

            .profile-actions {
                flex-direction: column;
                align-items: stretch;
            }

            .save-button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<?php include '../includes/header.php'; ?>

<section class="profile-page">
    <div class="profile-wrapper">

        <div class="profile-heading">
            <h1>My Profile</h1>
            <p>Manage your personal information and keep your account up to date.</p>
        </div>

        <div class="profile-card">

            <div class="profile-top">
                <div class="profile-avatar">
                    <?= strtoupper(substr($customer['first_name'] ?: $customer['username'], 0, 1)) ?>
                </div>

                <div>
                    <h2>
                        <?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?>
                    </h2>
                    <span>@<?= htmlspecialchars($customer['username']) ?></span>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="profile-message <?= htmlspecialchars($message_type) ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="profile.php" class="profile-form">

                <div class="form-group">
                    <label>Username</label>
                    <input type="text"
                           value="<?= htmlspecialchars($customer['username']) ?>"
                           disabled>
                </div>

                <div class="form-group">
                    <label>Email Address *</label>
                    <input type="email"
                           name="email"
                           value="<?= htmlspecialchars($customer['email']) ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>First Name *</label>
                    <input type="text"
                           name="first_name"
                           value="<?= htmlspecialchars($customer['first_name']) ?>"
                           required>
                </div>

                <div class="form-group">
                    <label>Last Name *</label>
                    <input type="text"
                           name="last_name"
                           value="<?= htmlspecialchars($customer['last_name']) ?>"
                           required>
                </div>

                <div class="form-group full-width">
                    <label>Phone Number</label>
                    <input type="text"
                           name="phone"
                           value="<?= htmlspecialchars($customer['phone'] ?? '') ?>">
                </div>

                <div class="form-group full-width">
                    <label>Shipping Address</label>
                    <textarea name="shipping_address"><?= htmlspecialchars($customer['shipping_address'] ?? '') ?></textarea>
                </div>

                <div class="profile-actions">
                    <button type="submit" class="save-button">
                        Save Changes
                    </button>

                    <a href="/bookstore/" class="back-link">
                        Back to Home
                    </a>
                </div>

            </form>
        </div>

    </div>
</section>

<?php include '../includes/footer.php'; ?>

</body>
</html>
