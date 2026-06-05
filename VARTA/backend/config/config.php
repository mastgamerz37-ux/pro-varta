<?php
// VARTA Configuration File
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

error_reporting(E_ALL);
ini_set('display_errors', 0);
date_default_timezone_set('UTC');

define('BASE_PATH', dirname(__DIR__, 2));
define('DATA_PATH', BASE_PATH . '/backend/data/');
define('JWT_SECRET', 'varta_super_secret_key_2024_secure_jwt_token');
define('JWT_EXPIRY', 604800); // 7 days

// Ensure data directory exists
if (!file_exists(DATA_PATH)) {
    mkdir(DATA_PATH, 0777, true);
}

// Load helpers
require_once __DIR__ . '/helpers.php';
?>