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

$roomId = $_GET['room_id'] ?? '';

if (empty($roomId)) {
    sendJSONResponse(false, 'Room ID required');
}

$rooms = readJSON('rooms.json');
$room = null;

foreach ($rooms as $r) {
    if ($r['room_id'] === $roomId) {
        $room = $r;
        break;
    }
}

if (!$room) {
    sendJSONResponse(false, 'Room not found');
}

if (!in_array($payload['user_id'], $room['members'])) {
    sendJSONResponse(false, 'You are not a member of this room');
}

sendJSONResponse(true, 'Room info retrieved', [
    'room' => [
        'id' => $room['id'],
        'room_name' => $room['room_name'],
        'room_id' => $room['room_id'],
        'member_count' => count($room['members'])
    ]
]);
?>