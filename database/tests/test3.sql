/*
TEST OPERATION 3: AUTOMATIC PUBLISHER REPLENISHMENT
Run only when intentionally testing. It changes book stock.
Requires a fresh sample-data setup or a known test state.
*/
USE bookstore;

-- Check initial stock and threshold for the AI book.
SELECT isbn, title, quantity, threshold
FROM books
WHERE isbn = '9781234567890';

-- Set stock to 7 (threshold is 5): no new order should be created.
UPDATE books SET quantity = 7
WHERE isbn = '9781234567890';

SELECT * FROM publisher_orders
WHERE isbn = '9781234567890'
ORDER BY order_id DESC;

-- Set stock from 7 to 4: one Pending order for 10 copies should appear.
UPDATE books SET quantity = 4
WHERE isbn = '9781234567890';

SELECT * FROM publisher_orders
WHERE isbn = '9781234567890'
ORDER BY order_id DESC;
