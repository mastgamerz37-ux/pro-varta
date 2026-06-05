<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/smtp.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(false, 'Invalid request method');
}

$input = json_decode(file_get_contents('php://input'), true);
$name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');
$resend = $input['resend'] ?? false;

if (empty($name) || empty($email)) {
    sendJSONResponse(false, 'Name and email are required');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJSONResponse(false, 'Invalid email format');
}

// Generate 6-digit OTP
$otp = sprintf("%06d", mt_rand(0, 999999));

// Store OTP in temporary file (expires in 5 minutes)
$otpData = [
    'email' => $email,
    'name' => $name,
    'otp' => $otp,
    'created_at' => time(),
    'expires_at' => time() + 300 // 5 minutes
];

$otpFile = DATA_PATH . 'temp_otp_' . md5($email) . '.json';
file_put_contents($otpFile, json_encode($otpData));

// Send email
$emailSent = sendOTPEmail($email, $name, $otp);

if ($emailSent) {
    sendJSONResponse(true, 'Verification code sent to your email');
} else {
    unlink($otpFile);
    sendJSONResponse(false, 'Failed to send verification code. Please try again.');
}
?>