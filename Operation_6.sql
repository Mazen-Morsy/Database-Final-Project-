/* =====================================================================
   OPERATION 6: SYSTEM REPORTS (Admin only)
   ---------------------------------------------------------------------
   The project asks for 5 reports:
     a) Total sales between a start date and an end date
     b) Top 5 customers in the last 3 months
     c) Top 3 selling books in one category
     d) How many times one book was ordered from its publisher
     e) All publisher orders that are still Pending

   Run this file AFTER the schema and operations 1 to 5.
   ===================================================================== */


-- Tell MySQL to work inside our bookstore database.
USE bookstore;

-- PART A: NEW TABLES
-- Delete these 3 tables if they already exist, so we always start clean.
-- (To run this whole file a second time, first re-run the schema file,
-- because the sample books below would already exist.)
-- Order matters: sale_items points to sales, and sales points to
-- customers, so we delete the "child" tables first.
DROP TABLE IF EXISTS sale_items;
DROP TABLE IF EXISTS sales;
DROP TABLE IF EXISTS customers;


-- TABLE 1: customers
-- One row per registered customer. The columns are exactly the ones
-- Part 2 of the project asks for at sign-up, so the Part 2 teammate
-- can use this same table.
CREATE TABLE customers (
  customer_id      INT AUTO_INCREMENT PRIMARY KEY,   -- unique number per customer, MySQL counts it up by itself
  username         VARCHAR(50)  NOT NULL UNIQUE,     -- login name; UNIQUE means no two customers share it
  password         VARCHAR(255) NOT NULL,            -- 255 long so the website can store a scrambled (hashed) password
  first_name       VARCHAR(50)  NOT NULL,            -- NOT NULL means this box can never be left empty
  last_name        VARCHAR(50)  NOT NULL,
  email            VARCHAR(100) NOT NULL UNIQUE,     -- two accounts cannot use the same email
  phone            VARCHAR(20)  NOT NULL,            -- text, not a number, so a leading 0 is kept
  shipping_address VARCHAR(255) NOT NULL,
  -- Validation rule: an email must contain an @ and a dot after it.
  CONSTRAINT chk_customer_email CHECK (email LIKE '%_@_%._%')
);


-- TABLE 2: sales
-- One row per checkout (one customer buying one cart of books).
-- This is the "order" a customer sees in Part 2 ("view past orders").
CREATE TABLE sales (
  sale_id     INT AUTO_INCREMENT PRIMARY KEY,               -- the order number
  customer_id INT NOT NULL,                                  -- who bought
  sale_date   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,  -- when; if not given, MySQL uses "now"
  -- Link to customers: a sale can only belong to a customer that exists.
  CONSTRAINT fk_sale_customer FOREIGN KEY (customer_id)
    REFERENCES customers(customer_id)
);


-- TABLE 3: sale_items
-- One row per book inside a sale. A sale of 2 different books = 2 rows.
-- We keep this separate from "sales" because one sale can hold many books.
CREATE TABLE sale_items (
  sale_id    INT NOT NULL,             -- which sale this line belongs to
  isbn       VARCHAR(20) NOT NULL,     -- which book was bought
  quantity   INT NOT NULL,             -- how many copies
  unit_price DECIMAL(8,2) NOT NULL,    -- price of ONE copy at the moment of sale.
                                       -- Stored here because the admin can change the
                                       -- book's price later, and old sales must keep
                                       -- the price the customer actually paid.
  -- The same book appears only once per sale (buy 3 copies = quantity 3, not 3 rows).
  PRIMARY KEY (sale_id, isbn),
  -- Validation: you cannot sell 0 or a negative number of copies.
  CONSTRAINT chk_sale_qty   CHECK (quantity > 0),
  -- Validation: price must be above zero.
  CONSTRAINT chk_sale_price CHECK (unit_price > 0),
  -- Link to sales: if a sale is deleted, its lines are deleted with it (CASCADE).
  CONSTRAINT fk_item_sale FOREIGN KEY (sale_id)
    REFERENCES sales(sale_id) ON DELETE CASCADE,
  -- Link to books: you can only sell a book that exists.
  CONSTRAINT fk_item_book FOREIGN KEY (isbn)
    REFERENCES books(isbn)
);



 --PART B: SAMPLE DATA
   ---------------------------------------------------------------------
   /*Dates are written as "X days before today" using
   DATE_SUB(NOW(), INTERVAL X DAY). That way the "last 3 months" report
   still works on the day of the demo, whatever date that is*/
   

