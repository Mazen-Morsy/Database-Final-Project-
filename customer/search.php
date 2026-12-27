
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once '../config/database.php';

// Get search filters
$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

/*Gets the search keyword and selected category from the URL.

For example: searching for "Python" or selecting "Science" */



// Search books
$sql = "
    SELECT
        b.isbn,
        b.title,
        b.price,
        b.category,
        b.quantity,
        p.name AS publisher,
        (
            SELECT GROUP_CONCAT(ba.author_name SEPARATOR ', ')
            FROM book_authors ba
            WHERE ba.isbn = b.isbn
        ) AS authors
    FROM books b
    LEFT JOIN publishers p ON b.publisher_id = p.publisher_id
    WHERE 1=1
";
/*Retrieves book information, including:
- ISBN, title, price, category, and quantity.
- Publisher name.
- Authors using GROUP_CONCAT() to combine multiple authors into one result.
LEFT JOIN allows books to appear even if publisher information is missing*/



$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            b.isbn LIKE ?
            OR b.title LIKE ?
            OR p.name LIKE ?
            OR EXISTS (
                SELECT 1
                FROM book_authors ba
                WHERE ba.isbn = b.isbn
                AND ba.author_name LIKE ?
            )
        )
    ";

    $keyword = "%$search%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}
/*Each line adds the same keyword to the $params array.

Why four times?

Because your SQL query searches in four different fields, probably:
1. ISBN
2. Book title
3. Publisher name
4. Author name
Each ? placeholder in the SQL query needs one matching parameter.

In simple words: This code allows the customer to search for the same keyword across four different book details using SQL LIKE. */


/*- Searches by ISBN, title, publisher, or author.
- Filters books by category if one is selected. */

if ($category !== '') {
    $sql .= " AND b.category = ?";
    $params[] = $category;
}

$sql .= " ORDER BY b.title ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
//The ? placeholders and $stmt->execute($params) safely pass user input into the query using prepared statements

