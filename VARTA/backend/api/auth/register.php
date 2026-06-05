<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(false, 'Invalid request method');
}

$input = json_decode(file_get_contents('php://input'), true);
$name = trim($input['name'] ?? '');
$email = trim($input['email'] ?? '');
$password = $input['password'] ?? '';

if (empty($name) || empty($email) || empty($password)) {
    sendJSONResponse(false, 'All fields are required');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendJSONResponse(false, 'Invalid email format');
}

if (strlen($password) < 6) {
    sendJSONResponse(false, 'Password must be at least 6 characters');
}

$users = readJSON('users.json');

// Check if email already exists
foreach ($users as $user) {
    if ($user['email'] === $email) {
        sendJSONResponse(false, 'Email already registered');
    }
}

// Create new user
$newUser = [
    'id' => generateId(),
    'name' => $name,
    'email' => $email,
    'password' => password_hash($password, PASSWORD_BCRYPT),
    'bio' => 'Hey there! I\'m using VARTA',
    'avatar' => strtoupper(substr($name, 0, 1)),
    'verified' => false,
    'role' => 'user',
    'created_at' => date('c'),
    'last_seen' => date('c'),
    'banned' => false,
    'stats' => [
        'rooms_created' => 0,
        'rooms_joined' => 0,
        'messages' => 0
    ]
];

$users[] = $newUser;
writeJSON('users.json', $users);

// Generate token
$token = generateToken($newUser['id'], $newUser['email']);

// Store token
$tokens = readJSON('tokens.json');
$tokens[] = [
    'id' => generateId(),
    'user_id' => $newUser['id'],
    'token' => $token,
    'created_at' => date('c'),
    'expires_at' => date('c', time() + JWT_EXPIRY)
];
writeJSON('tokens.json', $tokens);

sendJSONResponse(true, 'Registration successful', [
    'token' => $token,
    'user' => [
        'id' => $newUser['id'],
        'name' => $newUser['name'],
        'email' => $newUser['email'],
        'avatar' => $newUser['avatar'],
        'verified' => $newUser['verified']
    ]
]);
?>