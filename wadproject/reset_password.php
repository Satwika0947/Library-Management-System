<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Method not allowed';
    exit();
}

$phone = trim($_POST['phone'] ?? '');
$password = (string)($_POST['password'] ?? '');

if (!preg_match('/^\+91[6-9][0-9]{9}$/', $phone)) {
    echo 'Invalid phone number.';
    exit();
}
if (strlen($password) < 6) {
    echo 'Password must be at least 6 characters long.';
    exit();
}

$stmt = $pdo->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1');
$stmt->execute([$phone]);
$user = $stmt->fetch();

if (!$user) {
    echo 'No account found for that phone number.';
    exit();
}

$update = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
$update->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);

echo 'success';
