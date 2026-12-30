<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
$admin = require_admin();

$msg = trim($_GET['msg'] ?? '');
$msgType = ($_GET['type'] ?? '') === 'success' ? 'alert-success' : 'alert-error';

$requests = $pdo->query(
    'SELECT br.id, b.book_name, b.quantity, br.username, br.status
     FROM book_requests br
     JOIN books b ON br.book_id = b.id
     ORDER BY CASE WHEN br.status = \'Pending\' THEN 0 ELSE 1 END, br.id DESC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Requests — Library Management System</title>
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
    <a class="active" href="issue_books.php">Requests</a>
    <a href="book_status.php">Book Status</a>
</nav>

<main class="page-container">
    <div class="page-header">
        <div>
            <h1>Book Requests</h1>
            <p>Approve pending requests to issue books for 30 days, or reject if unavailable</p>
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
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($requests)): ?>
                        <tr><td colspan="6" class="empty-row">No book requests found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($requests as $row): ?>
                            <?php $status = (string)$row['status']; ?>
                            <tr>
                                <td><?= (int)$row['id'] ?></td>
                                <td><?= e($row['username']) ?></td>
                                <td><?= e($row['book_name']) ?></td>
                                <td><?= (int)$row['quantity'] ?></td>
                                <td><span class="badge badge-<?= e(strtolower($status)) ?>"><?= e($status) ?></span></td>
                                <td>
                                    <?php if ($status === 'Pending'): ?>
                                        <div class="actions-cell">
                                            <form action="approve_book.php" method="POST">
                                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                                <input type="hidden" name="action" value="approve">
                                                <button type="submit" class="btn btn-success btn-sm"
                                                    <?= (int)$row['quantity'] <= 0 ? 'disabled' : '' ?>>Approve</button>
                                            </form>
                                            <form action="approve_book.php" method="POST"
                                                  onsubmit="return confirm('Reject this request?');">
                                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit" class="btn btn-danger btn-sm">Reject</button>
                                            </form>
                                        </div>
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
