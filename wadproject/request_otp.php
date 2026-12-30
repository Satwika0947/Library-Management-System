<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit();
}

$phone = trim($_POST['phone'] ?? '');
$purpose = ($_POST['purpose'] ?? '') === 'signup' ? 'signup' : 'forgot';

if (!preg_match('/^\+91[6-9][0-9]{9}$/', $phone)) {
    echo json_encode(['ok' => false, 'message' => 'Enter a valid Indian phone number (+91 followed by 10 digits starting with 6-9).']);
    exit();
}

if ($purpose === 'forgot') {
    $stmt = $pdo->prepare('SELECT id FROM users WHERE phone = ? LIMIT 1');
    $stmt->execute([$phone]);
    if (!$stmt->fetch()) {
        echo json_encode(['ok' => false, 'message' => 'No account is registered with that phone number.']);
        exit();
    }
}

$otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$_SESSION['otp_' . $purpose] = [
    'phone' => $phone,
    'hash' => password_hash($otp, PASSWORD_DEFAULT),
    'expires' => time() + 600,
    'verified' => false,
];

echo json_encode([
    'ok' => true,
    'demo_otp' => $otp,
    'message' => 'Demo OTP generated (valid for 10 minutes).',
]);
