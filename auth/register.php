
<?php
// A session allows us to keep information about the user across multiple pages.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// We used PDO to connect PHP to MySQL and execute database queries securely using prepared statements.
require_once '../config/database.php';

if (isset($_SESSION['customer_id'])) {
    header("Location: ../index.php");
    exit;
}

$error = '';
$success = '';

// these are the line where we retrieve the data from the user through the form
// trim : Removes unnecessary spaces from the beginning and end of a string.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['shipping_address'] ?? '');
    // we didn't use trim for password bec spaces may be intentional parts of the password
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';


//Data validations : Before inserting anything into the database, we check whether the submitted information is valid.
    if (
        $username === '' || $firstName === '' ||
        $lastName === '' || $email === '' ||
        $password === '' || $confirmPassword === ''
    ) {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";
    } elseif ($password !== $confirmPassword) {
        $error = "Passwords do not match.";
    } else {
        try {
            // Instead of storing the customer's original password, we generate a secure password hash.
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            

            // preparing an sql statement
            // the ? is a placeholder that will recieve values to be inserted
            // we didn't insert customer_id bec MySQL automatically generates a unique ID for the new customer.
            $stmt = $pdo->prepare("
                INSERT INTO customers
                (username, password, first_name, last_name,
                 email, phone, shipping_address)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");


           // executing the query and giving it values for the placeholders
            $stmt->execute([
                $username,
                $hashedPassword,
                $firstName,
                $lastName,
                $email,
                $phone,
                $address
            ]);

            $success = "Your account has been created successfully! You can now log in.";

        } catch (PDOException $e) {  //Handles database errors
            if ($e->getCode() === '23000') {
                //the email and username should be unique
                $error = "That username or email address is already registered.";
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
////////////////////////////////////////////////////////////////////////////////////////////////////
$pageTitle = "Create Account | Book Haven";
require_once '../includes/header.php';
?>

<style>
.auth-page {
    min-height: 75vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
    background: #f5f2ec;
}

.auth-card {
    width: 100%;
    max-width: 600px;
    background: white;
    padding: 38px;
    border-radius: 16px;
    box-shadow: 0 8px 30px rgba(0,0,0,.08);
}

.auth-logo {
    text-align: center;
    font-size: 35px;
    margin-bottom: 8px;
}

.auth-card h1 {
    text-align: center;
    color: #263b50;
    margin-bottom: 8px;
}

.auth-subtitle {
    text-align: center;
    color: #777;
    margin-bottom: 25px;
}

.auth-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0 18px;
}

.auth-form label {
    display: block;
    font-weight: 600;
    margin: 13px 0 7px;
    color: #333;
}

.auth-form input,
.auth-form textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-sizing: border-box;
    font-size: 15px;
}

.auth-form input:focus,
.auth-form textarea:focus {
    outline: none;
    border-color: #263b50;
    box-shadow: 0 0 0 3px rgba(38,59,80,.1);
}

.full-width {
    grid-column: 1 / -1;
}

.auth-button {
    width: 100%;
    padding: 14px;
    margin-top: 24px;
    background: #263b50;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
}

.auth-button:hover {
    background: #3b5874;
}

.auth-error {
    background: #ffe8e8;
    color: #a00000;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 15px;
}

.auth-success {
    background: #e5f7e9;
    color: #17652b;
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 15px;
}

.auth-bottom {
    text-align: center;
    margin-top: 22px;
    color: #666;
}

.auth-bottom a {
    color: #263b50;
    font-weight: bold;
    text-decoration: none;
}

.auth-bottom a:hover {
    text-decoration: underline;
}

@media (max-width: 550px) {
    .auth-grid {
        grid-template-columns: 1fr;
    }

    .full-width {
        grid-column: auto;
    }

    .auth-card {
        padding: 25px 20px;
    }
}
</style>

<div class="auth-page">
    <div class="auth-card">

        <div class="auth-logo">📚</div>

        <h1>Create Your Account</h1>

        <p class="auth-subtitle">
            Join Book Haven and discover your next favorite book.
        </p>

        <?php if ($error !== ''): ?>
            <div class="auth-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="auth-success">
                <?= htmlspecialchars($success) ?>
                <br><br>
                <a href="login.php">Go to Login</a>
            </div>
        <?php endif; ?>

        <form method="POST" class="auth-form">

            <div class="auth-grid">

                <div>
                    <label for="first_name">First Name *</label>
                    <input
                        type="text"
                        id="first_name"
                        name="first_name"
                        value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>"
                        required
                    >
                </div>

                <div>
                    <label for="last_name">Last Name *</label>
                    <input
                        type="text"
                        id="last_name"
                        name="last_name"
                        value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>"
                        required
                    >
                </div>

                <div>
                    <label for="username">Username *</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                        required
                    >
                </div>

                <div>
                    <label for="email">Email Address *</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                        required
                    >
                </div>

                <div>
                    <label for="phone">Phone Number</label>
                    <input
                        type="text"
                        id="phone"
                        name="phone"
                        value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                    >
                </div>

                <div>
                    <label for="password">Password *</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        minlength="8"
                        required
                    >
                </div>

                <div>
                    <label for="confirm_password">Confirm Password *</label>
                    <input
                        type="password"
                        id="confirm_password"
                        name="confirm_password"
                        minlength="8"
                        required
                    >
                </div>

                <div class="full-width">
                    <label for="shipping_address">Shipping Address</label>
                    <textarea
                        id="shipping_address"
                        name="shipping_address"
                        rows="3"
                    ><?= htmlspecialchars($_POST['shipping_address'] ?? '') ?></textarea>
                </div>

            </div>

            <button type="submit" class="auth-button">
                Create My Account
            </button>

        </form>

        <div class="auth-bottom">
            Already have an account?
            <a href="login.php">Login Here</a>
        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
