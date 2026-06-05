<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(false, 'Invalid request method');
}

$input = json_decode(file_get_contents('php://input'), true);
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';
$remember = $input['remember'] ?? false;

if (empty($email) || empty($password)) {
    sendJSONResponse(false, 'Email and password are required');
}

$users = readJSON('users.json');
$user = null;

foreach ($users as &$u) {
    if ($u['email'] === $email) {
        $user = &$u;
        break;
    }
}

if (!$user) {
    sendJSONResponse(false, 'Invalid credentials');
}

if ($user['banned']) {
    sendJSONResponse(false, 'Your account has been banned. Contact support.');
}

if (!password_verify($password, $user['password'])) {
    sendJSONResponse(false, 'Invalid credentials');
}

// Update last seen
$user['last_seen'] = date('c');
writeJSON('users.json', $users);

// Generate token
$expiry = $remember ? 604800 * 4 : JWT_EXPIRY; // 28 days if remember
$token = generateToken($user['id'], $user['email']);

// Store token
$tokens = readJSON('tokens.json');
$tokens[] = [
    'id' => generateId(),
    'user_id' => $user['id'],
    'token' => $token,
    'created_at' => date('c'),
    'expires_at' => date('c', time() + $expiry)
];
writeJSON('tokens.json', $tokens);

sendJSONResponse(true, 'Login successful', [
    'token' => $token,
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