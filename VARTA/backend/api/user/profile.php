<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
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

// Calculate stats
$rooms = readJSON('rooms.json');
$messages = readJSON('messages.json');

$roomsCreated = 0;
$roomsJoined = 0;
$userMessages = 0;

foreach ($rooms as $room) {
    if ($room['created_by'] === $user['id']) {
        $roomsCreated++;
    }
}

foreach ($messages as $msg) {
    if ($msg['sender_id'] === $user['id']) {
        $userMessages++;
    }
}

sendJSONResponse(true, 'Profile retrieved', [
    'user' => [
        'id' => $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'bio' => $user['bio'],
        'avatar' => $user['avatar'],
        'verified' => $user['verified'],
        'last_seen' => $user['last_seen'],
        'stats' => [
            'rooms_created' => $roomsCreated,
            'rooms_joined' => $roomsJoined,
            'messages' => $userMessages
        ]
    ]
]);
?>