<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
$admin = require_admin();

$totalBooks = (int)$pdo->query('SELECT COUNT(*) FROM books')->fetchColumn();
$totalCopies = (int)$pdo->query('SELECT COALESCE(SUM(quantity), 0) FROM books')->fetchColumn();
$totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$pendingCount = (int)$pdo->query("SELECT COUNT(*) FROM book_requests WHERE status = 'Pending'")->fetchColumn();
$approvedRows = $pdo->query("SELECT return_date, status FROM book_requests WHERE status = 'Approved'")->fetchAll();

$issuedCount = count($approvedRows);
$overdueCount = 0;
foreach ($approvedRows as $r) {
    if (compute_fine($r['return_date'], $r['status']) > 0) {
        $overdueCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a class="navbar-brand" href="Admin_dashboard.php">Library Admin Portal</a>
    <nav class="navbar-links">
        <span>Admin: <strong><?= e($admin) ?></strong></span>
        <a href="about.php">About</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<nav class="subnav">
    <a class="active" href="Admin_dashboard.php">Dashboard</a>
    <a href="books.php">Books</a>
    <a href="users.php">Users</a>
    <a href="issue_books.php">Requests</a>
    <a href="book_status.php">Book Status</a>
</nav>

<main class="page-container">
    <div class="page-header">
        <div>
            <h1>Admin Dashboard</h1>
            <p>Live overview of catalog inventory, members, and circulation</p>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-label">Book Titles</div>
            <div class="stat-value"><?= $totalBooks ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Copies in Stock</div>
            <div class="stat-value"><?= $totalCopies ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Registered Users</div>
            <div class="stat-value"><?= $totalUsers ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Pending Requests</div>
            <div class="stat-value"><?= $pendingCount ?></div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Issued / Overdue</div>
            <div class="stat-value"><?= $issuedCount ?> / <?= $overdueCount ?></div>
        </div>
    </div>

    <div class="card-grid">
        <div class="card">
            <div>
                <h3>Books Inventory</h3>
                <p>Browse the complete catalog and add new book titles or stock.</p>
            </div>
            <a class="btn btn-sm" href="books.php">Manage Books</a>
        </div>

        <div class="card">
            <div>
                <h3>Registered Users</h3>
                <p>View student member profiles and contact details.</p>
            </div>
            <a class="btn btn-sm" href="users.php">View Users</a>
        </div>

        <div class="card">
            <div>
                <h3>Issue Requests</h3>
                <p>Approve or reject pending borrow requests with stock validation.</p>
            </div>
            <a class="btn btn-sm" href="issue_books.php">Review Requests (<?= $pendingCount ?>)</a>
        </div>

        <div class="card">
            <div>
                <h3>Book Status &amp; Returns</h3>
                <p>Monitor due dates, overdue fines, and mark books returned.</p>
            </div>
            <a class="btn btn-sm" href="book_status.php">Track Returns</a>
        </div>
    </div>
</main>

<footer class="footer">
    For queries contact: librarysupport@bvrit.ac.in<br>
    <strong>B V Raju Institute of Technology</strong>
</footer>

</body>
</html>
