<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_auth();

$search = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$like = '%' . $search . '%';

if ($category !== '' && in_array($category, allowed_categories(), true)) {
    $stmt = $pdo->prepare(
        'SELECT id, book_name, author, quantity
         FROM books
         WHERE category = ? AND (book_name LIKE ? OR author LIKE ?)
         ORDER BY book_name ASC'
    );
    $stmt->execute([$category, $like, $like]);
} else {
    $stmt = $pdo->prepare(
        'SELECT id, book_name, author, quantity
         FROM books
         WHERE book_name LIKE ? OR author LIKE ?
         ORDER BY book_name ASC'
    );
    $stmt->execute([$like, $like]);
}

$books = $stmt->fetchAll();

if (empty($books)) {
    echo '<tr><td colspan="5" class="empty-row">No matching books found.</td></tr>';
    exit();
}

foreach ($books as $row) {
    $id = (int)$row['id'];
    $qty = (int)$row['quantity'];
    if ($qty > 2) {
        $badge = '<span class="badge badge-available">' . $qty . ' available</span>';
    } elseif ($qty > 0) {
        $badge = '<span class="badge badge-low">' . $qty . ' left</span>';
    } else {
        $badge = '<span class="badge badge-out">Out of Stock</span>';
    }

    if ($qty > 0) {
        $action = '<form action="request_book.php" method="POST" style="margin:0;">'
            . '<input type="hidden" name="book_id" value="' . $id . '">'
            . '<button type="submit" class="btn btn-sm">Request</button></form>';
    } else {
        $action = '<button type="button" class="btn btn-sm" disabled>Unavailable</button>';
    }

    echo '<tr>'
        . '<td>' . $id . '</td>'
        . '<td>' . e($row['book_name']) . '</td>'
        . '<td>' . e($row['author']) . '</td>'
        . '<td>' . $badge . '</td>'
        . '<td>' . $action . '</td>'
        . '</tr>';
}
