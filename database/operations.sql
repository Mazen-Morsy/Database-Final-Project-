-- OPERATION 2: Prevent negative book stock.
DROP TRIGGER IF EXISTS prevent_negative_stock;

DELIMITER //

CREATE TRIGGER prevent_negative_stock

-- BEFORE UPDATE means the trigger executes BEFORE
-- any update is applied to the books table.
BEFORE UPDATE ON books
-- The trigger executes separately for every updated row.
FOR EACH ROW
BEGIN
   -- NEW.quantity represents the proposed stock quantity
    -- after the update.
    -- Check whether the new quantity is negative.
    IF NEW.quantity < 0 THEN
            -- Raise a custom database error.
        -- SQLSTATE 45000 represents a user-defined exception.
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Book stock cannot be negative';
    END IF;
END //

DELIMITER ;


-- OPERATION 3: When stock crosses from at/above threshold to below it,
-- Automatically create a publisher replenishment order
-- when a book's stock drops below its threshold.
DROP TRIGGER IF EXISTS auto_order_from_publisher;
DELIMITER //
CREATE TRIGGER auto_order_from_publisher
AFTER UPDATE ON books -- Executes after updating the books table.
FOR EACH ROW -- Executes once for each affected row
BEGIN
    -- Compare the old stock with the old threshold.
    -- Also compare the new stock with the new threshold.
    --
    -- OLD.quantity >= OLD.threshold:
    -- The stock was at or above the threshold before updating.
    --
    -- NEW.quantity < NEW.threshold:
    -- The stock is now below the threshold.
    IF OLD.quantity >= OLD.threshold
       AND NEW.quantity < NEW.threshold THEN
       -- Creates a new publisher order
       -- The status automatically becomes Pending
        INSERT INTO publisher_orders (isbn, quantity)
                -- Use the updated book's ISBN
        -- and request 10 additional copies.
        VALUES (NEW.isbn, 10);
    END IF;
END //
DELIMITER ;

-- OPERATION 4: Add ordered copies to stock only on Pending -> Confirmed.
DROP TRIGGER IF EXISTS confirm_publisher_order;
DELIMITER //
CREATE TRIGGER confirm_publisher_order
AFTER UPDATE ON publisher_orders -- Executes after updating the publisher_order table.
FOR EACH ROW  -- Executes once for each affected row
BEGIN
    -- Checks that the order status has changed from Pending to Confirmed
    -- we check OLD and NEW to prevent adding the same ordered quantity multiple times when an already confirmed order is updated again.
    IF OLD.status = 'Pending'
       AND NEW.status = 'Confirmed' THEN
        UPDATE books
        -- Updates the corresponding book's quantity.
        SET quantity = quantity + NEW.quantity
        WHERE isbn = NEW.isbn;
    END IF;
END //
DELIMITER ;

-- OPERATION 5: Search by ISBN, title, category, author, or publisher.
-- This standalone phpMyAdmin version uses @search_word.
-- In PHP, use five ? placeholders and bind the same keyword five times.
SET @search_word = '';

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
