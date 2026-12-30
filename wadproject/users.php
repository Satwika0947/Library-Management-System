<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
$admin = require_admin();

$users = $pdo->query(
    'SELECT id, fullname, email, age, gender, username, phone, created_at
     FROM users ORDER BY id ASC'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registered Users — Library Management System</title>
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
    <a class="active" href="users.php">Users</a>
    <a href="issue_books.php">Requests</a>
    <a href="book_status.php">Book Status</a>
</nav>

<main class="page-container">
    <div class="page-header">
        <div>
            <h1>Registered Users</h1>
            <p><?= count($users) ?> member account(s) (passwords are securely hashed and never exposed)</p>
        </div>
    </div>

    <div class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Age</th>
                        <th>Gender</th>
                        <th>Username</th>
                        <th>Phone</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($users)): ?>
                        <tr><td colspan="7" class="empty-row">No users registered yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($users as $row): ?>
                            <tr>
                                <td><?= (int)$row['id'] ?></td>
                                <td><?= e($row['fullname']) ?></td>
                                <td><?= e($row['email']) ?></td>
                                <td><?= (int)$row['age'] ?></td>
                                <td><?= e($row['gender']) ?></td>
                                <td><?= e($row['username']) ?></td>
                                <td><?= e($row['phone']) ?></td>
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
