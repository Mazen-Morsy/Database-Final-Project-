DROP DATABASE IF EXISTS bookstore;
CREATE DATABASE bookstore;
USE bookstore;

CREATE TABLE publishers (
  publisher_id INT AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100) NOT NULL UNIQUE,
  address      VARCHAR(255) NOT NULL,
  phone        VARCHAR(20)  NOT NULL
);

CREATE TABLE books (
  isbn         VARCHAR(20)  PRIMARY KEY,
  title        VARCHAR(200) NOT NULL,
  publisher_id INT NOT NULL,
  pub_year     SMALLINT NOT NULL,
  price        DECIMAL(8,2) NOT NULL,
  category     ENUM('Science','Art','Religion','History','Geography') NOT NULL,
  quantity     INT NOT NULL DEFAULT 0,
  threshold    INT NOT NULL DEFAULT 5,
  CONSTRAINT chk_pub_year  CHECK (pub_year BETWEEN 1000 AND 2100),
  CONSTRAINT chk_price     CHECK (price > 0),
  CONSTRAINT chk_quantity  CHECK (quantity >= 0),
  CONSTRAINT chk_threshold CHECK (threshold >= 0),
  CONSTRAINT fk_book_publisher FOREIGN KEY (publisher_id)
    REFERENCES publishers(publisher_id)
);

-- A book can have one or more authors so we made this table
CREATE TABLE book_authors (
  isbn        VARCHAR(20)  NOT NULL,
  author_name VARCHAR(100) NOT NULL,
  PRIMARY KEY (isbn, author_name),
  CONSTRAINT fk_author_book FOREIGN KEY (isbn)
    REFERENCES books(isbn) ON DELETE CASCADE
);

-- Replenishment orders placed with publishers (used later by the triggers)
CREATE TABLE publisher_orders (
  order_id   INT AUTO_INCREMENT PRIMARY KEY,
  isbn       VARCHAR(20) NOT NULL,
  quantity   INT NOT NULL,
  order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  status     ENUM('Pending','Confirmed') NOT NULL DEFAULT 'Pending',
  CONSTRAINT chk_order_qty CHECK (quantity > 0),
  CONSTRAINT fk_order_book FOREIGN KEY (isbn) REFERENCES books(isbn)
);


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

-- Admin accounts
CREATE TABLE admins (
    admin_id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);


CREATE TABLE sales (
  sale_id     INT AUTO_INCREMENT PRIMARY KEY,               -- the order number
  customer_id INT NOT NULL,                                  -- who bought
  sale_date   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,  -- when; if not given, MySQL uses "now"
  -- Link to customers: a sale can only belong to a customer that exists.
  CONSTRAINT fk_sale_customer FOREIGN KEY (customer_id)
    REFERENCES customers(customer_id)
);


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












-- This table connects each successful payment to its sale

CREATE TABLE payments (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    payment_method ENUM('Card') NOT NULL DEFAULT 'Card',
    payment_status ENUM('Simulated', 'Failed') NOT NULL,
    transaction_reference VARCHAR(100) UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_payment_sale
        FOREIGN KEY (sale_id)
        REFERENCES sales(sale_id)
        ON DELETE CASCADE
);


USE bookstore;

CREATE TABLE carts (
    cart_id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL UNIQUE,

    FOREIGN KEY (customer_id)
        REFERENCES customers(customer_id)
        ON DELETE CASCADE
);

CREATE TABLE cart_items (
    cart_id INT NOT NULL,
    isbn VARCHAR(20) NOT NULL,
    quantity INT NOT NULL DEFAULT 1,

    PRIMARY KEY (cart_id, isbn),    --prevents the same book from being inserted twice as separate items in the same cart. Instead, we update its quantity

    FOREIGN KEY (cart_id)
        REFERENCES carts(cart_id)
        ON DELETE CASCADE,

    FOREIGN KEY (isbn)
        REFERENCES books(isbn)
        ON DELETE CASCADE,

    CHECK (quantity > 0)
);
