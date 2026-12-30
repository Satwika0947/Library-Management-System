<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
$username = require_user();

$counts = [];
$stmt = $pdo->query('SELECT category, COUNT(*) AS cnt FROM books GROUP BY category');
foreach ($stmt->fetchAll() as $row) {
    $counts[$row['category']] = (int)$row['cnt'];
}

$activeReqStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM book_requests WHERE username = ? AND status IN ('Pending', 'Approved')"
);
$activeReqStmt->execute([$username]);
$activeRequests = (int)$activeReqStmt->fetchColumn();

$sections = [
    ['category' => 'Fiction', 'title' => 'Fiction', 'desc' => 'Novels, classics, and contemporary stories.'],
    ['category' => 'Academic', 'title' => 'Academic', 'desc' => 'Core engineering and university textbooks.'],
    ['category' => 'Programming', 'title' => 'Programming', 'desc' => 'Algorithms, Java, Python, and software craft.'],
    ['category' => 'Competitive', 'title' => 'Competitive Exams', 'desc' => 'GATE, GRE, aptitude, and reasoning guides.'],
    ['category' => 'Magazines', 'title' => 'Magazines', 'desc' => 'Technology periodicals and industry digests.'],
    ['category' => 'Journals', 'title' => 'Journals', 'desc' => 'Peer-reviewed research publications.'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard — Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a class="navbar-brand" href="login_dashboard.php">Library Management System</a>
    <nav class="navbar-links">
        <span>Signed in as <strong><?= e($username) ?></strong></span>
        <a href="my_books.php">My Books</a>
        <a href="books.php">All Books</a>
        <a href="about.php">About</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="page-container">
    <div class="page-header">
        <div>
            <h1>Library Sections</h1>
            <p>Browse books by category or manage your active requests</p>
        </div>
        <a class="btn" href="my_books.php">My Books (<?= $activeRequests ?> active)</a>
    </div>

    <div class="card-grid">
        <a class="card-link" href="my_books.php">
            <div class="card">
                <div>
                    <div class="card-meta"><?= $activeRequests ?> Active</div>
                    <h3>My Books &amp; Requests</h3>
                    <p>Check request approvals, due dates, and overdue fines.</p>
                </div>
                <span class="btn btn-sm btn-secondary">Open</span>
            </div>
        </a>

        <?php foreach ($sections as $sec): ?>
            <?php $catCount = $counts[$sec['category']] ?? 0; ?>
            <a class="card-link" href="category_books.php?category=<?= urlencode($sec['category']) ?>">
                <div class="card">
                    <div>
                        <div class="card-meta"><?= $catCount ?> Titles</div>
                        <h3><?= e($sec['title']) ?></h3>
                        <p><?= e($sec['desc']) ?></p>
                    </div>
                    <span class="btn btn-sm">Browse</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</main>

<footer class="footer">
    For queries contact: librarysupport@bvrit.ac.in<br>
    <strong>B V Raju Institute of Technology</strong>
</footer>

</body>
</html>
