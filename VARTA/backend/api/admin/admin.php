<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/helpers.php';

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

$user = getUserById($payload['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $calls = readJSON('calls.json');
    
    // Get user calls
    $userCalls = array_filter($calls, function($call) use ($payload) {
        return $call['caller_id'] === $payload['user_id'] || $call['receiver_id'] === $payload['user_id'];
    });
    
    $userCalls = array_values($userCalls);
    usort($userCalls, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    // Add user names
    $users = readJSON('users.json');
    $userMap = [];
    foreach ($users as $u) {
        $userMap[$u['id']] = $u;
    }
    
    foreach ($userCalls as &$call) {
        $withId = ($call['caller_id'] === $payload['user_id']) ? $call['receiver_id'] : $call['caller_id'];
        $call['with_id'] = $withId;
        $call['with_name'] = $userMap[$withId]['name'] ?? 'Unknown';
        $call['direction'] = ($call['caller_id'] === $payload['user_id']) ? 'outgoing' : 'incoming';
    }
    
    sendJSONResponse(true, 'Calls retrieved', ['calls' => $userCalls]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? 'start';
    
    if ($action === 'start') {
        $withUser = $input['with_user'] ?? '';
        $callType = $input['call_type'] ?? 'voice';
        $roomId = $input['room_id'] ?? null;
        
        if (empty($withUser) && empty($roomId)) {
            sendJSONResponse(false, 'User or room ID required');
        }
        
        $calls = readJSON('calls.json');
        $newCall = [
            'id' => generateId(),
            'caller_id' => $payload['user_id'],
            'receiver_id' => $withUser,
            'room_id' => $roomId,
            'call_type' => $callType,
            'status' => 'missed',
            'duration' => 0,
            'created_at' => date('c'),
            'ended_at' => null
        ];
        
        $calls[] = $newCall;
        writeJSON('calls.json', $calls);
        
        sendJSONResponse(true, 'Call initiated', ['call' => $newCall]);
    }
}
?>