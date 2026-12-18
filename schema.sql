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

