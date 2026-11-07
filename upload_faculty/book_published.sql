USE gndec_portal;

CREATE TABLE IF NOT EXISTS book_published (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uid VARCHAR(100) NOT NULL,
    book_title VARCHAR(255) NOT NULL,
    published_year INT NOT NULL,
    book_no VARCHAR(100) NULL,
    copyright_year INT NULL,
    no_of_chapters INT NULL,
    author VARCHAR(150) NULL,
    co_authors TEXT NULL,
    book_type VARCHAR(100) NOT NULL,
    isbn VARCHAR(100) NULL,
    languages TEXT NULL,
    published_in TEXT NULL,
    publisher TEXT NULL,
    book_file VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_uid (uid)
);