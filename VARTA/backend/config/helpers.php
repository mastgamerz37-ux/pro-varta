<?php
// Helper Functions

function readJSON($filename) {
    $path = DATA_PATH . $filename;
    if (!file_exists($path)) {
        file_put_contents($path, json_encode([]));
        return [];
    }
    $content = file_get_contents($path);
    return json_decode($content, true) ?: [];
}

function writeJSON($filename, $data) {
    $path = DATA_PATH . $filename;
    return file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT));
}

function getUserById($userId) {
    $users = readJSON('users.json');
    foreach ($users as $user) {
        if ($user['id'] == $userId) {
            return $user;
        }
    }
    return null;
}

function getUserByEmail($email) {
    $users = readJSON('users.json');
    foreach ($users as $user) {
        if ($user['email'] === $email) {
            return $user;
        }
    }
    return null;
}

function generateToken($userId, $email) {
    $payload = [
        'user_id' => $userId,
        'email' => $email,
        'exp' => time() + JWT_EXPIRY,
        'iat' => time()
    ];
    return base64_encode(json_encode($payload)) . '.' . hash_hmac('sha256', json_encode($payload), JWT_SECRET);
}

function verifyToken($token) {
    $parts = explode('.', $token);
    if (count($parts) !== 2) return null;
    
    $payload = json_decode(base64_decode($parts[0]), true);
    $signature = hash_hmac('sha256', json_encode($payload), JWT_SECRET);
    
    if ($signature !== $parts[1]) return null;
    if ($payload['exp'] < time()) return null;
    
    return $payload;
}

function sendJSONResponse($success, $message = '', $data = []) {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

function generateId() {
    return uniqid() . '_' . bin2hex(random_bytes(8));
}
?>