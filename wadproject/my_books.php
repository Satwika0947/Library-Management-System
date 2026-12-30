<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
$username = require_user();

$msg = trim($_GET['msg'] ?? '');
$msgType = ($_GET['type'] ?? '') === 'success' ? 'alert-success' : 'alert-error';

$stmt = $pdo->prepare(
    'SELECT br.id, b.book_name, b.author, br.status, br.issue_date, br.return_date
     FROM book_requests br
     JOIN books b ON br.book_id = b.id
     WHERE br.username = ?
     ORDER BY br.id DESC'
);
$stmt->execute([$username]);
$requests = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Books — Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a class="navbar-brand" href="login_dashboard.php">Library Management System</a>
    <nav class="navbar-links">
        <a href="login_dashboard.php">Dashboard</a>
        <a href="books.php">All Books</a>
        <a class="active" href="my_books.php">My Books</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="page-container">
    <div class="page-header">
        <div>
            <h1>My Books &amp; Requests</h1>
            <p>Signed in as <?= e($username) ?> · Standard loan period is 30 days (₹1/day overdue fine)</p>
        </div>
        <a class="btn btn-secondary btn-sm" href="login_dashboard.php">Browse Categories</a>
    </div>

    <?php if ($msg !== ''): ?>
        <div class="alert <?= $msgType ?>"><?= e($msg) ?></div>
    <?php endif; ?>

    <div class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Author</th>
                        <th>Status</th>
                        <th>Issue Date</th>
                        <th>Due Date</th>
                        <th>Fine</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr><td colspan="7" class="empty-row">You have not requested any books yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($requests as $row): ?>
                            <?php
                            $status = (string)$row['status'];
                            $fineInt = compute_fine($row['return_date'], $status);
                            $badgeClass = 'badge-' . strtolower($status);
                            if ($fineInt > 0) {
                                $badgeClass = 'badge-overdue';
                            }
                            ?>
                            <tr>
                                <td><?= e($row['book_name']) ?></td>
                                <td><?= e($row['author']) ?></td>
                                <td><span class="badge <?= e($badgeClass) ?>"><?= $fineInt > 0 ? 'Overdue' : e($status) ?></span></td>
                                <td class="date-cell"><?= e($row['issue_date'] ?: '-') ?></td>
                                <td class="date-cell"><?= e($row['return_date'] ?: '-') ?></td>
                                <td>
                                    <?php if ($fineInt > 0): ?>
                                        <span class="fine-text">₹<?= $fineInt ?></span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($status === 'Pending'): ?>
                                        <form action="cancel_request.php" method="POST" style="margin:0;"
                                              onsubmit="return confirm('Cancel this book request?');">
                                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                        </form>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<footer class="footer">
    For queries contact: librarysupport@bvrit.ac.in<br>
    <strong>B V Raju Institute of Technology</strong>
</footer>

</body>
</html>
