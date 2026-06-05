<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJSONResponse(false, 'Invalid request method');
}

$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';

if (empty($authHeader) || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    sendJSONResponse(true, 'Logged out');
}

$token = $matches[1];

// Remove token from storage
$tokens = readJSON('tokens.json');
$tokens = array_filter($tokens, function($t) use ($token) {
    return $t['token'] !== $token;
});
writeJSON('tokens.json', array_values($tokens));

sendJSONResponse(true, 'Logged out successfully');
?>