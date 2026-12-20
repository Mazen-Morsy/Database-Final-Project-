-- Make sure everything below runs inside the bookstore database.
USE bookstore;



-- Delete the trigger if it already exists, so this can be run again.
DROP TRIGGER IF EXISTS auto_order_from_publisher;


DELIMITER //

-- AFTER UPDATE ON books: this runs by itself after every book update.
-- FOR EACH ROW: it checks every book row that was changed.
CREATE TRIGGER auto_order_from_publisher
AFTER UPDATE ON books
FOR EACH ROW
BEGIN
    -- OLD = the row before the update, NEW = the row after it.
    -- Stock was at or above the threshold before, and is below it now?
    IF OLD.quantity >= OLD.threshold
       AND NEW.quantity < NEW.threshold THEN
        -- Then place an order for a fixed 10 copies.
        -- order_id, order_date and status ('Pending') fill themselves in
        -- from the defaults in the schema.
        INSERT INTO publisher_orders (isbn, quantity)
        VALUES (NEW.isbn, 10);
    END IF;
END//

DELIMITER ;

-- Test A (same as original): stock moves to 7, still above the
-- threshold of 5, so NO order is created.
UPDATE books SET quantity = 7 WHERE isbn = '9781234567890';
SELECT * FROM publisher_orders WHERE isbn = '9781234567890';

-- Test B (same as original): stock drops from 7 to 4, below 5,
-- so the trigger creates ONE Pending order for 10 copies.
UPDATE books SET quantity = 4 WHERE isbn = '9781234567890';
SELECT * FROM publisher_orders WHERE isbn = '9781234567890';



  /* The confirm_publisher_order trigger is correct, so it is copied here
   UNCHANGED (so this file runs on its own). The original file had no
   test for it, so a test follows the trigger.
 */

-- Delete it if it already exists, so this can be run again.
DROP TRIGGER IF EXISTS confirm_publisher_order;

DELIMITER //

-- Confirmed, add the ordered copies to the book's stock.
CREATE TRIGGER confirm_publisher_order
AFTER UPDATE ON publisher_orders
FOR EACH ROW
BEGIN
    IF OLD.status = 'Pending'
       AND NEW.status = 'Confirmed' THEN
        UPDATE books
        SET quantity = quantity + NEW.quantity
        WHERE isbn = NEW.isbn;
    END IF;
END //

DELIMITER ;

-- TEST. Find the order that Test B just created (the newest Pending
-- order for this book) and keep its number in @order_to_confirm.
SET @order_to_confirm = (
    SELECT MAX(order_id) FROM publisher_orders
    WHERE isbn = '9781234567890' AND status = 'Pending'
);

-- Confirm it. The trigger should add its 10 copies: 4 + 10 = 14.
UPDATE publisher_orders SET status = 'Confirmed' WHERE order_id = @order_to_confirm;

-- Check: quantity should be 14.
SELECT isbn, title, quantity FROM books WHERE isbn = '9781234567890';

-- Confirm the same order AGAIN. The trigger only reacts to
-- Pending -> Confirmed, so nothing is added twice.
UPDATE publisher_orders SET status = 'Confirmed' WHERE order_id = @order_to_confirm;

-- Check: quantity should still be 14.
SELECT isbn, title, quantity FROM books WHERE isbn = '9781234567890';



-- Test value. Searching an author's name now shows ALL the book's authors.
SET @search_word = 'Omar';

SELECT
    b.isbn,
    b.title,
    -- All authors of this book, joined into one text, A to Z.
    -- If the book has no authors, show 'Not specified'.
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
    -- Stock above 0 means the book can be bought.
    CASE
        WHEN b.quantity > 0 THEN 'Available'
        ELSE 'Out of Stock'
    END AS availability
FROM books b
-- Each book's publisher name.
JOIN publishers p
    ON b.publisher_id = p.publisher_id
-- A book matches if the search word appears in ANY of these.
-- COLLATE makes both sides use the same text rules, which avoids the
-- "Illegal mix of collations" error (same as the original query).
WHERE
    b.isbn COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', @search_word, '%')
    OR b.title COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', @search_word, '%')
    OR b.category COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', @search_word, '%')
    OR p.name COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', @search_word, '%')
    -- Author match: is there at least one author of this book whose
    -- name contains the search word?
    OR EXISTS (
        SELECT 1
        FROM book_authors ba
        WHERE ba.isbn = b.isbn
          AND ba.author_name COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', @search_word, '%')
    );
-- Expected: 1 row, authors = "Ahmed Mohamed, Omar Ali" (both, not just Omar).
