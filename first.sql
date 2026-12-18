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




