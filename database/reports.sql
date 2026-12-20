/*
BOOKSTORE DATABASE - ADMIN REPORTS
Run after schema and sample data. Execute one report at a time.
*/
USE bookstore;

-- REPORT A: Total sales between two dates.
SET @start_date = DATE_SUB(CURDATE(), INTERVAL 30 DAY);
SET @end_date = CURDATE();

SELECT
    @start_date AS from_date,
    @end_date AS to_date,
    COALESCE(SUM(si.quantity), 0) AS total_books_sold,
    COALESCE(SUM(si.quantity * si.unit_price), 0) AS total_price
FROM sales s
JOIN sale_items si ON si.sale_id = s.sale_id
WHERE s.sale_date >= @start_date
  AND s.sale_date < DATE_ADD(@end_date, INTERVAL 1 DAY);

-- REPORT B: Top 5 customers in the last 3 months, ranked by spending.
SELECT
    c.customer_id,
    c.username,
    CONCAT(c.first_name, ' ', c.last_name) AS customer_name,
    COUNT(DISTINCT s.sale_id) AS number_of_orders,
    SUM(si.quantity * si.unit_price) AS total_purchase_amount
FROM customers c
JOIN sales s ON s.customer_id = c.customer_id
JOIN sale_items si ON si.sale_id = s.sale_id
WHERE s.sale_date >= DATE_SUB(NOW(), INTERVAL 3 MONTH)
GROUP BY c.customer_id, c.username, c.first_name, c.last_name
ORDER BY total_purchase_amount DESC
LIMIT 5;

-- REPORT C: Top 3 selling books in a selected category.
SET @category = 'Science';

SELECT
    b.isbn,
    b.title,
    b.category,
    SUM(si.quantity) AS total_copies_sold
FROM books b
JOIN sale_items si ON si.isbn = b.isbn
WHERE b.category COLLATE utf8mb4_unicode_ci = @category
GROUP BY b.isbn, b.title, b.category
ORDER BY total_copies_sold DESC
LIMIT 3;

-- REPORT D: Number of replenishment orders for a selected book.
SET @isbn = '9781234567890';

SELECT
    b.isbn,
    b.title,
    COUNT(po.order_id) AS times_ordered
FROM books b
LEFT JOIN publisher_orders po ON po.isbn = b.isbn
WHERE b.isbn COLLATE utf8mb4_unicode_ci = @isbn
GROUP BY b.isbn, b.title;

-- REPORT E: All pending publisher orders.
SELECT
    po.order_id,
    po.isbn,
    b.title,
    po.quantity AS ordered_quantity,
    po.order_date
FROM publisher_orders po
JOIN books b ON b.isbn = po.isbn
WHERE po.status = 'Pending'
ORDER BY po.order_date;
