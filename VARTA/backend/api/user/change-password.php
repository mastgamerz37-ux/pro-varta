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

$input = json_decode(file_get_contents('php://input'), true);
$oldPassword = $input['old_password'] ?? '';
$newPassword = $input['new_password'] ?? '';

if (empty($oldPassword) || empty($newPassword)) {
    sendJSONResponse(false, 'All fields are required');
}

if (strlen($newPassword) < 6) {
    sendJSONResponse(false, 'New password must be at least 6 characters');
}

$users = readJSON('users.json');
$updated = false;

foreach ($users as &$user) {
    if ($user['id'] === $payload['user_id']) {
        if (!password_verify($oldPassword, $user['password'])) {
            sendJSONResponse(false, 'Current password is incorrect');
        }
        $user['password'] = password_hash($newPassword, PASSWORD_BCRYPT);
        $updated = true;
        break;
    }
}

if ($updated) {
    writeJSON('users.json', $users);
    sendJSONResponse(true, 'Password updated successfully');
} else {
    sendJSONResponse(false, 'User not found');
}
?>