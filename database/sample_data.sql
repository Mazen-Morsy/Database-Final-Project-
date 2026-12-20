/*
BOOKSTORE DATABASE - SAMPLE DATA
Run after 01_schema.sql and 02_operations.sql.
No DROP statements are used. Run once on a fresh schema.
*/
USE bookstore;

-- 1. Publishers (IDs intentionally match the book records below).
INSERT INTO publishers (publisher_id, name, address, phone) VALUES
(1, 'Modern Publishing House', 'Alexandria, Egypt', '034444111'),
(2, 'Knowledge Press', 'Cairo, Egypt', '022222111'),
(3, 'History Books Publishing', 'Giza, Egypt', '023333111'),
(4, 'Science World Publishers', 'Alexandria, Egypt', '035555111');

-- 2. Books. Includes the AI ISBN referenced by the original sales data.
INSERT INTO books
(isbn, title, publisher_id, pub_year, price, category, quantity, threshold)
VALUES
('9781234567890', 'Introduction to Artificial Intelligence', 2, 2024, 400.00, 'Science', 20, 5),
('9780000000011', 'Physics Made Simple', 2, 2021, 250.00, 'Science', 30, 5),
('9780000000028', 'Chemistry Basics', 4, 2020, 200.00, 'Science', 15, 5),
('9780000000035', 'Biology of the Cell', 4, 2019, 180.00, 'Science', 12, 4),
('9780000000042', 'History of Ancient Egypt', 3, 2018, 300.00, 'History', 10, 3),
('9780000000059', 'The World Wars', 3, 2022, 220.00, 'History', 8, 3),
('9780000000066', 'Drawing for Beginners', 2, 2023, 150.00, 'Art', 20, 5),
('9780000000073', 'Atlas of the Nile', 1, 2017, 120.00, 'Geography', 9, 2),
('9780000000080', 'Religions of the World', 1, 2016, 100.00, 'Religion', 6, 2);

-- 3. Authors.
INSERT INTO book_authors (isbn, author_name) VALUES
('9781234567890', 'Omar Ali'),
('9781234567890', 'Ahmed Mohamed'),
('9780000000011', 'Hany Fathy'),
('9780000000028', 'Salma Adel'),
('9780000000035', 'Salma Adel'),
('9780000000042', 'Mahmoud Saeed'),
('9780000000059', 'Mahmoud Saeed'),
('9780000000059', 'Rana Kamal'),
('9780000000066', 'Nada Samir'),
('9780000000073', 'Tarek Nabil'),
('9780000000080', 'Youssef Hamdy');

-- 4. Customers. These placeholder passwords are for report data only,
-- not valid login credentials. Real accounts must use PHP password_hash().
INSERT INTO customers
(customer_id, username, password, first_name, last_name, email, phone, shipping_address)
VALUES
(1, 'sara_m', 'hash_placeholder', 'Sara', 'Mostafa', 'sara@mail.com', '01011111111', 'Smouha, Alexandria'),
(2, 'mona_k', 'hash_placeholder', 'Mona', 'Khaled', 'mona@mail.com', '01022222222', 'Nasr City, Cairo'),
(3, 'youssef_a', 'hash_placeholder', 'Youssef', 'Adel', 'youssef@mail.com', '01033333333', 'Dokki, Giza'),
(4, 'karim_s', 'hash_placeholder', 'Karim', 'Samy', 'karim@mail.com', '01044444444', 'Miami, Alexandria'),
(5, 'nour_h', 'hash_placeholder', 'Nour', 'Hassan', 'nour@mail.com', '01055555555', 'Tanta, Gharbia'),
(6, 'ali_r', 'hash_placeholder', 'Ali', 'Reda', 'ali@mail.com', '01066666666', 'Mansoura, Dakahlia'),
(7, 'laila_f', 'hash_placeholder', 'Laila', 'Fouad', 'laila@mail.com', '01077777777', 'Zamalek, Cairo');

-- 5. Historical sales. Dates are relative so the recent-customer report
-- remains useful when the project is demonstrated.
INSERT INTO sales (sale_id, customer_id, sale_date) VALUES
(1, 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 2, DATE_SUB(NOW(), INTERVAL 10 DAY)),
(3, 3, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(4, 4, DATE_SUB(NOW(), INTERVAL 35 DAY)),
(5, 5, DATE_SUB(NOW(), INTERVAL 50 DAY)),
(6, 6, DATE_SUB(NOW(), INTERVAL 60 DAY)),
(7, 1, DATE_SUB(NOW(), INTERVAL 70 DAY)),
(8, 7, DATE_SUB(NOW(), INTERVAL 120 DAY)),
(9, 2, DATE_SUB(NOW(), INTERVAL 80 DAY));

-- 6. Items in each historical sale. unit_price preserves the sale-time price.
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

-- 7. Publisher orders: one confirmed and two pending examples.
-- Historical Confirmed rows do not fire the confirmation trigger.
INSERT INTO publisher_orders (isbn, quantity, order_date, status) VALUES
('9781234567890', 10, DATE_SUB(NOW(), INTERVAL 100 DAY), 'Confirmed'),
('9781234567890', 10, DATE_SUB(NOW(), INTERVAL 15 DAY), 'Pending'),
('9780000000011', 10, DATE_SUB(NOW(), INTERVAL 3 DAY), 'Pending');

-- 8. Admin account: intentionally not seeded with a fake password.
-- Generate a real hash using PHP password_hash(), then insert:
-- INSERT INTO admins (username, password) VALUES ('admin', '<generated_hash>');
