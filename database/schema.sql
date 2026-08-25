-- =========================================================
-- Library Management System - Database Schema
-- PUSL2021 Referral Coursework (C1)
-- =========================================================

DROP DATABASE IF EXISTS library_db;
CREATE DATABASE library_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE library_db;

-- ---------------------------------------------------------
-- Application database user (matches config/database.php).
-- Creating it here means a single `mysql -u root -p < schema.sql`
-- run is enough to get the whole app working on any machine —
-- no manual CREATE USER step required.
-- ---------------------------------------------------------
CREATE USER IF NOT EXISTS 'library_user'@'localhost' IDENTIFIED BY 'LibPass_2026!';
GRANT ALL PRIVILEGES ON library_db.* TO 'library_user'@'localhost';
FLUSH PRIVILEGES;

-- ---------------------------------------------------------
-- Table: staff  (system users / librarians who log in)
-- ---------------------------------------------------------
CREATE TABLE staff (
    staff_id      INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100)        NOT NULL,
    username      VARCHAR(50)         NOT NULL UNIQUE,
    password_hash VARCHAR(255)        NOT NULL,
    role          ENUM('admin','librarian') NOT NULL DEFAULT 'librarian',
    created_at    TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Table: members  (library members who borrow books)
-- ---------------------------------------------------------
CREATE TABLE members (
    member_id       INT AUTO_INCREMENT PRIMARY KEY,
    full_name       VARCHAR(100)  NOT NULL,
    email           VARCHAR(120)  NOT NULL UNIQUE,
    phone           VARCHAR(20)   NOT NULL,
    address         VARCHAR(255),
    membership_date DATE          NOT NULL DEFAULT (CURRENT_DATE),
    status          ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Table: books  (book catalogue / stock)
-- ---------------------------------------------------------
CREATE TABLE books (
    book_id           INT AUTO_INCREMENT PRIMARY KEY,
    isbn              VARCHAR(20)   NOT NULL UNIQUE,
    title             VARCHAR(200)  NOT NULL,
    author            VARCHAR(150)  NOT NULL,
    category          VARCHAR(80)   NOT NULL,
    publisher         VARCHAR(120),
    publish_year      YEAR,
    shelf_location    VARCHAR(50),
    total_copies      INT           NOT NULL DEFAULT 1,
    available_copies  INT           NOT NULL DEFAULT 1,
    created_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CHECK (available_copies >= 0 AND available_copies <= total_copies)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Table: loans  (borrow / return transactions)
-- ---------------------------------------------------------
CREATE TABLE loans (
    loan_id      INT AUTO_INCREMENT PRIMARY KEY,
    book_id      INT           NOT NULL,
    member_id    INT           NOT NULL,
    staff_id     INT           NOT NULL,
    issue_date   DATE          NOT NULL DEFAULT (CURRENT_DATE),
    due_date     DATE          NOT NULL,
    return_date  DATE          NULL,
    status       ENUM('borrowed','returned','overdue') NOT NULL DEFAULT 'borrowed',
    fine_amount  DECIMAL(8,2)  NOT NULL DEFAULT 0.00,
    created_at   TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_loans_book   FOREIGN KEY (book_id)   REFERENCES books(book_id)     ON DELETE CASCADE,
    CONSTRAINT fk_loans_member FOREIGN KEY (member_id) REFERENCES members(member_id) ON DELETE CASCADE,
    CONSTRAINT fk_loans_staff  FOREIGN KEY (staff_id)  REFERENCES staff(staff_id)    ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE INDEX idx_books_title   ON books(title);
CREATE INDEX idx_books_author  ON books(author);
CREATE INDEX idx_members_name  ON members(full_name);
CREATE INDEX idx_loans_status  ON loans(status);

-- ---------------------------------------------------------
-- Seed data: default admin account
-- Username: admin   Password: Admin@123  (hashed with PHP password_hash/bcrypt)
-- ---------------------------------------------------------
INSERT INTO staff (full_name, username, password_hash, role) VALUES
('System Administrator', 'admin', '$2y$12$KzhBW3tTWCSizKvKBp56Xem6wnSmzpFcEhODHGpBk4JDZX8hdptVC', 'admin');
-- The hash above corresponds to the plaintext password: Admin@123

-- ---------------------------------------------------------
-- Seed data: a few sample books & members so the system
-- is not empty on first run (optional demo data)
-- ---------------------------------------------------------
INSERT INTO books (isbn, title, author, category, publisher, publish_year, shelf_location, total_copies, available_copies) VALUES
('9780132350884', 'Clean Code', 'Robert C. Martin', 'Software Engineering', 'Prentice Hall', 2008, 'A1-01', 3, 3),
('9780201633610', 'Design Patterns', 'Erich Gamma et al.', 'Software Engineering', 'Addison-Wesley', 1994, 'A1-02', 2, 2),
('9780262033848', 'Introduction to Algorithms', 'Thomas H. Cormen', 'Computer Science', 'MIT Press', 2009, 'B2-05', 2, 2);

INSERT INTO members (full_name, email, phone, address) VALUES
('Nimal Perera', 'nimal.perera@example.com', '0771234567', '12 Galle Road, Colombo'),
('Kamala Silva', 'kamala.silva@example.com', '0779876543', '45 Kandy Road, Kadawatha');