// display results,
/*Fetches all matching books and stores them in $books.

Then the HTML displays each book in a card containing its title, author, publisher, ISBN, category, and price. */
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Search Books | Book Haven</title>

    <link rel="stylesheet" href="/bookstore/assets/css/style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">

    <style>
        .search-page {
            background: #f8f6f2;
            min-height: 85vh;
            padding: 55px 20px;
        }

        .search-wrapper {
            max-width: 1100px;
            margin: auto;
        }

        .search-heading {
            text-align: center;
            margin-bottom: 35px;
        }

        .search-heading h1 {
            font-family: 'Playfair Display', serif;
            font-size: 36px;
            color: #302b25;
            margin-bottom: 10px;
        }

        .search-heading p {
            color: #77716a;
        }

        .search-form {
            display: flex;
            gap: 12px;
            background: white;
            padding: 18px;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.04);
            margin-bottom: 35px;
            flex-wrap: wrap;
        }

        .search-form input,
        .search-form select {
            flex: 1;
            min-width: 180px;
            padding: 13px;
            border: 1px solid #e5dfd6;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 14px;
        }

        .search-button {
            background: #795b3b;
            color: white;
            border: none;
            padding: 13px 25px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
        }

        .search-button:hover {
            background: #60452c;
        }

        .results-heading {
            color: #302b25;
            font-size: 20px;
            margin-bottom: 20px;
            font-family: 'Playfair Display', serif;
        }

        .book-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(230px, 1fr));
            gap: 22px;
        }

        .book-card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.04);
            display: flex;
            flex-direction: column;
        }

        .book-icon {
            background: #eee6dc;
            height: 125px;
            border-radius: 8px;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 48px;
            margin-bottom: 18px;
        }

        .book-card h3 {
            font-family: 'Playfair Display', serif;
            color: #302b25;
            font-size: 19px;
            margin: 0 0 10px;
        }

        .book-info {
            color: #77716a;
            font-size: 13px;
            line-height: 1.8;
            margin-bottom: 15px;
        }

        .book-price {
            color: #795b3b;
            font-size: 19px;
            font-weight: 700;
            margin-top: auto;
            margin-bottom: 10px;
        }

        .availability {
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .available {
            color: #32834a;
        }

        .unavailable {
            color: #b33c35;
        }

        /* Add to Cart section */
        .add-to-cart-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 5px;
        }

        .add-to-cart-form label {
            font-size: 13px;
            color: #77716a;
            font-weight: 600;
        }

        .add-to-cart-form input {
            width: 100%;
            box-sizing: border-box;
            padding: 10px;
            border: 1px solid #e5dfd6;
            border-radius: 7px;
            font-size: 14px;
        }

        .add-to-cart-button {
            width: 100%;
            background: #795b3b;
            color: white;
            border: none;
            padding: 12px;
            border-radius: 7px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }

        .add-to-cart-button:hover {
            background: #60452c;
        }

        .add-to-cart-button:disabled {
            background: #999;
            cursor: not-allowed;
        }

        .no-results {
            background: white;
            padding: 40px;
            text-align: center;
            border-radius: 12px;
            color: #77716a;
        }

        @media (max-width: 600px) {
            .search-heading h1 {
                font-size: 29px;
            }

            .search-form {
                flex-direction: column;
            }

            .search-form input,
            .search-form select {
                width: 100%;
                box-sizing: border-box;
            }

            .search-button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<?php include '../includes/header.php'; ?>

<section class="search-page">
    <div class="search-wrapper">

        <div class="search-heading">
            <h1>Find Your Next Read</h1>
            <p>Explore our collection and discover your next favorite book.</p>
        </div>

        <form method="GET" action="search.php" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search by title, ISBN, author or publisher..."
                value="<?= htmlspecialchars($search) ?>"
            >

            <select name="category">
                <option value="">All Categories</option>

                <?php
                $categories = [
                    'Science',
                    'Art',
                    'Religion',
                    'History',
                    'Geography'
                ];

                foreach ($categories as $cat):
                ?>
                    <option
                        value="<?= htmlspecialchars($cat) ?>"
                        <?= $category === $cat ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($cat) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="search-button">
                Search Books
            </button>

        </form>

        <h2 class="results-heading">
            <?= count($books) ?> Book(s) Found
        </h2>

        <?php if (count($books) > 0): ?>

            <div class="book-grid">

                <?php foreach ($books as $book): ?>

                    <div class="book-card">

                        <div class="book-icon">📖</div>

                        <h3>
                            <?= htmlspecialchars($book['title']) ?>
                        </h3>

                        <div class="book-info">
                            <strong>Author(s):</strong>
                            <?= htmlspecialchars($book['authors'] ?? 'Unknown') ?>
                            <br>

                            <strong>Publisher:</strong>
                            <?= htmlspecialchars($book['publisher'] ?? 'Unknown') ?>
                            <br>

                            <strong>ISBN:</strong>
                            <?= htmlspecialchars($book['isbn']) ?>
                            <br>

                            <strong>Category:</strong>
                            <?= htmlspecialchars($book['category']) ?>
                        </div>

                        <div class="book-price">
                            <?= number_format((float)$book['price'], 2) ?> EGP
                        </div>

                        <?php if ($book['quantity'] > 0): ?>

                            <div class="availability available">
                                In Stock (<?= (int)$book['quantity'] ?> available)
                            </div>

                            <!-- Add to Cart Form -->
                            <form action="cart.php" method="POST"
                                  class="add-to-cart-form">

                                <input type="hidden" name="action" value="add">

                                <input
                                    type="hidden"
                                    name="isbn"
                                    value="<?= htmlspecialchars($book['isbn']) ?>"
                                >

                                <label for="quantity-<?= htmlspecialchars($book['isbn']) ?>">
                                    Select Quantity:
                                </label>

                                <input
                                    type="number"
                                    id="quantity-<?= htmlspecialchars($book['isbn']) ?>"
                                    name="quantity"
                                    value="1"
                                    min="1"
                                    max="<?= (int)$book['quantity'] ?>"
                                    required
                                >

                                <button type="submit" class="add-to-cart-button">
                                    Add to Cart 🛒
                                </button>

                            </form>

                        <?php else: ?>

                            <div class="availability unavailable">
                                Out of Stock
                            </div>

                            <button type="button"
                                    class="add-to-cart-button"
                                    disabled>
                                Out of Stock
                            </button>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="no-results">
                <h3>No books found</h3>
                <p>Try another title, author, ISBN, publisher or category.</p>
            </div>

        <?php endif; ?>

    </div>
</section>

<?php include '../includes/footer.php'; ?>

</body>
</html>
