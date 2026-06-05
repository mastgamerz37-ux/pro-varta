<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(false, 'Invalid request method');
}

$input = json_decode(file_get_contents('php://input'), true);
$email = trim($input['email'] ?? '');
$otp = trim($input['otp'] ?? '');

if (empty($email) || empty($otp)) {
    sendJSONResponse(false, 'Email and OTP are required');
}

$otpFile = DATA_PATH . 'temp_otp_' . md5($email) . '.json';

if (!file_exists($otpFile)) {
    sendJSONResponse(false, 'No verification code found. Please request a new one.');
}

$otpData = json_decode(file_get_contents($otpFile), true);

if ($otpData['expires_at'] < time()) {
    unlink($otpFile);
    sendJSONResponse(false, 'Verification code has expired. Please request a new one.');
}

if ($otpData['otp'] !== $otp) {
    sendJSONResponse(false, 'Invalid verification code');
}

// Delete OTP file after successful verification
unlink($otpFile);

sendJSONResponse(true, 'Verification successful');
?>