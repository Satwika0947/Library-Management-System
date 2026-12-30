<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Method not allowed';
    exit();
}

$action = $_POST['action'] ?? 'reset';
$email = strtolower(trim($_POST['email'] ?? ''));
$otp = trim($_POST['otp'] ?? '');
$record = $_SESSION['otp_forgot'] ?? null;

if (!$record || !is_array($record)) {
    echo 'Please request an OTP first.';
    exit();
}
if (time() > (int)$record['expires']) {
    unset($_SESSION['otp_forgot']);
    echo 'OTP expired. Please request a new one.';
    exit();
}
if (!hash_equals((string)$record['email'], $email)) {
    echo 'Email address does not match the OTP request.';
    exit();
}

if ($action === 'verify') {
    if ($otp === '' || !password_verify($otp, (string)$record['hash'])) {
        echo 'Invalid OTP.';
        exit();
    }
    $_SESSION['otp_forgot']['verified'] = true;
    echo 'verified';
    exit();
}

// Final password reset step requires server-verified OTP
if (empty($record['verified'])) {
    echo 'Please verify the OTP before resetting your password.';
    exit();
}

$password = (string)($_POST['password'] ?? '');
if (strlen($password) < 6 || preg_match('/\s/', $password)) {
    echo 'Password must be at least 6 characters long with no spaces.';
    exit();
}

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    unset($_SESSION['otp_forgot']);
    echo 'No account found for that email address.';
    exit();
}

$update = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
$update->execute([password_hash($password, PASSWORD_DEFAULT), $user['id']]);
unset($_SESSION['otp_forgot']);

echo 'success';
