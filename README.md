# Library Management System

A full-stack **Library Management System** built with **PHP 8.2**, **PDO (MySQL / SQLite)**, **HTML5/CSS3**, and **Vanilla JavaScript**, featuring role-based portals for students and administrators, live catalog search, transactional borrow/return workflows, and automated overdue fine calculation.

**Live Demo:** https://library-management-system-satwika.onrender.com/  
**Full Documentation:** [DOCUMENTATION.md](DOCUMENTATION.md)  
**Repository:** [Satwika0947/Library-Management-System](https://github.com/Satwika0947/Library-Management-System)

---

## Demo Credentials

| Role | Username | Password |
|---|---|---|
| **Student / User** | `student1` | `Student@123` |
| **Administrator** | `admin` | `Admin@123` |

> Email OTP verification on signup and password reset supports **real email delivery** via the **Brevo** or **Resend** HTTPS API (configure `BREVO_API_KEY` or `RESEND_API_KEY` + `MAIL_FROM` in Render). When no API key is set, it falls back cleanly to a server-verified demo OTP mode.

---

## Overview

This project digitizes core college library operations:

- **Student Portal:** Browse books by 6 categories (`Fiction`, `Academic`, `Programming`, `Competitive`, `Magazines`, `Journals`), perform debounced live search by title or author, request available copies, cancel pending requests, and track due dates and overdue fines.
- **Admin Portal:** Monitor live KPIs (total titles, copies in stock, registered users, pending requests, issued/overdue count), add new books to the catalog, inspect member profiles, approve/reject borrow requests, and mark books returned.
- **Circulation & Fine Policy:** Approving a request sets a **30-day due date** and decrements stock inside a database transaction. Late returns automatically compute a fine of **₹1 per overdue day**.

---

## Engineering & Security Highlights

Originally developed as a college Web Application Development (WAD) project, the codebase was audited and refactored with production-oriented practices:

| Area | Improvement Implemented |
|---|---|
| **SQL Injection Prevention** | Replaced all interpolated `mysqli` queries with **PDO prepared statements** (`ATTR_EMULATE_PREPARES => false`) |
| **Password Security** | Replaced plaintext passwords with **bcrypt hashing** via `password_hash()` / `password_verify()` |
| **Access Control** | Added `require_user()`, `require_admin()`, and `require_auth()` guards on protected endpoints + `session_regenerate_id(true)` on login |
| **XSS Protection** | Escaped all dynamic HTML output with a centralized `e()` helper (`htmlspecialchars` with `ENT_QUOTES`) |
| **Data Integrity** | Wrapped request approval and book return stock updates in **atomic PDO transactions** to prevent race conditions and negative stock |
| **Secret Management** | Removed hardcoded database credentials; configured via environment variables with a zero-config SQLite fallback |
| **Web Root Hardening** | Stored the SQLite database outside `/var/www/html` (`/var/data/library.sqlite`) and blocked direct HTTP access to `db.php`, `.sql`, and `.md` files via `.htaccess` |
| **Containerization & CI Check** | Packaged with Docker (`php:8.2-apache`), running `php -l` syntax checks on every PHP file during image build |

---

## Tech Stack

- **Backend:** PHP 8.2 (PDO, Sessions, bcrypt)
- **Database:** MySQL / MariaDB (configurable via env vars) or SQLite 3 (default zero-config demo)
- **Frontend:** HTML5, CSS3 (responsive grid & unified design tokens), Vanilla JavaScript (`fetch` API with debounced search)
- **Web Server / Deployment:** Apache 2 inside Docker, hosted on Render

---

## Architecture

```mermaid
flowchart LR
    U["Browser (HTML / CSS / JS)"] -->|HTTP / AJAX| A["Apache + PHP 8.2"]
    A --> Auth["Session Auth & Role Guards (db.php)"]
    Auth --> UserPortal["Student Portal (login_dashboard, category_books, my_books)"]
    Auth --> AdminPortal["Admin Portal (Admin_dashboard, books, users, issue_books, book_status)"]
    UserPortal --> PDO["PDO Prepared Statements & Transactions"]
    AdminPortal --> PDO
    PDO --> DB[("MySQL or SQLite Database")]
```

---

## Database Schema

Four normalized tables (`wadproject/schema.sql`) are auto-created and seeded on first run:

- **`admin`** — `id`, `username` (UNIQUE), `password` (bcrypt hash), `created_at`
- **`users`** — `id`, `fullname`, `email` (UNIQUE), `age`, `gender`, `username` (UNIQUE), `password` (bcrypt hash), `phone`, `created_at`
- **`books`** — `id`, `book_name`, `author`, `category`, `quantity`, `created_at`
- **`book_requests`** — `id`, `username`, `book_id` (FK -> `books.id`), `status` (`Pending` / `Approved` / `Rejected` / `Returned` / `Cancelled`), `issue_date`, `return_date`, `created_at`

---

## Project Structure

```text
Library-Management-System/
├── wadproject/
│   ├── index.html           # Landing, login, signup & password-reset portal
│   ├── style.css            # Unified responsive stylesheet
│   ├── script.js            # Client-side validation, page switching & demo OTP
│   ├── db.php               # PDO connection, auto-schema, seeding & security helpers
│   ├── schema.sql           # Standalone MySQL schema + seed catalog
│   ├── .htaccess            # DirectoryIndex & direct-access protection rules
│   ├── login.php            # Student authentication endpoint
│   ├── admin_login.php      # Admin authentication endpoint
│   ├── signup.php           # Account registration endpoint (server-verified email OTP)
│   ├── mailer.php           # Zero-dependency Brevo / Resend HTTPS email OTP sender
│   ├── request_otp.php      # Server-side email OTP generator & dispatcher
│   ├── reset_password.php   # Server-verified email OTP password reset endpoint
│   ├── logout.php           # Session teardown & cookie cleanup
│   ├── login_dashboard.php  # Student category dashboard
│   ├── category_books.php   # Category view with live debounced AJAX search
│   ├── search_books.php     # Live search HTML partial endpoint
│   ├── request_book.php     # Submit borrow request (checks stock & duplicates)
│   ├── cancel_request.php   # Cancel own pending request
│   ├── my_books.php         # Student request history, due dates & fines
│   ├── Admin_dashboard.php  # Admin KPI summary & navigation
│   ├── books.php            # Catalog browser + admin book creation form
│   ├── users.php            # Admin member directory (passwords excluded)
│   ├── issue_books.php      # Admin request review queue
│   ├── approve_book.php     # Transactional approve / reject handler
│   ├── book_status.php      # Issued / overdue tracking & fine display
│   ├── return_book.php      # Transactional return handler (+1 stock)
│   ├── about.php            # System overview & lending policy
│   └── user_dashboard.php   # Legacy route redirect -> login_dashboard.php
├── Dockerfile               # php:8.2-apache container with PDO extensions & php -l check
├── docker-entrypoint.sh     # Binds Apache to $PORT and prepares SQLite storage
├── render.yaml              # Render blueprint configuration
├── DOCUMENTATION.md         # Detailed technical & API documentation
└── README.md                # Project overview (this file)
```

---

## Run Locally

### Option 1: Docker (Recommended)

```bash
git clone https://github.com/Satwika0947/Library-Management-System.git
cd Library-Management-System
docker build -t library-ms .
docker run -p 8080:8080 library-ms
```

Open `http://localhost:8080` in your browser. Data is automatically initialized using SQLite inside the container.

### Option 2: PHP Built-in Server (SQLite)

```bash
cd Library-Management-System/wadproject
php -S localhost:8000
```

Open `http://localhost:8000`.

### Option 3: XAMPP / WAMP / MySQL

1. Place `wadproject/` inside your web server's `htdocs` folder.
2. Import `wadproject/schema.sql` into MySQL (optional — `db.php` auto-creates tables if `DB_HOST` is set).
3. Configure environment variables:

```env
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=library_ms
DB_USER=root
DB_PASS=your_password
```

---

## Environment Variables

| Variable | Default | Purpose |
|---|---|---|
| `DB_HOST` | *(empty -> SQLite)* | MySQL server hostname |
| `DB_PORT` | `3306` | MySQL port |
| `DB_NAME` | `library_ms` | MySQL database name |
| `DB_USER` | `root` | MySQL username |
| `DB_PASS` | *(empty)* | MySQL password |
| `DB_SQLITE_PATH` | `../data/library.sqlite` | SQLite database file path when `DB_HOST` is unset |
| `ADMIN_USERNAME` | `admin` | Initial seeded admin username |
| `ADMIN_PASSWORD` | `Admin@123` | Initial seeded admin password |
| `BREVO_API_KEY` | *(optional)* | Brevo API key for real email OTP delivery (300 free emails/day) |
| `RESEND_API_KEY` | *(optional)* | Alternative Resend API key for email OTP delivery |
| `MAIL_FROM` | *(optional)* | Verified sender email address (e.g., your Gmail verified in Brevo) |
| `MAIL_FROM_NAME` | `Library Management System` | Display name shown on OTP emails |

---

## Future Enhancements

- Add CSRF tokens to all state-changing `POST` forms
- Add edit/delete book management and pagination for large catalogs
- Replace demo OTP alerts with an email/SMS provider (e.g., PHPMailer / Twilio)
- Add automated PHPUnit tests and GitHub Actions CI workflow
- Attach persistent disk or managed MySQL database for production data retention

---

## Author

**Satwika** — [GitHub @Satwika0947](https://github.com/Satwika0947)  
Institution: B V Raju Institute of Technology (BVRIT)
