<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$backUrl = 'index.html';
if (!empty($_SESSION['admin'])) {
    $backUrl = 'Admin_dashboard.php';
} elseif (!empty($_SESSION['user'])) {
    $backUrl = 'login_dashboard.php';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About — Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a class="navbar-brand" href="<?= e($backUrl) ?>">Library Management System</a>
    <nav class="navbar-links">
        <a href="<?= e($backUrl) ?>">Back</a>
    </nav>
</header>

<main class="page-container">
    <div class="page-header">
        <div>
            <h1>About the System</h1>
            <p>Overview, lending policies, and technical stack</p>
        </div>
    </div>

    <div class="panel">
        <h2>Purpose</h2>
        <p>The Digital Library System streamlines catalog browsing, book issue requests, approval workflows, return tracking, and overdue fine calculation for students and library administrators.</p>
    </div>

    <div class="card-grid" style="margin-bottom: 1.5rem;">
        <div class="panel" style="margin-bottom:0;">
            <h2>Key Features</h2>
            <ul>
                <li>Role-based Student and Admin portals with session protection</li>
                <li>Category browsing and live AJAX search by title or author</li>
                <li>Book request, cancellation, approval, and return workflows</li>
                <li>Automatic inventory updates inside atomic database transactions</li>
                <li>Automatic overdue fine calculation (₹1 per late day after 30 days)</li>
            </ul>
        </div>
        <div class="panel" style="margin-bottom:0;">
            <h2>Technology Stack</h2>
            <ul>
                <li><strong>Frontend:</strong> HTML5, CSS3, Vanilla JavaScript</li>
                <li><strong>Backend:</strong> PHP 8.2 with PDO prepared statements</li>
                <li><strong>Database:</strong> MySQL (configurable) or SQLite (default demo)</li>
                <li><strong>Security:</strong> bcrypt password hashing, XSS escaping, HttpOnly sessions</li>
                <li><strong>Deployment:</strong> Docker container on Render</li>
            </ul>
        </div>
    </div>

    <div class="panel">
        <h2>Lending Policy</h2>
        <ul>
            <li>Standard loan period is <strong>30 days</strong> from the date of approval.</li>
            <li>Overdue fine is <strong>₹1 per day</strong> past the due date.</li>
            <li>Books with zero available stock cannot be requested until returned.</li>
        </ul>
    </div>
</main>

<footer class="footer">
    For queries contact: librarysupport@bvrit.ac.in<br>
    <strong>B V Raju Institute of Technology</strong>
</footer>

</body>
</html>
