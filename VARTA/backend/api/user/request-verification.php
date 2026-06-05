<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(false, 'Invalid request method');
}

$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';

if (empty($authHeader) || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    sendJSONResponse(false, 'Unauthorized');
}

$token = $matches[1];
$payload = verifyToken($token);

if (!$payload) {
    sendJSONResponse(false, 'Invalid token');
}

$user = getUserById($payload['user_id']);

if (!$user) {
    sendJSONResponse(false, 'User not found');
}

if ($user['verified']) {
    sendJSONResponse(false, 'You are already verified');
}

$verifications = readJSON('verification.json');

// Check if already requested
foreach ($verifications as $req) {
    if ($req['user_id'] === $user['id'] && $req['status'] === 'pending') {
        sendJSONResponse(false, 'Verification request already pending');
    }
}

// Create verification request
$verifications[] = [
    'id' => generateId(),
    'user_id' => $user['id'],
    'name' => $user['name'],
    'email' => $user['email'],
    'status' => 'pending',
    'created_at' => date('c')
];

writeJSON('verification.json', $verifications);

sendJSONResponse(true, 'Verification request submitted');
?>