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
    $roomId = $_GET['room_id'] ?? '';
    $action = $_GET['action'] ?? 'get';
    
    if ($action === 'typing_status') {
        $typingFile = DATA_PATH . 'typing_' . md5($roomId) . '.json';
        if (file_exists($typingFile)) {
            $typing = json_decode(file_get_contents($typingFile), true);
            if ($typing['expires'] > time()) {
                sendJSONResponse(true, '', ['typing' => $typing['user_id']]);
            }
        }
        sendJSONResponse(true, '', ['typing' => null]);
    }
    
    if (empty($roomId)) {
        sendJSONResponse(false, 'Room ID required');
    }
    
    $messages = readJSON('messages.json');
    $roomMessages = array_filter($messages, function($msg) use ($roomId) {
        return $msg['room_id'] === $roomId;
    });
    
    $roomMessages = array_values($roomMessages);
    usort($roomMessages, function($a, $b) {
        return strtotime($a['created_at']) - strtotime($b['created_at']);
    });
    
    sendJSONResponse(true, 'Messages retrieved', ['messages' => $roomMessages]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? '';
    
    if ($action === 'send') {
        $roomId = $input['room_id'] ?? '';
        $message = trim($input['message'] ?? '');
        $replyTo = $input['reply_to'] ?? null;
        
        if (empty($roomId) || empty($message)) {
            sendJSONResponse(false, 'Room ID and message required');
        }
        
        $rooms = readJSON('rooms.json');
        $roomExists = false;
        foreach ($rooms as $room) {
            if ($room['room_id'] === $roomId && in_array($payload['user_id'], $room['members'])) {
                $roomExists = true;
                break;
            }
        }
        
        if (!$roomExists) {
            sendJSONResponse(false, 'Room not found or you are not a member');
        }
        
        $newMessage = [
            'id' => generateId(),
            'room_id' => $roomId,
            'sender_id' => $payload['user_id'],
            'sender_name' => $user['name'],
            'message' => $message,
            'reply_to' => $replyTo,
            'type' => 'text',
            'status' => 'delivered',
            'created_at' => date('c')
        ];
        
        $messages = readJSON('messages.json');
        $messages[] = $newMessage;
        writeJSON('messages.json', $messages);
        
        // Update user message count
        $users = readJSON('users.json');
        foreach ($users as &$u) {
            if ($u['id'] === $payload['user_id']) {
                $u['stats']['messages']++;
                break;
            }
        }
        writeJSON('users.json', $users);
        
        sendJSONResponse(true, 'Message sent', ['message' => $newMessage]);
    }
    
    if ($action === 'delete') {
        $messageId = $input['message_id'] ?? '';
        
        if (empty($messageId)) {
            sendJSONResponse(false, 'Message ID required');
        }
        
        $messages = readJSON('messages.json');
        $found = false;
        foreach ($messages as $key => $msg) {
            if ($msg['id'] === $messageId && $msg['sender_id'] === $payload['user_id']) {
                unset($messages[$key]);
                $found = true;
                break;
            }
        }
        
        if ($found) {
            writeJSON('messages.json', array_values($messages));
            sendJSONResponse(true, 'Message deleted');
        } else {
            sendJSONResponse(false, 'Message not found or unauthorized');
        }
    }
    
    if ($action === 'edit') {
        $messageId = $input['message_id'] ?? '';
        $newMessage = trim($input['message'] ?? '');
        
        if (empty($messageId) || empty($newMessage)) {
            sendJSONResponse(false, 'Message ID and new message required');
        }
        
        $messages = readJSON('messages.json');
        $found = false;
        foreach ($messages as &$msg) {
            if ($msg['id'] === $messageId && $msg['sender_id'] === $payload['user_id']) {
                $msg['message'] = $newMessage;
                $msg['edited'] = true;
                $msg['edited_at'] = date('c');
                $found = true;
                break;
            }
        }
        
        if ($found) {
            writeJSON('messages.json', $messages);
            sendJSONResponse(true, 'Message edited');
        } else {
            sendJSONResponse(false, 'Message not found or unauthorized');
        }
    }
    
    if ($action === 'seen') {
        $roomId = $input['room_id'] ?? '';
        
        if (empty($roomId)) {
            sendJSONResponse(false, 'Room ID required');
        }
        
        $messages = readJSON('messages.json');
        $updated = false;
        foreach ($messages as &$msg) {
            if ($msg['room_id'] === $roomId && $msg['sender_id'] !== $payload['user_id'] && $msg['status'] !== 'seen') {
                $msg['status'] = 'seen';
                $updated = true;
            }
        }
        
        if ($updated) {
            writeJSON('messages.json', $messages);
        }
        
        sendJSONResponse(true, 'Messages marked as seen');
    }
    
    if ($action === 'typing') {
        $roomId = $input['room_id'] ?? '';
        $typing = $input['typing'] ?? false;
        
        if ($typing) {
            $typingFile = DATA_PATH . 'typing_' . md5($roomId) . '.json';
            file_put_contents($typingFile, json_encode([
                'user_id' => $payload['user_id'],
                'expires' => time() + 3
            ]));
        }
        
        sendJSONResponse(true, 'Typing status updated');
    }
    
    if ($action === 'clear') {
        $roomId = $input['room_id'] ?? '';
        
        $messages = readJSON('messages.json');
        $filtered = array_filter($messages, function($msg) use ($roomId) {
            return $msg['room_id'] !== $roomId;
        });
        
        writeJSON('messages.json', array_values($filtered));
        sendJSONResponse(true, 'Chat cleared');
    }
}
?>