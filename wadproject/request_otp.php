<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method not allowed.']);
    exit();
}

$email = strtolower(trim($_POST['email'] ?? ''));
$purpose = ($_POST['purpose'] ?? '') === 'signup' ? 'signup' : 'forgot';

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'message' => 'Please enter a valid email address.']);
    exit();
}

$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$exists = (bool)$stmt->fetch();

if ($purpose === 'signup' && $exists) {
    echo json_encode(['ok' => false, 'message' => 'An account is already registered with that email address.']);
    exit();
}
if ($purpose === 'forgot' && !$exists) {
    echo json_encode(['ok' => false, 'message' => 'No account is registered with that email address.']);
    exit();
}

$otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$_SESSION['otp_' . $purpose] = [
    'email' => $email,
    'hash' => password_hash($otp, PASSWORD_DEFAULT),
    'expires' => time() + 600,
    'verified' => false,
];

$mail = send_otp_email($email, $otp, $purpose);

if ($mail['sent']) {
    echo json_encode([
        'ok' => true,
        'mode' => 'email',
        'message' => 'OTP sent to ' . $email . '. Please check your inbox (and spam folder).',
    ]);
    exit();
}

if ($mail['error'] === 'not_configured') {
    echo json_encode([
        'ok' => true,
        'mode' => 'demo',
        'demo_otp' => $otp,
        'message' => 'Email service is not configured yet (set BREVO_API_KEY and MAIL_FROM in Render). Demo OTP: ' . $otp,
    ]);
    exit();
}

unset($_SESSION['otp_' . $purpose]);
echo json_encode([
    'ok' => false,
    'message' => 'Could not send OTP email right now. Please try again shortly. (' . $mail['error'] . ')',
]);
