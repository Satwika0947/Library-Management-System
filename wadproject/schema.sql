-- MySQL Schema for Library Management System
-- Use this file when deploying with MySQL / XAMPP / MariaDB.
-- Note: db.php auto-creates these tables and seeds demo accounts when empty.
-- Default demo accounts created by db.php use bcrypt password_hash():
--   Admin:   admin / Admin@123
--   Student: student1 / Student@123

CREATE DATABASE IF NOT EXISTS library_ms
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE library_ms;

CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    age INT NOT NULL,
    gender VARCHAR(20) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_name VARCHAR(200) NOT NULL,
    author VARCHAR(150) NOT NULL,
    category VARCHAR(60) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS book_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL,
    book_id INT NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    issue_date DATE NULL,
    return_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_request_book FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO books (book_name, author, category, quantity) VALUES
('To Kill a Mockingbird', 'Harper Lee', 'Fiction', 5),
('The Great Gatsby', 'F. Scott Fitzgerald', 'Fiction', 4),
('1984', 'George Orwell', 'Fiction', 6),
('The Alchemist', 'Paulo Coelho', 'Fiction', 0),
('Database System Concepts', 'Abraham Silberschatz', 'Academic', 7),
('Operating System Concepts', 'Peter B. Galvin', 'Academic', 5),
('Computer Networks', 'Andrew S. Tanenbaum', 'Academic', 6),
('Software Engineering', 'Ian Sommerville', 'Academic', 4),
('Clean Code', 'Robert C. Martin', 'Programming', 6),
('Introduction to Algorithms', 'Thomas H. Cormen', 'Programming', 4),
('Head First Java', 'Kathy Sierra', 'Programming', 5),
('Python Crash Course', 'Eric Matthes', 'Programming', 8),
('GATE Computer Science Guide', 'Made Easy Editorial', 'Competitive', 5),
('Quantitative Aptitude', 'R.S. Aggarwal', 'Competitive', 7),
('Verbal & Non-Verbal Reasoning', 'R.S. Aggarwal', 'Competitive', 6),
('Official GRE Super Power Pack', 'ETS', 'Competitive', 3),
('IEEE Spectrum (Vol. 63)', 'IEEE Press', 'Magazines', 4),
('MIT Technology Review', 'MIT Press', 'Magazines', 5),
('Communications of the ACM', 'ACM Publications', 'Magazines', 3),
('Linux Magazine Issue 295', 'Linux New Media', 'Magazines', 4),
('Journal of Network Security', 'Elsevier', 'Journals', 3),
('IEEE Transactions on Software Engineering', 'IEEE Computer Society', 'Journals', 4),
('ACM Computing Surveys', 'ACM Digital Library', 'Journals', 2),
('International Journal of AI Research', 'Springer', 'Journals', 3);
