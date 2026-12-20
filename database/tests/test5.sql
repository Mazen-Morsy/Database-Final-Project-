/*
TEST OPERATION 5: SEARCH BOOKS
Change @search_word to test ISBN, title, category, author, or publisher.
*/
USE bookstore;

SET @search_word = 'Omar';

SELECT
    b.isbn,
    b.title,
    COALESCE(
        (SELECT GROUP_CONCAT(a.author_name ORDER BY a.author_name SEPARATOR ', ')
         FROM book_authors a
         WHERE a.isbn = b.isbn),
        'Not specified'
    ) AS authors,
    p.name AS publisher,
    b.pub_year,
    b.price,
    b.category,
    b.quantity,
    CASE WHEN b.quantity > 0 THEN 'Available'
         ELSE 'Out of Stock' END AS availability
FROM books b
JOIN publishers p ON b.publisher_id = p.publisher_id
WHERE
    b.isbn COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', @search_word, '%')
    OR b.title COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', @search_word, '%')
    OR b.category COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', @search_word, '%')
    OR p.name COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', @search_word, '%')
    OR EXISTS (
        SELECT 1
        FROM book_authors ba
        WHERE ba.isbn = b.isbn
          AND ba.author_name COLLATE utf8mb4_unicode_ci
              LIKE CONCAT('%', @search_word, '%')
    )
ORDER BY b.title;
