<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
$username = require_user();

$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: my_books.php?msg=' . urlencode('Invalid request ID.') . '&type=error');
    exit();
}

$stmt = $pdo->prepare(
    "UPDATE book_requests SET status = 'Cancelled' WHERE id = ? AND username = ? AND status = 'Pending'"
);
$stmt->execute([$id, $username]);

if ($stmt->rowCount() > 0) {
    header('Location: my_books.php?msg=' . urlencode('Request cancelled successfully.') . '&type=success');
} else {
    header('Location: my_books.php?msg=' . urlencode('Request could not be cancelled.') . '&type=error');
}
exit();
