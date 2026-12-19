/*hn3ml bs push lel publishers*/

INSERT INTO publishers (name, address, phone)
VALUES
('Tech Publications', 'Cairo, Egypt', '01012345678'),
('Knowledge House', 'Alexandria, Egypt', '01112345678'),
('Future Books', 'Giza, Egypt', '01212345678'),
('Modern Science Press', 'Mansoura, Egypt', '01512345678');


--h3ml add l book bec am the admin bro
INSERT INTO books
(isbn, title, publisher_id, pub_year,
 price, category, quantity, threshold)
VALUES
('9781234567890',
 'Introduction to Artificial Intelligence',
 1, 2025, 350.00, 'Science', 20, 5);



 -- then add its authors
 INSERT INTO book_authors (isbn, author_name)
VALUES
('9781234567890', 'Ahmed Mohamed'),
('9781234567890', 'Omar Ali');

/*Why are we doing this?
Because of this relationship:
publishers.publisher_id → books.publisher_id
A book cannot reference a publisher that doesn't exist.*/


--verify 
SELECT
    b.isbn,
    b.title,
    p.name AS publisher,
    b.price,
    b.quantity,
    b.threshold,
    ba.author_name
FROM books b
JOIN publishers p ON b.publisher_id = p.publisher_id
JOIN book_authors ba ON b.isbn = ba.isbn;
/*This query combines information from three tables using JOIN.
You should see the book twice because it has two authors.*/



--more validation
ALTER TABLE books
ADD CONSTRAINT chk_title_not_empty
CHECK (CHAR_LENGTH(TRIM(title)) > 0);

ALTER TABLE publishers
ADD CONSTRAINT chk_publisher_name_not_empty
CHECK (CHAR_LENGTH(TRIM(name)) > 0);





-- 2nd operation

-- search for an existing book
SELECT *
FROM books
WHERE isbn = '9781234567890';


-- u can also search by title
SELECT *
FROM books
WHERE title LIKE '%Artificial Intelligence%';

-- ana el admin wants to change the book's price and stock quantity
UPDATE books
SET price = 400.00,
    quantity = 25
WHERE isbn = '9781234567890';

-- check the results ya zmely
SELECT *
FROM books
WHERE isbn = '9781234567890';

--The admin cannot update the quantity of a book if this update will cause the quantity of a book in stock to be negative.
-- fa hn3ml el constraint da 3shan el admin ma y2drsh y7sl el quantity negative
--We'll create a trigger to enforce this rule

DELIMITER //

CREATE TRIGGER prevent_negative_stock
BEFORE UPDATE ON books
FOR EACH ROW
BEGIN
    IF NEW.quantity < 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Book quantity cannot be negative';
    END IF;
END//

DELIMITER ;

/*SQL statement	Meaning
CREATE TRIGGER	Creates a database trigger
BEFORE UPDATE	Executes before updating a book
ON books	Trigger belongs to the books table
FOR EACH ROW	Checks every affected row
NEW.quantity	The new quantity being submitted
IF NEW.quantity < 0	Checks whether the new quantity is negative
SIGNAL SQLSTATE '45000'	Raises a custom error and rejects the update*/

--test using negative (invalid) quantity)
UPDATE books
SET quantity = -5
WHERE isbn = '9781234567890';
--tb3un hydeek error


--show existed triggers
SHOW TRIGGERS;


-- lw hns7b books lazem n update el quantity w 3mlna el trigger bta3 el negative, dah (b)
-- Show the quantity before the update
SELECT quantity AS quantity_before
FROM books
WHERE isbn = '9781234567890';

-- Deduct 3 sold copies
UPDATE books
SET quantity = quantity - 3
WHERE isbn = '9781234567890';

-- Show the quantity after the update
SELECT quantity AS quantity_after
FROM books
WHERE isbn = '9781234567890';






-- operation 3
-- Example: if the current quantity is 10 and threshold is 5,
-- changing quantity to 7 should NOT create a publisher order.
-- Run only if the current quantity is greater than 7 and threshold is 5.
UPDATE books
SET quantity = 7
WHERE isbn = '9781234567890';

-- Check publisher orders. No new order should have been created by Test A.
SELECT *
FROM publisher_orders
WHERE isbn = '9781234567890';

-- Test B: Move the quantity from ABOVE the threshold to BELOW it.
-- Example: with threshold = 5, changing quantity from 7 to 4
-- SHOULD automatically create a pending order for 10 books.
UPDATE books
SET quantity = 4
WHERE isbn = '9781234567890';

-- Verify that the order was created automatically.
SELECT *
FROM publisher_orders
WHERE isbn = '9781234567890'
ORDER BY order_id DESC;

-- Check the book's current stock.
SELECT isbn, title, quantity, threshold
FROM books
WHERE isbn = '9781234567890';

-- NOTE:
-- If your book's current quantity or threshold differs from the examples,
-- adjust the test values so Test A stays above the threshold and Test B
-- crosses from above the threshold to below it.
--
-- The trigger condition uses < (below), not <= (at or below).
-- A change from above the threshold to exactly the threshold will not
-- create an order.



-- Operation 4: Confirm Publisher Orders
-- AFTER UPDATE trigger on publisher_orders.
-- When an order changes from Pending to Confirmed,
-- the trigger automatically adds the ordered quantity
-- to the corresponding book's stock.
-- Prevents duplicate stock increases.

DELIMITER //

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


-- ============================================
-- Operation 5: Search for Books
-- Allows admins and customers to search by ISBN,
-- title, category, author, or publisher.
-- Returns book details and stock availability.
-- ============================================

SELECT
    b.isbn,
    b.title,
    COALESCE(
        GROUP_CONCAT(DISTINCT ba.author_name SEPARATOR ', '),
        'Not specified'
    ) AS authors,
    p.name AS publisher,
    b.pub_year,
    b.price,
    b.category,
    b.quantity,
    CASE
        WHEN b.quantity > 0 THEN 'Available'
        ELSE 'Out of Stock'
    END AS availability

FROM books b
JOIN publishers p
    ON b.publisher_id = p.publisher_id
LEFT JOIN book_authors ba
    ON b.isbn = ba.isbn

WHERE
    b.isbn COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', ?, '%')
    OR b.title COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', ?, '%')
    OR b.category COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', ?, '%')
    OR ba.author_name COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', ?, '%')
    OR p.name COLLATE utf8mb4_unicode_ci LIKE CONCAT('%', ?, '%')

GROUP BY
    b.isbn, b.title, p.name,
    b.pub_year, b.price, b.category, b.quantity;
