<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
$username = require_user();

$bookId = 0;
if (isset($_POST['book_id'])) {
    $bookId = (int)$_POST['book_id'];
} elseif (isset($_GET['id'])) {
    $bookId = (int)$_GET['id'];
}

if ($bookId <= 0) {
    header('Location: my_books.php?msg=' . urlencode('Invalid book selected.') . '&type=error');
    exit();
}

$bookStmt = $pdo->prepare('SELECT id, quantity FROM books WHERE id = ? LIMIT 1');
$bookStmt->execute([$bookId]);
$book = $bookStmt->fetch();

if (!$book) {
    header('Location: my_books.php?msg=' . urlencode('Book not found.') . '&type=error');
    exit();
}
if ((int)$book['quantity'] <= 0) {
    header('Location: my_books.php?msg=' . urlencode('This book is currently out of stock.') . '&type=error');
    exit();
}

$check = $pdo->prepare(
    "SELECT COUNT(*) FROM book_requests
     WHERE book_id = ? AND username = ? AND status IN ('Pending', 'Approved')"
);
$check->execute([$bookId, $username]);
if ((int)$check->fetchColumn() > 0) {
    header('Location: my_books.php?msg=' . urlencode('You already have an active request for this book.') . '&type=error');
    exit();
}

$insert = $pdo->prepare("INSERT INTO book_requests (username, book_id, status) VALUES (?, ?, 'Pending')");
$insert->execute([$username, $bookId]);

header('Location: my_books.php?msg=' . urlencode('Book request submitted for admin approval.') . '&type=success');
exit();
