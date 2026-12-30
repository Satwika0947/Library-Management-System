<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_admin();

$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
if ($id <= 0) {
    header('Location: book_status.php?msg=' . urlencode('Invalid request ID.') . '&type=error');
    exit();
}

try {
    $pdo->beginTransaction();

    $reqStmt = $pdo->prepare('SELECT book_id, status FROM book_requests WHERE id = ? LIMIT 1');
    $reqStmt->execute([$id]);
    $req = $reqStmt->fetch();

    if (!$req || $req['status'] !== 'Approved') {
        $pdo->rollBack();
        header('Location: book_status.php?msg=' . urlencode('Only issued books can be marked returned.') . '&type=error');
        exit();
    }

    $updReq = $pdo->prepare("UPDATE book_requests SET status = 'Returned' WHERE id = ?");
    $updReq->execute([$id]);

    $updQty = $pdo->prepare('UPDATE books SET quantity = quantity + 1 WHERE id = ?');
    $updQty->execute([(int)$req['book_id']]);

    $pdo->commit();
    header('Location: book_status.php?msg=' . urlencode('Book marked as returned and stock updated.') . '&type=success');
    exit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header('Location: book_status.php?msg=' . urlencode('Failed to update return status.') . '&type=error');
    exit();
}
