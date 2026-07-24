<?php
header('Content-Type: application/json');
require_once '../config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit();
}

$content_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

$content = getContent($content_id);

if (!$content) {
    echo json_encode(['success' => false, 'message' => 'Content not found']);
    exit();
}

// Mark as downloaded
markDownloaded($user_id, $content_id);

// Return content info for offline storage
echo json_encode([
    'success' => true,
    'id' => $content['id'],
    'title' => $content['title'],
    'type' => $content['type'],
    'url' => $content['file_path'] ?? $content['youtube_id'] ?? $content['external_url'],
    'message' => 'Content downloaded successfully'
]);
?>