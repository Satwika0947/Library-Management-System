<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
$username = require_user();

$category = trim($_GET['category'] ?? '');
$allowed = allowed_categories();
if (!in_array($category, $allowed, true)) {
    $category = 'Fiction';
}

$stmt = $pdo->prepare('SELECT id, book_name, author, quantity FROM books WHERE category = ? ORDER BY book_name ASC');
$stmt->execute([$category]);
$books = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($category) ?> Books — Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a class="navbar-brand" href="login_dashboard.php">Library Management System</a>
    <nav class="navbar-links">
        <a href="login_dashboard.php">Dashboard</a>
        <a href="books.php">All Books</a>
        <a href="my_books.php">My Books</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<main class="page-container">
    <div class="page-header">
        <div>
            <h1><?= e($category) ?> Books</h1>
            <p>Search by title or author and request available copies</p>
        </div>
        <a class="btn btn-secondary btn-sm" href="login_dashboard.php">Back to Dashboard</a>
    </div>

    <div class="panel">
        <div class="search-box">
            <input type="text" id="search" placeholder="Search by book title or author..." oninput="searchBooks()">
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Book Name</th>
                        <th>Author</th>
                        <th>Stock</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody id="bookTable">
                    <?php if (empty($books)): ?>
                        <tr><td colspan="5" class="empty-row">No books found in this category.</td></tr>
                    <?php else: ?>
                        <?php foreach ($books as $row): ?>
                            <?php $qty = (int)$row['quantity']; ?>
                            <tr>
                                <td><?= (int)$row['id'] ?></td>
                                <td><?= e($row['book_name']) ?></td>
                                <td><?= e($row['author']) ?></td>
                                <td>
                                    <?php if ($qty > 2): ?>
                                        <span class="badge badge-available"><?= $qty ?> available</span>
                                    <?php elseif ($qty > 0): ?>
                                        <span class="badge badge-low"><?= $qty ?> left</span>
                                    <?php else: ?>
                                        <span class="badge badge-out">Out of Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($qty > 0): ?>
                                        <form action="request_book.php" method="POST" style="margin:0;">
                                            <input type="hidden" name="book_id" value="<?= (int)$row['id'] ?>">
                                            <button type="submit" class="btn btn-sm">Request</button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-sm" disabled>Unavailable</button>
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

<script>
const currentCategory = <?= json_encode($category) ?>;
let searchTimer = null;

function searchBooks() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        const term = document.getElementById("search").value.trim();
        const url = "search_books.php?search=" + encodeURIComponent(term) +
                    "&category=" + encodeURIComponent(currentCategory);
        fetch(url)
            .then(response => response.text())
            .then(html => {
                document.getElementById("bookTable").innerHTML = html;
            });
    }, 180);
}
</script>

<footer class="footer">
    For queries contact: librarysupport@bvrit.ac.in<br>
    <strong>B V Raju Institute of Technology</strong>
</footer>

</body>
</html>
