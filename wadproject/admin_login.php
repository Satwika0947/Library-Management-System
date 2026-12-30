<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html?view=adminLogin');
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = (string)($_POST['password'] ?? '');

if ($username === '' || $password === '') {
    header('Location: index.html?view=adminLogin&msg=' . urlencode('Please enter username and password.'));
    exit();
}

$stmt = $pdo->prepare('SELECT username, password FROM admin WHERE username = ? LIMIT 1');
$stmt->execute([$username]);
$admin = $stmt->fetch();

if ($admin && password_verify($password, $admin['password'])) {
    session_regenerate_id(true);
    $_SESSION['admin'] = $admin['username'];
    header('Location: Admin_dashboard.php');
    exit();
}

header('Location: index.html?view=adminLogin&msg=' . urlencode('Invalid admin credentials.'));
exit();
