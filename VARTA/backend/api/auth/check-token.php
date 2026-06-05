<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJSONResponse(false, 'Invalid request method');
}

$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';

if (empty($authHeader) || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    sendJSONResponse(false, 'No token provided');
}

$token = $matches[1];
$payload = verifyToken($token);

if (!$payload) {
    sendJSONResponse(false, 'Invalid or expired token');
}

$user = getUserById($payload['user_id']);

if (!$user) {
    sendJSONResponse(false, 'User not found');
}

if ($user['banned']) {
    sendJSONResponse(false, 'Account banned');
}

// Update last seen
$users = readJSON('users.json');
foreach ($users as &$u) {
    if ($u['id'] === $user['id']) {
        $u['last_seen'] = date('c');
        break;
    }
}
writeJSON('users.json', $users);

sendJSONResponse(true, 'Token valid', [
    'user' => [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'avatar' => $user['avatar'],
        'verified' => $user['verified'],
        'bio' => $user['bio']
    ]
]);
?>