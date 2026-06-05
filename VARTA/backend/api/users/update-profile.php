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
$name = trim($input['name'] ?? '');
$bio = trim($input['bio'] ?? '');
$avatar = trim($input['avatar'] ?? '');

if (empty($name)) {
    sendJSONResponse(false, 'Name is required');
}

$users = readJSON('users.json');
$updated = false;

foreach ($users as &$user) {
    if ($user['id'] === $payload['user_id']) {
        $user['name'] = $name;
        $user['bio'] = $bio ?: $user['bio'];
        if (!empty($avatar)) {
            $user['avatar'] = $avatar;
        }
        $updated = true;
        break;
    }
}

if ($updated) {
    writeJSON('users.json', $users);
    sendJSONResponse(true, 'Profile updated successfully');
} else {
    sendJSONResponse(false, 'User not found');
}
?>