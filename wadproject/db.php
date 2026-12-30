<?php
/**
 * Database connection & shared security/helper utilities.
 *
 * Supports two backends via environment variables:
 *   - MySQL:  set DB_HOST, DB_NAME, DB_USER, DB_PASS (and optional DB_PORT)
 *   - SQLite: default zero-config fallback stored at DB_SQLITE_PATH
 *             (or ../data/library.sqlite relative to this file)
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function get_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: '';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    if ($host !== '') {
        $port = getenv('DB_PORT') ?: '3306';
        $dbName = getenv('DB_NAME') ?: 'library_ms';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASS') ?: '';
        $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, $options);
        ensure_schema_and_seed($pdo, 'mysql');
    } else {
        $sqlitePath = getenv('DB_SQLITE_PATH') ?: dirname(__DIR__) . '/data/library.sqlite';
        $dir = dirname($sqlitePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $pdo = new PDO('sqlite:' . $sqlitePath, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON;');
        ensure_schema_and_seed($pdo, 'sqlite');
    }

    return $pdo;
}

function ensure_schema_and_seed(PDO $pdo, string $driver): void
{
    if ($driver === 'mysql') {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admin (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(50) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        $pdo->exec("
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
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS books (
                id INT AUTO_INCREMENT PRIMARY KEY,
                book_name VARCHAR(200) NOT NULL,
                author VARCHAR(150) NOT NULL,
                category VARCHAR(60) NOT NULL,
                quantity INT NOT NULL DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
        $pdo->exec("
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
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS admin (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                fullname TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                age INTEGER NOT NULL,
                gender TEXT NOT NULL,
                username TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                phone TEXT NOT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS books (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                book_name TEXT NOT NULL,
                author TEXT NOT NULL,
                category TEXT NOT NULL,
                quantity INTEGER NOT NULL DEFAULT 0,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            );
        ");
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS book_requests (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username TEXT NOT NULL,
                book_id INTEGER NOT NULL,
                status TEXT NOT NULL DEFAULT 'Pending',
                issue_date TEXT NULL,
                return_date TEXT NULL,
                created_at TEXT DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE
            );
        ");
    }

    // Seed default admin account if missing
    if ((int)$pdo->query('SELECT COUNT(*) FROM admin')->fetchColumn() === 0) {
        $adminUser = getenv('ADMIN_USERNAME') ?: 'admin';
        $adminPass = getenv('ADMIN_PASSWORD') ?: 'Admin@123';
        $stmt = $pdo->prepare('INSERT INTO admin (username, password) VALUES (?, ?)');
        $stmt->execute([$adminUser, password_hash($adminPass, PASSWORD_DEFAULT)]);
    }

    // Seed demo student account if missing
    if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        $stmt = $pdo->prepare(
            'INSERT INTO users (fullname, email, age, gender, username, password, phone)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            'Aarav Sharma',
            'student1@gmail.com',
            20,
            'Male',
            'student1',
            password_hash('Student@123', PASSWORD_DEFAULT),
            '+919876543210',
        ]);
        $stmt->execute([
            'Ananya Reddy',
            'ananya21@gmail.com',
            21,
            'Female',
            'ananya21',
            password_hash('Library@123', PASSWORD_DEFAULT),
            '+919876543211',
        ]);
    }

    // Seed catalog books if empty
    if ((int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn() === 0) {
        $books = [
            // Fiction
            ['To Kill a Mockingbird', 'Harper Lee', 'Fiction', 5],
            ['The Great Gatsby', 'F. Scott Fitzgerald', 'Fiction', 4],
            ['1984', 'George Orwell', 'Fiction', 6],
            ['The Alchemist', 'Paulo Coelho', 'Fiction', 0],
            // Academic
            ['Database System Concepts', 'Abraham Silberschatz', 'Academic', 7],
            ['Operating System Concepts', 'Peter B. Galvin', 'Academic', 5],
            ['Computer Networks', 'Andrew S. Tanenbaum', 'Academic', 6],
            ['Software Engineering', 'Ian Sommerville', 'Academic', 4],
            // Programming
            ['Clean Code', 'Robert C. Martin', 'Programming', 6],
            ['Introduction to Algorithms', 'Thomas H. Cormen', 'Programming', 4],
            ['Head First Java', 'Kathy Sierra', 'Programming', 5],
            ['Python Crash Course', 'Eric Matthes', 'Programming', 8],
            // Competitive
            ['GATE Computer Science Guide', 'Made Easy Editorial', 'Competitive', 5],
            ['Quantitative Aptitude', 'R.S. Aggarwal', 'Competitive', 7],
            ['Verbal & Non-Verbal Reasoning', 'R.S. Aggarwal', 'Competitive', 6],
            ['Official GRE Super Power Pack', 'ETS', 'Competitive', 3],
            // Magazines
            ['IEEE Spectrum (Vol. 63)', 'IEEE Press', 'Magazines', 4],
            ['MIT Technology Review', 'MIT Press', 'Magazines', 5],
            ['Communications of the ACM', 'ACM Publications', 'Magazines', 3],
            ['Linux Magazine Issue 295', 'Linux New Media', 'Magazines', 4],
            // Journals
            ['Journal of Network Security', 'Elsevier', 'Journals', 3],
            ['IEEE Transactions on Software Engineering', 'IEEE Computer Society', 'Journals', 4],
            ['ACM Computing Surveys', 'ACM Digital Library', 'Journals', 2],
            ['International Journal of AI Research', 'Springer', 'Journals', 3],
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO books (book_name, author, category, quantity) VALUES (?, ?, ?, ?)'
        );
        foreach ($books as $b) {
            $stmt->execute($b);
        }
    }

    // Seed two realistic requests for demo visibility
    if ((int)$pdo->query('SELECT COUNT(*) FROM book_requests')->fetchColumn() === 0) {
        $overdueIssue = date('Y-m-d', strtotime('-35 days'));
        $overdueReturn = date('Y-m-d', strtotime('-5 days'));

        $stmt = $pdo->prepare(
            'INSERT INTO book_requests (username, book_id, status, issue_date, return_date)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute(['student1', 9, 'Approved', $overdueIssue, $overdueReturn]);
        $stmt->execute(['ananya21', 5, 'Pending', null, null]);
    }
}

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function require_user(): string
{
    if (empty($_SESSION['user'])) {
        header('Location: index.html?view=login');
        exit();
    }
    return (string)$_SESSION['user'];
}

function require_admin(): string
{
    if (empty($_SESSION['admin'])) {
        header('Location: index.html?view=adminLogin');
        exit();
    }
    return (string)$_SESSION['admin'];
}

function require_auth(): void
{
    if (empty($_SESSION['user']) && empty($_SESSION['admin'])) {
        header('Location: index.html');
        exit();
    }
}

function compute_fine(?string $returnDate, string $status): int
{
    if ($status !== 'Approved' || empty($returnDate)) {
        return 0;
    }
    $today = new DateTimeImmutable('today');
    $due = DateTimeImmutable::createFromFormat('Y-m-d', substr($returnDate, 0, 10));
    if (!$due || $today <= $due) {
        return 0;
    }
    return (int)$due->diff($today)->days;
}

function format_fine(?string $returnDate, string $status): string
{
    $fine = compute_fine($returnDate, $status);
    return $fine > 0 ? '₹' . $fine : '-';
}

function allowed_categories(): array
{
    return ['Fiction', 'Academic', 'Programming', 'Competitive', 'Magazines', 'Journals'];
}

$pdo = get_db();
