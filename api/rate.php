<?php
header('Content-Type: application/json');
require_once '../config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$user_id = $_SESSION['user_id'];
$content_id = $data['content_id'];
$rating = $data['rating'];

try {
    $stmt = $pdo->prepare("INSERT INTO ratings (user_id, content_id, rating) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rating = ?");
    $stmt->execute([$user_id, $content_id, $rating, $rating]);
    
    // Update average rating
    $stmt = $pdo->prepare("UPDATE content SET rating = (SELECT AVG(rating) FROM ratings WHERE content_id = ?) WHERE id = ?");
    $stmt->execute([$content_id, $content_id]);
    
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}