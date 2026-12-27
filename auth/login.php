
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';
// Checking if the customer is already logged in

if (isset($_SESSION['customer_id'])) {  //isset() checks whether the session variable exists and is not null.
    header("Location: ../index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    //Receiving data from the frontend
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = "Please enter your username and password.";
    } else {

        // Preparing the SQL query
        // We search for the customer using their username.
        $stmt = $pdo->prepare("
            SELECT customer_id, username, first_name, last_name, password
            FROM customers
            WHERE username = ?  
        ");
        $stmt->execute([$username]);  //This sends the username to the prepared statement and executes the query.
        $customer = $stmt->fetch(PDO::FETCH_ASSOC); //fetch() retrieves the first matching row from the query result.
        
        //1. Does the customer exist?
        //2. Does the entered password match the stored password hash?
        if ($customer && password_verify($password, $customer['password'])) {
            session_regenerate_id(true);
           

            //Storing customer information in the session
            $_SESSION['customer_id'] = $customer['customer_id'];
            $_SESSION['customer_name'] =
                $customer['first_name'] . ' ' . $customer['last_name'];

            header("Location: ../index.php");
            exit;
        } else {
            //Handling incorrect credentials
            $error = "Incorrect username or password.";
        }
    }
}

$pageTitle = "Customer Login | Book Haven";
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
    max-width: 440px;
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
    margin-bottom: 28px;
}

.auth-form label {
    display: block;
    font-weight: 600;
    margin: 16px 0 7px;
    color: #333;
}

.auth-form input {
    width: 100%;
    padding: 13px;
    border: 1px solid #ddd;
    border-radius: 8px;
    box-sizing: border-box;
    font-size: 15px;
}

.auth-form input:focus {
    outline: none;
    border-color: #263b50;
    box-shadow: 0 0 0 3px rgba(38,59,80,.1);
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
</style>

<div class="auth-page">
    <div class="auth-card">

        <div class="auth-logo">📚</div>

        <h1>Welcome Back!</h1>

        <p class="auth-subtitle">
            Sign in to continue your Book Haven journey.
        </p>

        <?php if ($error !== ''): ?>
            <div class="auth-error">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="auth-form">

            <label for="username">Username</label>
            <input
                type="text"
                id="username"
                name="username"
                placeholder="Enter your username"
                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                required
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button type="submit" class="auth-button">
                Login to Book Haven
            </button>

        </form>

        <div class="auth-bottom">
            Don't have an account?
            <a href="register.php">Create Account</a>
        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
