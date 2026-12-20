/*
TEST OPERATION 4: CONFIRM PUBLISHER ORDER
Run after test_operation_3.sql, or ensure a Pending order exists
for the selected ISBN. This test changes order status and stock.
*/
USE bookstore;

SET @order_to_confirm = (
    SELECT MAX(order_id)
    FROM publisher_orders
    WHERE isbn = '9781234567890'
      AND status = 'Pending'
);

-- Inspect the order and current stock before confirmation.
SELECT * FROM publisher_orders WHERE order_id = @order_to_confirm;
SELECT isbn, title, quantity FROM books WHERE isbn = '9781234567890';

-- Confirming should add the ordered quantity to stock.
UPDATE publisher_orders
SET status = 'Confirmed'
WHERE order_id = @order_to_confirm;

SELECT isbn, title, quantity FROM books WHERE isbn = '9781234567890';

-- Repeating the same update must not add the quantity again.
UPDATE publisher_orders
SET status = 'Confirmed'
WHERE order_id = @order_to_confirm;

SELECT isbn, title, quantity FROM books WHERE isbn = '9781234567890';