-- More books, so every category has something and the Science category
-- has 4 books (needed to prove "Top 3" really cuts one off).
-- Columns in order: isbn, title, publisher_id, pub_year, price, category, quantity, threshold
INSERT INTO books (isbn, title, publisher_id, pub_year, price, category, quantity, threshold) VALUES
('9780000000011', 'Physics Made Simple',       2, 2021, 250.00, 'Science',   30, 5),
('9780000000028', 'Chemistry Basics',          4, 2020, 200.00, 'Science',   15, 5),
('9780000000035', 'Biology of the Cell',       4, 2019, 180.00, 'Science',   12, 4),
('9780000000042', 'History of Ancient Egypt',  3, 2018, 300.00, 'History',   10, 3),
('9780000000059', 'The World Wars',            3, 2022, 220.00, 'History',    8, 3),
('9780000000066', 'Drawing for Beginners',     2, 2023, 150.00, 'Art',       20, 5),
('9780000000073', 'Atlas of the Nile',         1, 2017, 120.00, 'Geography',  9, 2),
('9780000000080', 'Religions of the World',    1, 2016, 100.00, 'Religion',   6, 2);

-- Every book needs at least one author (project page 1).
-- Row notes (kept here, not at line ends, because phpMyAdmin can
-- misread comments placed inside an INSERT):
--   row 1: same author can write several books
--   row 2: a book with two authors
INSERT INTO book_authors (isbn, author_name) VALUES
('9780000000011', 'Hany Fathy'),
('9780000000028', 'Salma Adel'),
('9780000000035', 'Salma Adel'),
('9780000000042', 'Mahmoud Saeed'),
('9780000000059', 'Mahmoud Saeed'),
('9780000000059', 'Rana Kamal'),
('9780000000066', 'Nada Samir'),
('9780000000073', 'Tarek Nabil'),
('9780000000080', 'Youssef Hamdy');

-- 7 customers. Customer 7 (laila) only bought something 4 months ago,
-- so she must NOT appear in "Top 5 of the last 3 months".
-- The password values are placeholders; the Part 2 website will store real hashes.
INSERT INTO customers (customer_id, username, password, first_name, last_name, email, phone, shipping_address) VALUES
(1, 'sara_m',   'hash_placeholder', 'Sara',    'Mostafa', 'sara@mail.com',    '01011111111', 'Smouha, Alexandria'),
(2, 'mona_k',   'hash_placeholder', 'Mona',    'Khaled',  'mona@mail.com',    '01022222222', 'Nasr City, Cairo'),
(3, 'youssef_a','hash_placeholder', 'Youssef', 'Adel',    'youssef@mail.com', '01033333333', 'Dokki, Giza'),
(4, 'karim_s',  'hash_placeholder', 'Karim',   'Samy',    'karim@mail.com',   '01044444444', 'Miami, Alexandria'),
(5, 'nour_h',   'hash_placeholder', 'Nour',    'Hassan',  'nour@mail.com',    '01055555555', 'Tanta, Gharbia'),
(6, 'ali_r',    'hash_placeholder', 'Ali',     'Reda',    'ali@mail.com',     '01066666666', 'Mansoura, Dakahlia'),
(7, 'laila_f',  'hash_placeholder', 'Laila',   'Fouad',   'laila@mail.com',   '01077777777', 'Zamalek, Cairo');

