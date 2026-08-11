-- ============================================================
-- Book Bank Management System - Database Schema
-- IBL 2305: Software Design and Development
-- Module 5: System Implementation
-- Run this in phpMyAdmin (or `mysql -u root -p < schema.sql`)
-- ============================================================

CREATE DATABASE IF NOT EXISTS bookbank_db;
USE bookbank_db;

-- ---------------------------------------------------------
-- Categories
-- ---------------------------------------------------------
CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description VARCHAR(255)
);

-- ---------------------------------------------------------
-- Members  (students / borrowers)
-- ---------------------------------------------------------
CREATE TABLE members (
    member_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20),
    address VARCHAR(255),
    password VARCHAR(255) NOT NULL,          -- stored with password_hash()
    registration_date DATE NOT NULL DEFAULT (CURRENT_DATE),
    status ENUM('active','inactive') NOT NULL DEFAULT 'active'
);

-- ---------------------------------------------------------
-- Librarians / Admin
-- ---------------------------------------------------------
CREATE TABLE librarians (
    librarian_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    designation VARCHAR(100) DEFAULT 'Librarian',
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
);

-- ---------------------------------------------------------
-- Books
-- ---------------------------------------------------------
CREATE TABLE books (
    book_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    author VARCHAR(150) NOT NULL,
    isbn VARCHAR(30),
    category_id INT,
    publisher VARCHAR(150),
    edition VARCHAR(30),
    year INT,
    total_copies INT NOT NULL DEFAULT 1,
    available_copies INT NOT NULL DEFAULT 1,
    status ENUM('available','reserved','borrowed') NOT NULL DEFAULT 'available',
    FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE SET NULL
);

-- ---------------------------------------------------------
-- Loans
-- ---------------------------------------------------------
CREATE TABLE loans (
    loan_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    book_id INT NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE NULL,
    status ENUM('issued','returned','overdue') NOT NULL DEFAULT 'issued',
    fine_amount DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- Reservations
-- ---------------------------------------------------------
CREATE TABLE reservations (
    reservation_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    book_id INT NOT NULL,
    reservation_date DATE NOT NULL DEFAULT (CURRENT_DATE),
    status ENUM('pending','notified','fulfilled','cancelled') NOT NULL DEFAULT 'pending',
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE,
    FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE CASCADE
);

-- ---------------------------------------------------------
-- Transactions (audit trail)
-- ---------------------------------------------------------
CREATE TABLE transactions (
    transaction_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    loan_id INT NULL,
    transaction_type ENUM('issue','return','fine','payment') NOT NULL,
    amount DECIMAL(8,2) NOT NULL DEFAULT 0.00,
    date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE,
    FOREIGN KEY (loan_id) REFERENCES loans(loan_id) ON DELETE SET NULL
);

-- ---------------------------------------------------------
-- Notifications
-- ---------------------------------------------------------
CREATE TABLE notifications (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT NOT NULL,
    message VARCHAR(255) NOT NULL,
    sent_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status ENUM('read','unread') NOT NULL DEFAULT 'unread',
    FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE
);

-- ============================================================
-- Sample seed data so Module 5 can be demoed immediately
-- ============================================================

INSERT INTO categories (category_name, description) VALUES
('Computer Science', 'Programming, software engineering, algorithms'),
('Fiction', 'Novels and short stories'),
('Engineering', 'General engineering references'),
('Business', 'Management, finance, entrepreneurship');

-- NOTE: the demo librarian + member logins are created by running seed.php
-- once in the browser (see README). Their passwords are generated with
-- PHP's password_hash(), not hardcoded here, since bcrypt output differs
-- on every run and a hand-typed hash would not match a known password.

INSERT INTO books (title, author, isbn, category_id, publisher, edition, year, total_copies, available_copies, status) VALUES
('Software Engineering: A Practitioner''s Approach', 'Roger S. Pressman', '9780078022128', 1, 'McGraw Hill', '8th', 2014, 3, 3, 'available'),
('Software Engineering', 'Ian Sommerville', '9780133943030', 1, 'Pearson', '10th', 2015, 2, 2, 'available'),
('The Unified Modeling Language User Guide', 'Grady Booch et al.', '9780321267979', 1, 'Pearson', '2nd', 2005, 1, 0, 'borrowed'),
('Clean Code', 'Robert C. Martin', '9780132350884', 1, 'Prentice Hall', '1st', 2008, 2, 2, 'available'),
('Things Fall Apart', 'Chinua Achebe', '9780385474542', 2, 'Anchor Books', '1st', 1994, 2, 2, 'available');
