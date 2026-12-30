<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html?view=login');
    exit();
}

$identifier = trim($_POST['username'] ?? '');
$password = (string)($_POST['password'] ?? '');

if ($identifier === '' || $password === '') {
    header('Location: index.html?view=login&msg=' . urlencode('Please enter both username/email and password.'));
    exit();
}

$stmt = $pdo->prepare('SELECT username, password FROM users WHERE username = ? OR email = ? LIMIT 1');
$stmt->execute([$identifier, strtolower($identifier)]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    $_SESSION['user'] = $user['username'];
    header('Location: login_dashboard.php');
    exit();
}

header('Location: index.html?view=login&msg=' . urlencode('Invalid username or password.'));
exit();
