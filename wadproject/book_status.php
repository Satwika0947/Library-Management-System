<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
$admin = require_admin();

$msg = trim($_GET['msg'] ?? '');
$msgType = ($_GET['type'] ?? '') === 'success' ? 'alert-success' : 'alert-error';

$rows = $pdo->query(
    'SELECT br.id, br.username, b.book_name, br.status, br.issue_date, br.return_date
     FROM book_requests br
     JOIN books b ON br.book_id = b.id
     ORDER BY br.id DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Status — Library Management System</title>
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
    <a href="Admin_dashboard.php">Dashboard</a>
    <a href="books.php">Books</a>
    <a href="users.php">Users</a>
    <a href="issue_books.php">Requests</a>
    <a class="active" href="book_status.php">Book Status</a>
</nav>

<main class="page-container">
    <div class="page-header">
        <div>
            <h1>Book Status &amp; Returns</h1>
            <p>Track issued books, due dates, and ₹1/day overdue fines</p>
        </div>
    </div>

    <?php if ($msg !== ''): ?>
        <div class="alert <?= $msgType ?>"><?= e($msg) ?></div>
    <?php endif; ?>

    <div class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Book</th>
                        <th>Status</th>
                        <th>Issue Date</th>
                        <th>Due Date</th>
                        <th>Fine</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="8" class="empty-row">No circulation records yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $status = (string)$row['status'];
                            $fineInt = compute_fine($row['return_date'], $status);
                            $badgeClass = $fineInt > 0 ? 'badge-overdue' : 'badge-' . strtolower($status);
                            ?>
                            <tr>
                                <td><?= (int)$row['id'] ?></td>
                                <td><?= e($row['username']) ?></td>
                                <td><?= e($row['book_name']) ?></td>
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
                                    <?php if ($status === 'Approved'): ?>
                                        <form action="return_book.php" method="POST" style="margin:0;">
                                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                            <button type="submit" class="btn btn-sm">Mark Returned</button>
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
