<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Method not allowed';
    exit();
}

$fullname = trim($_POST['fullname'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$age = (int)($_POST['age'] ?? 0);
$gender = trim($_POST['gender'] ?? '');
$username = trim($_POST['username'] ?? '');
$password = (string)($_POST['password'] ?? '');
$phone = trim($_POST['phone'] ?? '');

if ($fullname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo 'Invalid name or email address.';
    exit();
}
if ($age < 10 || $age > 100) {
    echo 'Age must be between 10 and 100.';
    exit();
}
if (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
    echo 'Please select a valid gender.';
    exit();
}
if (strlen($username) < 5 || !preg_match('/^[A-Za-z0-9_]+$/', $username)) {
    echo 'Username must be at least 5 alphanumeric characters.';
    exit();
}
if (strlen($password) < 6) {
    echo 'Password must be at least 6 characters long.';
    exit();
}
if (!preg_match('/^\+91[6-9][0-9]{9}$/', $phone)) {
    echo 'Please enter a valid Indian phone number.';
    exit();
}

$check = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? OR email = ? OR phone = ?');
$check->execute([$username, $email, $phone]);
if ((int)$check->fetchColumn() > 0) {
    echo 'Username, email, or phone number is already registered.';
    exit();
}

$stmt = $pdo->prepare(
    'INSERT INTO users (fullname, email, age, gender, username, password, phone)
     VALUES (?, ?, ?, ?, ?, ?, ?)'
);
$stmt->execute([
    $fullname,
    $email,
    $age,
    $gender,
    $username,
    password_hash($password, PASSWORD_DEFAULT),
    $phone,
]);

echo 'success';
