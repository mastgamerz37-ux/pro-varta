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

$rooms = readJSON('rooms.json');
$userRooms = [];

foreach ($rooms as $room) {
    if (in_array($payload['user_id'], $room['members'])) {
        $userRooms[] = [
            'id' => $room['id'],
            'room_name' => $room['room_name'],
            'room_id' => $room['room_id'],
            'created_by' => $room['created_by'],
            'member_count' => count($room['members']),
            'created_at' => $room['created_at']
        ];
    }
}

sendJSONResponse(true, 'Rooms retrieved', ['rooms' => $userRooms]);
?>