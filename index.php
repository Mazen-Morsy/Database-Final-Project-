
<?php
require_once 'config/database.php';

$pageTitle = "Book Haven | Discover Your Next Read";

$keyword = trim($_GET['search'] ?? '');

if ($keyword !== '') {
    $sql = "
        SELECT
            b.isbn,
            b.title,
            b.price,
            b.category,
            b.quantity,
            p.name AS publisher,
            COALESCE(
                (
                    SELECT GROUP_CONCAT(a.author_name SEPARATOR ', ')
                    FROM book_authors a
                    WHERE a.isbn = b.isbn
                ),
                'Unknown Author'
            ) AS authors
        FROM books b
        JOIN publishers p ON b.publisher_id = p.publisher_id
        WHERE
            b.isbn LIKE ?
            OR b.title LIKE ?
            OR b.category LIKE ?
            OR p.name LIKE ?
            OR EXISTS (
                SELECT 1
                FROM book_authors ba
                WHERE ba.isbn = b.isbn
                AND ba.author_name LIKE ?
            )
        ORDER BY b.title
    ";

    $stmt = $pdo->prepare($sql);
    $searchTerm = "%$keyword%";
    $stmt->execute([
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    ]);
} else {
    $sql = "
        SELECT
            b.isbn,
            b.title,
            b.price,
            b.category,
            b.quantity,
            p.name AS publisher,
            COALESCE(
                (
                    SELECT GROUP_CONCAT(a.author_name SEPARATOR ', ')
                    FROM book_authors a
                    WHERE a.isbn = b.isbn
                ),
                'Unknown Author'
            ) AS authors
        FROM books b
        JOIN publishers p ON b.publisher_id = p.publisher_id
        ORDER BY b.title
        LIMIT 8
    ";

    $stmt = $pdo->query($sql);
}

$books = $stmt->fetchAll();

require_once 'includes/header.php';
?>

<section class="hero">
    <div class="container hero-content">
        <div class="hero-text">
            <span class="eyebrow">WELCOME TO BOOK HAVEN</span>

            <h1>Stories worth reading.<br>
                <span>Pages worth keeping.</span>
            </h1>

            <p>
                Explore a world of knowledge, imagination, and inspiration.
                Find your next favorite book with us.
            </p>

            <a href="#books" class="primary-button">
                Explore Books →
            </a>
        </div>

    
        </div>
    </div>
</section>

<section class="books-section container" id="books">

    <div class="section-heading">
        <div>
            <span class="eyebrow">OUR COLLECTION</span>
            <h2><?= $keyword !== '' ? 'Search Results' : 'Discover Our Books' ?></h2>
            <p>Find the perfect book for your next reading adventure.</p>
        </div>
    </div>

    <form class="search-form" method="GET" action="index.php">
        <input
            type="text"
            name="search"
            placeholder="Search by title, author, ISBN, category..."
            value="<?= htmlspecialchars($keyword) ?>"
        >
        <button type="submit">Search</button>
    </form>

    <?php if (count($books) > 0): ?>

        <div class="books-grid">

            <?php foreach ($books as $book): ?>

                <article class="book-card">

                    <div class="book-cover">
                        <span><?= htmlspecialchars($book['category']) ?></span>
                        <strong><?= htmlspecialchars($book['title']) ?></strong>
                        <small>BOOK HAVEN COLLECTION</small>
                    </div>

                    <div class="book-info">
                        <span class="book-category">
                            <?= htmlspecialchars($book['category']) ?>
                        </span>

                        <h3><?= htmlspecialchars($book['title']) ?></h3>

                        <p class="book-author">
                            <?= htmlspecialchars($book['authors']) ?>
                        </p>

                        <div class="book-bottom">
                            <strong>
                                <?= number_format((float)$book['price'], 2) ?> EGP
                            </strong>

                            <span class="<?= $book['quantity'] > 0 ? 'available' : 'unavailable' ?>">
                                <?= $book['quantity'] > 0 ? 'In Stock' : 'Out of Stock' ?>
                            </span>
                        </div>
                    </div>

                </article>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">
            <h3>No books found</h3>
            <p>Try another title, author, ISBN, or category.</p>
        </div>

    <?php endif; ?>

</section>

<?php require_once 'includes/footer.php'; ?>