-- 9 sales (checkouts). Columns: sale_id, customer_id, sale_date.
-- Row notes (kept here, not at line ends, because phpMyAdmin can
-- misread comments placed inside an INSERT):
--   row 1: Sara, 5 days ago
--   row 2: Mona, 10 days ago
--   row 3: Youssef, 20 days ago
--   row 4: Karim, 35 days ago
--   row 5: Nour, 50 days ago
--   row 6: Ali, 60 days ago
--   row 7: Sara again, 70 days ago
--   row 8: Laila, 120 days ago (older than 3 months)
--   row 9: Mona again, 80 days ago
INSERT INTO sales (sale_id, customer_id, sale_date) VALUES
(1, 1, DATE_SUB(NOW(), INTERVAL 5   DAY)),
(2, 2, DATE_SUB(NOW(), INTERVAL 10  DAY)),
(3, 3, DATE_SUB(NOW(), INTERVAL 20  DAY)),
(4, 4, DATE_SUB(NOW(), INTERVAL 35  DAY)),
(5, 5, DATE_SUB(NOW(), INTERVAL 50  DAY)),
(6, 6, DATE_SUB(NOW(), INTERVAL 60  DAY)),
(7, 1, DATE_SUB(NOW(), INTERVAL 70  DAY)),
(8, 7, DATE_SUB(NOW(), INTERVAL 120 DAY)),
(9, 2, DATE_SUB(NOW(), INTERVAL 80  DAY));

-- The books inside each sale. Columns: sale_id, isbn, quantity, unit_price.
-- The money for each line = quantity x unit_price (shown in the row notes).
-- Row notes (kept here, not at line ends, because phpMyAdmin can
-- misread comments placed inside an INSERT):
--   row 1: AI book x2        = 800
--   row 2: Physics x1        = 250
--   row 3: Physics x3        = 750
--   row 4: Chemistry x2      = 400
--   row 5: Egypt history x1  = 300
--   row 6: Biology x1        = 180
--   row 7: Drawing x2        = 300
--   row 8: Physics x2        = 500
--   row 9: Atlas x1          = 120
--   row 10: Religions x1      = 100
--   row 11: World Wars x2     = 440
--   row 12: AI book x5        = 2000 (Laila, old sale)
--   row 13: AI book x1        = 400
INSERT INTO sale_items (sale_id, isbn, quantity, unit_price) VALUES
(1, '9781234567890', 2, 400.00),
(1, '9780000000011', 1, 250.00),
(2, '9780000000011', 3, 250.00),
(3, '9780000000028', 2, 200.00),
(3, '9780000000042', 1, 300.00),
(4, '9780000000035', 1, 180.00),
(4, '9780000000066', 2, 150.00),
(5, '9780000000011', 2, 250.00),
(5, '9780000000073', 1, 120.00),
(6, '9780000000080', 1, 100.00),
(7, '9780000000059', 2, 220.00),
(8, '9781234567890', 5, 400.00),
(9, '9781234567890', 1, 400.00);

-- A few extra publisher orders so reports d and e have data even if
-- the Operation 3 trigger did not create any.
-- Columns: isbn, quantity, order_date, status.
-- Row notes (kept here, not at line ends, because phpMyAdmin can
-- misread comments placed inside an INSERT):
--   row 1: old order, already received
--   row 2: still waiting
--   row 3: still waiting
INSERT INTO publisher_orders (isbn, quantity, order_date, status) VALUES
('9781234567890', 10, DATE_SUB(NOW(), INTERVAL 100 DAY), 'Confirmed'),
('9781234567890', 10, DATE_SUB(NOW(), INTERVAL 15  DAY), 'Pending'),
('9780000000011', 10, DATE_SUB(NOW(), INTERVAL 3   DAY), 'Pending');


   -- PART C: THE 5 REPORTS

   /*Each report starts with SET @something = ... lines. Those are the
   admin's "inputs". Change the value, then run the report again.
   Run ONE report at a time.*/
  

/* REPORT A: Total sales in a time period
   Input:  a start date and an end date
   Output: total number of books sold, and total money */

-- Admin input 1: start date. Here: 30 days ago.
-- To type a real date instead, write it like: SET @start_date = '2026-11-01';
SET @start_date = DATE_SUB(CURDATE(), INTERVAL 30 DAY);
-- Admin input 2: end date. Here: today.
SET @end_date   = CURDATE();

SELECT
    @start_date AS from_date,                    -- show the dates back, so the report is clear
    @end_date   AS to_date,
    -- SUM adds up the copies of every sold line. If there were no sales,
    -- SUM gives "nothing" (NULL), so COALESCE turns that into 0.
    COALESCE(SUM(si.quantity), 0)                 AS total_books_sold,
    -- Money of each line = copies x price of one copy. Then add all lines up.
    COALESCE(SUM(si.quantity * si.unit_price), 0) AS total_price
