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
$reportedUser = $input['reported_user'] ?? '';
$reason = $input['reason'] ?? '';
$roomId = $input['room_id'] ?? '';

if (empty($reportedUser) || empty($reason)) {
    sendJSONResponse(false, 'All fields are required');
}

$user = getUserById($payload['user_id']);
$reported = getUserById($reportedUser);

if (!$reported) {
    sendJSONResponse(false, 'User not found');
}

$reports = readJSON('reports.json');

$reports[] = [
    'id' => generateId(),
    'reporter_id' => $user['id'],
    'reporter_name' => $user['name'],
    'reported_id' => $reportedUser,
    'reported_name' => $reported['name'],
    'reason' => $reason,
    'room_id' => $roomId,
    'status' => 'pending',
    'created_at' => date('c')
];

writeJSON('reports.json', $reports);

sendJSONResponse(true, 'Report submitted. Admin will review.');
?>