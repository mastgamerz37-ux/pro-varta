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
$roomName = trim($input['room_name'] ?? '');
$roomId = strtoupper(trim($input['room_id'] ?? ''));

if (empty($roomName) || empty($roomId)) {
    sendJSONResponse(false, 'Room name and ID are required');
}

if (!preg_match('/^[A-Z0-9]{6,20}$/', $roomId)) {
    sendJSONResponse(false, 'Room ID must be 6-20 characters (A-Z, 0-9)');
}

$rooms = readJSON('rooms.json');

// Check if room ID exists
foreach ($rooms as $room) {
    if ($room['room_id'] === $roomId) {
        sendJSONResponse(false, 'Room ID already exists');
    }
}

// Create room
$newRoom = [
    'id' => generateId(),
    'room_name' => $roomName,
    'room_id' => $roomId,
    'created_by' => $payload['user_id'],
    'created_at' => date('c'),
    'members' => [$payload['user_id']]
];

$rooms[] = $newRoom;
writeJSON('rooms.json', $rooms);

// Update user stats
$users = readJSON('users.json');
foreach ($users as &$user) {
    if ($user['id'] === $payload['user_id']) {
        $user['stats']['rooms_created']++;
        break;
    }
}
writeJSON('users.json', $users);

sendJSONResponse(true, 'Room created successfully', ['room' => $newRoom]);
?>