<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_admin();

$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$action = ($_POST['action'] ?? 'approve') === 'reject' ? 'reject' : 'approve';

if ($id <= 0) {
    header('Location: issue_books.php?msg=' . urlencode('Invalid request ID.') . '&type=error');
    exit();
}

try {
    $pdo->beginTransaction();

    $reqStmt = $pdo->prepare('SELECT id, book_id, status FROM book_requests WHERE id = ? LIMIT 1');
    $reqStmt->execute([$id]);
    $req = $reqStmt->fetch();

    if (!$req || $req['status'] !== 'Pending') {
        $pdo->rollBack();
        header('Location: issue_books.php?msg=' . urlencode('Request is no longer pending.') . '&type=error');
        exit();
    }

    if ($action === 'reject') {
        $upd = $pdo->prepare("UPDATE book_requests SET status = 'Rejected' WHERE id = ?");
        $upd->execute([$id]);
        $pdo->commit();
        header('Location: issue_books.php?msg=' . urlencode('Request rejected.') . '&type=success');
        exit();
    }

    $bookStmt = $pdo->prepare('SELECT quantity FROM books WHERE id = ? LIMIT 1');
    $bookStmt->execute([(int)$req['book_id']]);
    $book = $bookStmt->fetch();

    if (!$book || (int)$book['quantity'] <= 0) {
        $pdo->rollBack();
        header('Location: issue_books.php?msg=' . urlencode('Cannot approve: book is out of stock.') . '&type=error');
        exit();
    }

    $issueDate = date('Y-m-d');
    $returnDate = date('Y-m-d', strtotime('+30 days'));

    $updReq = $pdo->prepare(
        "UPDATE book_requests SET status = 'Approved', issue_date = ?, return_date = ? WHERE id = ?"
    );
    $updReq->execute([$issueDate, $returnDate, $id]);

    $updQty = $pdo->prepare('UPDATE books SET quantity = quantity - 1 WHERE id = ?');
    $updQty->execute([(int)$req['book_id']]);

    $pdo->commit();
    header('Location: issue_books.php?msg=' . urlencode('Request approved and book issued.') . '&type=success');
    exit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: issue_books.php?msg=' . urlencode('Failed to process request.') . '&type=error');
    exit();
}
