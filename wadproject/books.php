<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_auth();

$isAdmin = !empty($_SESSION['admin']);
$categories = allowed_categories();
$msg = '';
$msgType = 'alert-success';

if ($isAdmin && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    $bookName = trim($_POST['book_name'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $quantity = max(0, (int)($_POST['quantity'] ?? 0));

    if ($bookName === '' || $author === '' || !in_array($category, $categories, true)) {
        $msg = 'Please enter a valid title, author, and category.';
        $msgType = 'alert-error';
    } else {
        $insert = $pdo->prepare(
            'INSERT INTO books (book_name, author, category, quantity) VALUES (?, ?, ?, ?)'
        );
        $insert->execute([$bookName, $author, $category, $quantity]);
        $msg = 'Added "' . $bookName . '" to the catalog.';
    }
}

$filter = trim($_GET['q'] ?? '');
if ($filter !== '') {
    $like = '%' . $filter . '%';
    $stmt = $pdo->prepare(
        'SELECT id, book_name, author, category, quantity
         FROM books
         WHERE book_name LIKE ? OR author LIKE ? OR category LIKE ?
         ORDER BY category ASC, book_name ASC'
    );
    $stmt->execute([$like, $like, $like]);
    $books = $stmt->fetchAll();
} else {
    $books = $pdo->query(
        'SELECT id, book_name, author, category, quantity FROM books ORDER BY category ASC, book_name ASC'
    )->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Books Catalog — Library Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="navbar">
    <a class="navbar-brand" href="<?= $isAdmin ? 'Admin_dashboard.php' : 'login_dashboard.php' ?>">
        <?= $isAdmin ? 'Library Admin Portal' : 'Library Management System' ?>
    </a>
    <nav class="navbar-links">
        <?php if ($isAdmin): ?>
            <span>Admin: <strong><?= e($_SESSION['admin']) ?></strong></span>
        <?php else: ?>
            <a href="login_dashboard.php">Dashboard</a>
            <a class="active" href="books.php">All Books</a>
            <a href="my_books.php">My Books</a>
        <?php endif; ?>
        <a href="about.php">About</a>
        <a href="logout.php">Logout</a>
    </nav>
</header>

<?php if ($isAdmin): ?>
<nav class="subnav">
    <a href="Admin_dashboard.php">Dashboard</a>
    <a class="active" href="books.php">Books</a>
    <a href="users.php">Users</a>
    <a href="issue_books.php">Requests</a>
    <a href="book_status.php">Book Status</a>
</nav>
<?php endif; ?>

<main class="page-container">
    <div class="page-header">
        <div>
            <h1>Library Catalog</h1>
            <p><?= count($books) ?> book title(s) listed</p>
        </div>
    </div>

    <?php if ($msg !== ''): ?>
        <div class="alert <?= $msgType ?>"><?= e($msg) ?></div>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
    <div class="panel">
        <h2>Add New Book</h2>
        <form method="POST" action="books.php" class="inline-form">
            <input type="hidden" name="action" value="add">
            <div>
                <label for="book_name">Book Title</label>
                <input type="text" id="book_name" name="book_name" required placeholder="e.g. Designing Data-Intensive Applications">
            </div>
            <div>
                <label for="author">Author</label>
                <input type="text" id="author" name="author" required placeholder="e.g. Martin Kleppmann">
            </div>
            <div>
                <label for="category">Category</label>
                <select id="category" name="category" required>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="quantity">Quantity</label>
                <input type="number" id="quantity" name="quantity" min="0" value="3" required>
            </div>
            <div>
                <button type="submit" class="btn">Add Book</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="panel">
        <form method="GET" action="books.php" class="inline-row search-box">
            <input type="text" name="q" value="<?= e($filter) ?>" placeholder="Search title, author, or category...">
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            <?php if ($filter !== ''): ?>
                <a class="btn btn-secondary btn-sm" href="books.php">Clear</a>
            <?php endif; ?>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Book Name</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Stock</th>
                        <?php if (!$isAdmin): ?><th>Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($books)): ?>
                        <tr><td colspan="<?= $isAdmin ? 5 : 6 ?>" class="empty-row">No books match your search.</td></tr>
                    <?php else: ?>
                        <?php foreach ($books as $row): ?>
                            <?php $qty = (int)$row['quantity']; ?>
                            <tr>
                                <td><?= (int)$row['id'] ?></td>
                                <td><?= e($row['book_name']) ?></td>
                                <td><?= e($row['author']) ?></td>
                                <td><?= e($row['category']) ?></td>
                                <td>
                                    <?php if ($qty > 2): ?>
                                        <span class="badge badge-available"><?= $qty ?> available</span>
                                    <?php elseif ($qty > 0): ?>
                                        <span class="badge badge-low"><?= $qty ?> left</span>
                                    <?php else: ?>
                                        <span class="badge badge-out">Out of Stock</span>
                                    <?php endif; ?>
                                </td>
                                <?php if (!$isAdmin): ?>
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
                                <?php endif; ?>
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
