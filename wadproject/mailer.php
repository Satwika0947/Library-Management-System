<?php
declare(strict_types=1);

/**
 * Zero-dependency HTTPS Email API helper (works on Render Free where SMTP ports are blocked).
 *
 * Supported providers via environment variables:
 *   1. Brevo API  (recommended): BREVO_API_KEY + MAIL_FROM
 *   2. Resend API (alternative): RESEND_API_KEY + MAIL_FROM
 *
 * Optional:
 *   MAIL_FROM_NAME (defaults to "Library Management System")
 */

function mail_is_configured(): bool
{
    $brevoKey = trim((string)(getenv('BREVO_API_KEY') ?: ''));
    $resendKey = trim((string)(getenv('RESEND_API_KEY') ?: ''));
    $fromEmail = trim((string)(getenv('MAIL_FROM') ?: ''));

    return $fromEmail !== '' && ($brevoKey !== '' || $resendKey !== '');
}

/**
 * @return array{sent: bool, provider: string, error: string}
 */
function send_otp_email(string $toEmail, string $otp, string $purpose): array
{
    $brevoKey = trim((string)(getenv('BREVO_API_KEY') ?: ''));
    $resendKey = trim((string)(getenv('RESEND_API_KEY') ?: ''));
    $fromEmail = trim((string)(getenv('MAIL_FROM') ?: ''));
    $fromName = trim((string)(getenv('MAIL_FROM_NAME') ?: 'Library Management System'));

    if ($fromEmail === '' || ($brevoKey === '' && $resendKey === '')) {
        return ['sent' => false, 'provider' => 'none', 'error' => 'not_configured'];
    }

    $actionLabel = $purpose === 'signup' ? 'Verify your email address' : 'Reset your password';
    $subject = 'Library Management System - Your OTP Code';
    $safeOtp = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');
    $safeLabel = htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8');

    $textBody = "Library Management System\n\n"
        . "{$actionLabel}\n"
        . "Your one-time verification code (OTP) is: {$otp}\n\n"
        . "This code expires in 10 minutes. If you did not request this, you can safely ignore this email.";

    $htmlBody = '<div style="font-family:Segoe UI,Arial,sans-serif;max-width:480px;margin:0 auto;padding:24px;border:1px solid #d9d5ca;border-radius:6px;background:#ffffff;color:#1f2429;">'
        . '<h2 style="margin:0 0 8px 0;color:#1e2936;font-size:20px;">Library Management System</h2>'
        . '<p style="margin:0 0 16px 0;color:#5a626a;font-size:14px;">' . $safeLabel . '</p>'
        . '<p style="margin:0 0 12px 0;font-size:14px;">Use the verification code below:</p>'
        . '<div style="font-size:30px;font-weight:700;letter-spacing:6px;color:#24576b;background:#f6f5f1;border:1px solid #d9d5ca;border-radius:6px;padding:14px 18px;text-align:center;margin:0 0 18px 0;">'
        . $safeOtp
        . '</div>'
        . '<p style="margin:0;color:#5a626a;font-size:12px;">This code expires in <strong>10 minutes</strong>. If you did not request this email, please ignore it.</p>'
        . '</div>';

    if ($brevoKey !== '') {
        return send_via_brevo($brevoKey, $fromEmail, $fromName, $toEmail, $subject, $htmlBody, $textBody);
    }

    return send_via_resend($resendKey, $fromEmail, $fromName, $toEmail, $subject, $htmlBody, $textBody);
}

/**
 * @return array{sent: bool, provider: string, error: string}
 */
function send_via_brevo(
    string $apiKey,
    string $fromEmail,
    string $fromName,
    string $toEmail,
    string $subject,
    string $htmlBody,
    string $textBody
): array {
    $payload = json_encode([
        'sender' => ['name' => $fromName, 'email' => $fromEmail],
        'to' => [['email' => $toEmail]],
        'subject' => $subject,
        'htmlContent' => $htmlBody,
        'textContent' => $textBody,
    ]);

    return post_json_email(
        'https://api.brevo.com/v3/smtp/email',
        [
            'Content-Type: application/json',
            'Accept: application/json',
            'api-key: ' . $apiKey,
        ],
        (string)$payload,
        'brevo'
    );
}

/**
 * @return array{sent: bool, provider: string, error: string}
 */
function send_via_resend(
    string $apiKey,
    string $fromEmail,
    string $fromName,
    string $toEmail,
    string $subject,
    string $htmlBody,
    string $textBody
): array {
    $fromHeader = $fromName !== '' ? "{$fromName} <{$fromEmail}>" : $fromEmail;
    $payload = json_encode([
        'from' => $fromHeader,
        'to' => [$toEmail],
        'subject' => $subject,
        'html' => $htmlBody,
        'text' => $textBody,
    ]);

    return post_json_email(
        'https://api.resend.com/emails',
        [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        (string)$payload,
        'resend'
    );
}

/**
 * @param list<string> $headers
 * @return array{sent: bool, provider: string, error: string}
 */
function post_json_email(string $url, array $headers, string $payload, string $provider): array
{
    if (!function_exists('curl_init')) {
        return ['sent' => false, 'provider' => $provider, 'error' => 'cURL extension is not enabled.'];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
    ]);

    $response = curl_exec($ch);
    $curlErr = curl_error($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    if ($response === false) {
        error_log("Email send error ({$provider}): {$curlErr}");
        return ['sent' => false, 'provider' => $provider, 'error' => 'Network error contacting email service.'];
    }

    if ($status >= 200 && $status < 300) {
        return ['sent' => true, 'provider' => $provider, 'error' => ''];
    }

    error_log("Email API HTTP {$status} ({$provider}): {$response}");
    $detail = '';
    $decoded = json_decode($response, true);
    if (is_array($decoded) && !empty($decoded['message'])) {
        $detail = ' ' . trim((string)$decoded['message']);
    } elseif (is_array($decoded) && !empty($decoded['code'])) {
        $detail = ' ' . trim((string)$decoded['code']);
    }
    return ['sent' => false, 'provider' => $provider, 'error' => "Email service returned HTTP {$status}.{$detail}"];
}
