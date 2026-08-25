# Library Management System

A full-stack **Library Management System** built with **PHP** and **MySQL**, developed as the
individual Referral Coursework project for **PUSL2021 (Computing Group Project)**.

The system lets library staff manage the book catalogue, member records, and book
borrowing/returning through a secure, database-backed web application with complete
**CRUD** (Create, Read, Update, Delete) functionality across every major entity.

![Dashboard](docs/screenshots/dashboard.png)

## Features

- **Staff authentication** — session-based login/logout with hashed passwords (bcrypt) and CSRF-protected forms.
- **Book catalogue management** — add, search, edit, and delete books, with automatic tracking of total vs. available copies.
- **Member management** — add, search, edit, and delete library members, with active/inactive status.
- **Book loans (borrowing/returning)** — issue a book to a member, return it, automatic overdue detection, and automatic fine calculation (LKR 10/day overdue).
- **Dashboard** — live statistics (titles, total copies, active members, active loans, overdue loans) and recent activity feed.
- **Data integrity & validation** — server-side validation on every form, duplicate checks (ISBN/email), and business-rule guards (e.g. a book or member with active loans cannot be deleted; a book's total copies cannot drop below the number currently on loan).
- **Security** — prepared statements (PDO) throughout to prevent SQL injection, CSRF tokens on all state-changing forms, output escaping to prevent XSS, password hashing.

## Technology Stack

| Layer          | Technology                          |
|----------------|--------------------------------------|
| Language       | PHP 8.4 (procedural, no framework)   |
| Database       | MySQL / MariaDB 10.11                |
| Data access    | PDO (prepared statements)            |
| Frontend       | Hand-written HTML5 + CSS3 (no external UI framework/CDN dependency) |
| Auth           | PHP native sessions + `password_hash()` / `password_verify()` |

## Project Structure

```
library-management-system/
├── auth/                 # Login / logout
│   ├── login.php
│   └── logout.php
├── books/                 # Books CRUD
│   ├── list.php            (Read / search)
│   ├── create.php          (Create)
│   ├── edit.php             (Update)
│   └── delete.php           (Delete)
├── members/                # Members CRUD (same pattern as books/)
├── loans/                   # Borrow / return transactions
│   ├── list.php
│   ├── create.php            (Issue a book)
│   ├── return.php             (Return a book + fine calculation)
│   └── delete.php
├── includes/                 # Shared code
│   ├── auth.php                (session guard)
│   ├── functions.php            (helpers: sanitize, flash messages, CSRF)
│   ├── header.php / footer.php  (shared page layout)
├── config/
│   └── database.php           # PDO connection settings
├── database/
│   └── schema.sql               # Full schema + seed data
├── assets/css/style.css        # Stylesheet
├── docs/screenshots/            # Screenshots used in this README / report
└── index.php                    # Dashboard (home page)
```

## Database Design

The system uses four related tables:

- **staff** — system users who log in and operate the system.
- **members** — library members who borrow books.
- **books** — the book catalogue, tracking `total_copies` and `available_copies`.
- **loans** — one row per borrow transaction, linking a `book`, a `member`, and the `staff`
  member who issued it, with `issue_date`, `due_date`, `return_date`, `status`, and `fine_amount`.

`loans.book_id` and `loans.member_id` are foreign keys, so loan history is preserved and
referential integrity is enforced by the database itself. See `database/schema.sql` for the
full DDL, constraints, and indexes.

## Setup Instructions

### Prerequisites
- PHP 8.0+ with the `pdo_mysql` extension
- MySQL or MariaDB server, running and reachable on `localhost`

### 1. Create the database, app user, and tables (one command)

```bash
mysql -u root -p < database/schema.sql
```

This single command creates the `library_db` database, the `library_user` MySQL account the
app connects with (see `config/database.php`), all tables, and seeds:
- a default admin account (**username:** `admin`, **password:** `Admin@123`)
- a few sample books and members so the app isn't empty on first run

No other database setup step is required — `config/database.php` already matches the
credentials this script creates, so this works unchanged on any machine with MySQL/MariaDB
installed.

### 2. Run the application

Run this from **inside the project's root folder** (the folder containing `index.php`):




**Using Apache/XAMPP/WAMP instead?** Just place the whole project folder anywhere inside
`htdocs` — in a subfolder (`htdocs/library-management-system/index.php`) — and browse to whichever path matches where
you put it (e.g. `http://localhost/library-management-system/auth/login.php`). The app detects
its own URL prefix automatically at runtime (see `computeBaseUrl()` in `includes/functions.php`),
so every link, form, redirect, and stylesheet resolves correctly either way — no server
configuration, virtual hosts, or file moving required.

### 3. Log in

Use the default admin account seeded by `schema.sql`:

- **Username:** `admin`
- **Password:** `Admin@123`

## Screenshots

| Login | Dashboard |
|---|---|
| ![Login](docs/screenshots/login.png) | ![Dashboard](docs/screenshots/dashboard.png) |

| Books Catalogue | Add Book |
|---|---|
| ![Books](docs/screenshots/books_list.png) | ![Add Book](docs/screenshots/add_book_form.png) |

| Members | Issue Book |
|---|---|
| ![Members](docs/screenshots/members_list.png) | ![Issue Book](docs/screenshots/issue_book_form.png) |

## Notes

This project was built as an individual submission for the PUSL2021 Referral Coursework
(Element C1). All CRUD functionality (books, members, loans) was manually tested end-to-end,
including validation errors, duplicate checks, CSRF protection, business-rule guards (e.g.
preventing deletion of records referenced by active loans), and overdue-fine calculation.
