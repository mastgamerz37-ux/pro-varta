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
    $stories = readJSON('stories.json');
    $currentTime = time();
    
    // Filter out expired stories (older than 24 hours)
    $activeStories = array_filter($stories, function($story) use ($currentTime) {
        $storyTime = strtotime($story['created_at']);
        return ($currentTime - $storyTime) < 86400; // 24 hours
    });
    
    // Add user names
    $users = readJSON('users.json');
    $userMap = [];
    foreach ($users as $u) {
        $userMap[$u['id']] = $u['name'];
    }
    
    foreach ($activeStories as &$story) {
        $story['user_name'] = $userMap[$story['user_id']] ?? 'Unknown';
        $story['views'] = count($story['views'] ?? []);
        $story['likes'] = count($story['reactions'] ?? []);
    }
    
    sendJSONResponse(true, 'Stories retrieved', ['stories' => array_values($activeStories)]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $action = $input['action'] ?? 'add';
    
    if ($action === 'add') {
        $content = trim($input['content'] ?? '');
        $type = $input['type'] ?? 'text';
        
        if (empty($content)) {
            sendJSONResponse(false, 'Story content required');
        }
        
        $stories = readJSON('stories.json');
        $newStory = [
            'id' => generateId(),
            'user_id' => $payload['user_id'],
            'content' => $content,
            'type' => $type,
            'views' => [],
            'reactions' => [],
            'created_at' => date('c')
        ];
        
        $stories[] = $newStory;
        writeJSON('stories.json', $stories);
        
        sendJSONResponse(true, 'Story posted successfully');
    }
    
    if ($action === 'view') {
        $storyId = $input['story_id'] ?? '';
        
        $stories = readJSON('stories.json');
        foreach ($stories as &$story) {
            if ($story['id'] === $storyId) {
                if (!in_array($payload['user_id'], $story['views'])) {
                    $story['views'][] = $payload['user_id'];
                }
                break;
            }
        }
        
        writeJSON('stories.json', $stories);
        sendJSONResponse(true, 'Story viewed');
    }
    
    if ($action === 'react') {
        $storyId = $input['story_id'] ?? '';
        $reaction = $input['reaction'] ?? 'like';
        
        $stories = readJSON('stories.json');
        foreach ($stories as &$story) {
            if ($story['id'] === $storyId) {
                // Remove existing reaction
                $story['reactions'] = array_filter($story['reactions'], function($r) use ($payload) {
                    return $r['user_id'] !== $payload['user_id'];
                });
                // Add new reaction
                $story['reactions'][] = [
                    'user_id' => $payload['user_id'],
                    'type' => $reaction,
                    'created_at' => date('c')
                ];
                break;
            }
        }
        
        writeJSON('stories.json', $stories);
        sendJSONResponse(true, 'Reaction added');
    }
}
?>