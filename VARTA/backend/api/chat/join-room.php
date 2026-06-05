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
$roomId = strtoupper(trim($input['room_id'] ?? ''));

if (empty($roomId)) {
    sendJSONResponse(false, 'Room ID is required');
}

$rooms = readJSON('rooms.json');
$room = null;
$roomIndex = null;

foreach ($rooms as $index => $r) {
    if ($r['room_id'] === $roomId) {
        $room = $r;
        $roomIndex = $index;
        break;
    }
}

if (!$room) {
    sendJSONResponse(false, 'Room not found');
}

// Check if already member
if (in_array($payload['user_id'], $room['members'])) {
    sendJSONResponse(true, 'Already a member', ['room' => $room]);
}

// Add member
$rooms[$roomIndex]['members'][] = $payload['user_id'];
writeJSON('rooms.json', $rooms);

// Update user stats
$users = readJSON('users.json');
foreach ($users as &$user) {
    if ($user['id'] === $payload['user_id']) {
        $user['stats']['rooms_joined']++;
        break;
    }
}
writeJSON('users.json', $users);

sendJSONResponse(true, 'Joined room successfully', ['room' => $rooms[$roomIndex]]);
?>