# Technical Documentation — Library Management System

**Live Demo:** https://library-management-system-satwika.onrender.com/  
**Repository:** https://github.com/Satwika0947/Library-Management-System  
**Author:** [Satwika0947](https://github.com/Satwika0947)

---

## 1. Executive Summary

The **Library Management System** is a role-based web application for managing college library catalogs, student book requests, issue/return approvals, and overdue fine calculation. Built with **PHP 8.2**, **PDO** (supporting both MySQL and SQLite), **HTML5/CSS3**, and **Vanilla JavaScript**, it is containerized with Docker (`php:8.2-apache`) for consistent local and cloud deployment.

This documentation covers architecture, database design, endpoints, security controls, fine calculation logic, deployment instructions, and known trade-offs.

---

## 2. System Architecture

```mermaid
flowchart TD
    Client["Client Browser (HTML5 / CSS3 / JS)"] --> Apache["Apache 2 HTTP Server (.htaccess protected)"]
    Apache --> Auth["Auth Layer (login.php, admin_login.php, signup.php, reset_password.php)"]
    Apache --> Student["Student Views (login_dashboard.php, category_books.php, my_books.php)"]
    Apache --> Admin["Admin Views (Admin_dashboard.php, books.php, users.php, issue_books.php, book_status.php)"]
    Auth --> Core["db.php (PDO, Schema Auto-Init, Helpers)"]
    Student --> Core
    Admin --> Core
    Core --> DB[("MySQL (DB_HOST set) / SQLite (Default)")]
```

### Design Choices
- **Dual-Database Adapter (`db.php`):** Uses MySQL when `DB_HOST` is configured via environment variables, and falls back to SQLite automatically for zero-configuration local demos and container deployments.
- **Auto-Migration & Seeding:** On first connection, `ensure_schema_and_seed()` creates all four tables if absent and seeds demo accounts (`admin`, `student1`, `ananya21`), 24 catalog books across 6 categories, and 2 sample circulation records.
- **Separation of Responsibilities:** Shared concerns (session configuration, authentication guards, HTML escaping, fine calculation) live centrally in `db.php`.

---

## 3. Database Schema & Entity Relationships

```mermaid
erDiagram
    ADMIN {
        int id PK
        string username UK
        string password "bcrypt"
        timestamp created_at
    }
    USERS {
        int id PK
        string fullname
        string email UK
        int age
        string gender
        string username UK
        string password "bcrypt"
        string phone
        timestamp created_at
    }
    BOOKS {
        int id PK
        string book_name
        string author
        string category
        int quantity
        timestamp created_at
    }
    BOOK_REQUESTS {
        int id PK
        string username
        int book_id FK
        string status "Pending|Approved|Rejected|Returned|Cancelled"
        date issue_date
        date return_date
        timestamp created_at
    }
    BOOKS ||--o{ BOOK_REQUESTS : "requested via"
```

### Request State Machine

```mermaid
stateDiagram-v2
    [*] --> Pending: Student submits request
    Pending --> Cancelled: Student cancels
    Pending --> Rejected: Admin rejects
    Pending --> Approved: Admin approves (stock - 1, due = +30d)
    Approved --> Returned: Admin marks returned (stock + 1)
    Cancelled --> [*]
    Rejected --> [*]
    Returned --> [*]
```

---

## 4. Application Routes & Endpoints

### Public & Authentication

| Route | Method | Auth | Purpose |
|---|---|---|---|
| `index.html` | `GET` | None | Landing page, user/admin login, signup, and forgot-password forms |
| `about.php` | `GET` | None | System purpose, features, tech stack, and lending policy |
| `login.php` | `POST` | None | Verifies student credentials via `password_verify()`, regenerates session ID |
| `admin_login.php` | `POST` | None | Verifies admin credentials via `password_verify()`, regenerates session ID |
| `signup.php` | `POST` | None | Validates fields, checks uniqueness, inserts bcrypt-hashed user |
| `reset_password.php` | `POST` | None | Updates password by registered phone number with bcrypt hash |
| `logout.php` | `GET` | Any | Clears session array, expires session cookie, destroys session |

### Student Portal

| Route | Method | Auth | Purpose |
|---|---|---|---|
| `login_dashboard.php` | `GET` | User | Category cards with live title counts and active request badge |
| `category_books.php` | `GET` | User | Displays books for a validated category + live debounced search |
| `search_books.php` | `GET` | User / Admin | Returns filtered HTML table rows for AJAX live search |
| `books.php` | `GET` | User / Admin | Full catalog browser with search filter (and Request buttons for students) |
| `request_book.php` | `POST` / `GET` | User | Validates book existence, stock > 0, and no duplicate active request |
| `cancel_request.php` | `POST` / `GET` | User | Cancels a `Pending` request owned by the signed-in user |
| `my_books.php` | `GET` | User | Shows personal request history, due dates, overdue status, and fines |
| `user_dashboard.php` | `GET` | Any | Legacy compatibility redirect to `login_dashboard.php` |

### Admin Portal

| Route | Method | Auth | Purpose |
|---|---|---|---|
| `Admin_dashboard.php` | `GET` | Admin | Displays KPI summary cards (titles, copies, users, pending, issued/overdue) |
| `books.php` | `GET` / `POST` | Admin | Full catalog view plus form to add new books |
| `users.php` | `GET` | Admin | Lists registered member profiles (excludes password hashes) |
| `issue_books.php` | `GET` | Admin | Lists requests with Pending items prioritized first |
| `approve_book.php` | `POST` / `GET` | Admin | Transactionally approves (stock `-1`, sets 30-day due date) or rejects requests |
| `book_status.php` | `GET` | Admin | Shows circulation records, overdue badges, fines, and return button |
| `return_book.php` | `POST` / `GET` | Admin | Transactionally marks `Approved` request as `Returned` (stock `+1`) |

---

## 5. Overdue Fine Calculation

The `compute_fine(?string $returnDate, string $status): int` helper in `db.php` implements the lending policy:

- Applies only when `status === 'Approved'` and `return_date` is set.
- Standard loan window: **30 days** from approval date.
- If `today <= return_date`, fine is `0` (displayed as `-`).
- Otherwise, fine is `days_overdue × ₹1` using `DateTimeImmutable::diff()`.

Using PHP's `DateTimeImmutable` ensures identical behavior across both MySQL and SQLite (avoiding dialect-specific `DATEDIFF` incompatibilities).

---

## 6. Security Controls & Audit Summary

Issues resolved during the repository review:

1. **Removed Hardcoded Credentials:** Deleted committed InfinityFree MySQL credentials from `db.php`; switched to environment variables (`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`) with SQLite fallback.
2. **Eliminated SQL Injection:** Converted every query across `login.php`, `admin_login.php`, `signup.php`, `category_books.php`, `search_books.php`, `request_book.php`, `cancel_request.php`, `approve_book.php`, `return_book.php`, and `my_books.php` to parameterized PDO statements.
3. **Password Hashing:** Enabled `password_hash($password, PASSWORD_DEFAULT)` on signup/reset/seeding and `password_verify()` on login.
4. **Role-Based Session Protection:** Added missing session guards on `books.php`, `users.php`, `issue_books.php`, `approve_book.php`, `return_book.php`, `book_status.php`, `my_books.php`, `request_book.php`, `cancel_request.php`, `category_books.php`, and `search_books.php`.
5. **Session Hardening:** Configured `httponly` and `samesite=Lax` session cookies, called `session_regenerate_id(true)` on login, and cleared cookies on logout.
6. **XSS Escaping:** Escaped every user- and database-supplied value printed in HTML with `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
7. **Atomic Stock Updates:** Wrapped `approve_book.php` and `return_book.php` inside `beginTransaction()` / `commit()` / `rollBack()` and enforced `quantity > 0` before approving.
8. **HTTP Method & Web Root Hardening:** Switched state-changing actions in the UI to `POST` forms, protected `db.php` and `.sql`/`.sqlite`/`.md` files in `.htaccess`, and disabled directory listing (`Options -Indexes`).
9. **Fixed Broken Legacy Flows:**
   - Removed invalid HTML comment typo `<!-<!--` in `index.html`.
   - Implemented missing `reset_password.php` endpoint so forgot-password actually persists changes.
   - Replaced broken `user_dashboard.php` links with a clean redirect to `login_dashboard.php`.
   - Added missing `Reject` action for admins and `Add Book` form in `books.php`.
   - Fixed `search_books.php` escaping/query handling and prevented `mysqli_error` leakage.
   - Fixed `book_status.php` fine query so pending/returned books never show erroneous fines.
   - Stopped loading `display_errors = 1` in `admin_login.php`.

---

## 7. Deployment Guide

### Docker Container (Render / Local)

- `Dockerfile` uses `php:8.2-apache`, installs `pdo_sqlite` and `pdo_mysql`, enables `mod_rewrite`, lints all PHP files via `php -l`, and keeps SQLite data at `/var/data/library.sqlite` outside the web root.
- `docker-entrypoint.sh` adapts Apache to bind to the platform-supplied `$PORT` environment variable (default `8080`).
- `render.yaml` declares a Free Docker Web Service named `library-management-system`.

### Note on Free-Tier Persistence
On ephemeral free container tiers (like Render Free without a mounted disk), the SQLite file at `/var/data/library.sqlite` resets whenever the container restarts or redeploys, automatically re-seeding the demo accounts and sample catalog. For persistent production storage, attach a Render Disk or provide MySQL credentials via `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`.

---

## 8. Limitations & Roadmap

- **Email OTP Delivery (`mailer.php`):** Signup and forgot-password OTP flows use the **Brevo** (recommended, works on Render Free) or **Resend** HTTPS email API when `BREVO_API_KEY` / `RESEND_API_KEY` and `MAIL_FROM` are configured. When unconfigured, the app falls back to a server-verified demo OTP mode.
- **No CSRF Tokens Yet:** State-changing forms use `POST` and `SameSite=Lax` cookies; adding per-session CSRF tokens is the recommended next security milestone.
- **Admin Book Editing/Deletion:** Admins can add new books; inline edit/delete controls are planned next.
- **No Pagination:** Suitable for small/medium catalogs; large catalogs should add SQL `LIMIT`/`OFFSET` pagination.
- **Database Credentials Rotation:** Because the old InfinityFree database password was previously committed in Git history, that external password should be rotated in the hosting provider's dashboard.
