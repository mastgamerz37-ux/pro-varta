<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/helpers.php';
require_once __DIR__ . '/../../config/smtp.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(false, 'Invalid request method');
}

$input = json_decode(file_get_contents('php://input'), true);
$email = trim($input['email'] ?? '');

if (empty($email)) {
    sendJSONResponse(false, 'Email is required');
}

$user = getUserByEmail($email);

if (!$user) {
    sendJSONResponse(false, 'Email not found');
}

// Generate reset token
$resetToken = bin2hex(random_bytes(32));
$resetData = [
    'email' => $email,
    'token' => $resetToken,
    'created_at' => time(),
    'expires_at' => time() + 3600 // 1 hour
];

$resetFile = DATA_PATH . 'reset_' . md5($email) . '.json';
file_put_contents($resetFile, json_encode($resetData));

// Send reset email
$emailSent = sendResetPasswordEmail($email, $user['name'], $resetToken);

if ($emailSent) {
    sendJSONResponse(true, 'Password reset link sent to your email');
} else {
    unlink($resetFile);
    sendJSONResponse(false, 'Failed to send reset email');
}
?>