FROM sales s                                     -- "s" is a short nickname for the sales table
JOIN sale_items si                               -- "si" is the nickname for sale_items
    ON si.sale_id = s.sale_id                    -- match every book line to its sale
WHERE s.sale_date >= @start_date                 -- sale happened on or after the start date
  -- "before the day AFTER the end date" so sales made at any hour of the
  -- end date are included (sale_date also holds a time, like 18:30).
  AND s.sale_date <  DATE_ADD(@end_date, INTERVAL 1 DAY);
-- Expected with the sample data: 9 books, 2500.00


/*REPORT B: Top 5 customers of the last 3 months
   Output: customers ranked by how much money they spent, highest first*/

SELECT
    c.customer_id,
    c.username,
    CONCAT(c.first_name, ' ', c.last_name)   AS customer_name,   -- join first + last name with a space
    COUNT(DISTINCT s.sale_id)                AS number_of_orders, -- how many separate checkouts
    SUM(si.quantity * si.unit_price)         AS total_purchase_amount
FROM customers c
JOIN sales s       ON s.customer_id = c.customer_id   -- each customer's sales
JOIN sale_items si ON si.sale_id    = s.sale_id       -- each sale's book lines
-- Keep only sales from the last 3 months (from this exact moment back).
WHERE s.sale_date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
-- Put all rows of the same customer in one group, so SUM adds per customer.
GROUP BY c.customer_id, c.username, c.first_name, c.last_name
-- Biggest spender first. DESC = descending (high to low).
ORDER BY total_purchase_amount DESC
-- Show only the first 5 rows.
LIMIT 5;
-- Expected: Sara 1490, Mona 1150, Youssef 700, Nour 620, Karim 480.
-- Ali (100) is 6th so he is cut. Laila (2000) is older than 3 months so she is out.


/*REPORT C: Top 3 selling books in one category
   Input:  the category
   Output: books ranked by copies sold, highest first*/

-- Admin input: one of Science, Art, Religion, History, Geography.
SET @category = 'Science';

SELECT
    b.isbn,
    b.title,
    b.category,
    SUM(si.quantity) AS total_copies_sold        -- add up all copies of this book ever sold
FROM books b
JOIN sale_items si ON si.isbn = b.isbn           -- every sale line of this book
-- COLLATE tells MySQL which text-comparison rules to use. Without it, phpMyAdmin
-- can fail with "Illegal mix of collations" because the table and the @category
-- box use different rules. (Operation 5 uses the same fix.)
WHERE b.category COLLATE utf8mb4_unicode_ci = @category   -- only books in the chosen category
GROUP BY b.isbn, b.title, b.category             -- one group (one result row) per book
ORDER BY total_copies_sold DESC                  -- best seller first
-- only the top 3
LIMIT 3;
-- Expected for Science: AI book 8, Physics 6, Chemistry 2. Biology (1) is cut.


/* REPORT D: How many times one book was ordered from its publisher
   Input:  the book's ISBN
   Output: the number of replenishment orders for that book*/

-- Admin input: the ISBN to check.
SET @isbn = '9781234567890';

SELECT
    b.isbn,
    b.title,
    COUNT(po.order_id) AS times_ordered          -- count the orders found (0 if none)
FROM books b
-- LEFT JOIN keeps the book even if it has NO orders at all,
-- so the report shows 0 instead of showing nothing.
LEFT JOIN publisher_orders po ON po.isbn = b.isbn
-- COLLATE: same fix as in Report C, avoids the "Illegal mix of collations" error.
WHERE b.isbn COLLATE utf8mb4_unicode_ci = @isbn  -- only the chosen book
GROUP BY b.isbn, b.title;
-- Expected: 2 from the sample data, plus any order that Operation 3's
-- trigger created during testing.



   /*REPORT E: Pending (unconfirmed) publisher orders
   Output: order ID, book ISBN, ordered quantity, order date*/

SELECT
    po.order_id,
    po.isbn,
    po.quantity   AS ordered_quantity,
    po.order_date
FROM publisher_orders po
WHERE po.status = 'Pending'                      -- only orders not confirmed yet
-- oldest first, since they waited the longest
ORDER BY po.order_date;
-- Expected: at least the 2 Pending sample orders.
