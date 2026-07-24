<?php
header('Content-Type: application/json');
require_once '../config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit();
}

$content_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("DELETE FROM downloads WHERE user_id = ? AND content_id = ?");
$stmt->execute([$user_id, $content_id]);

echo json_encode(['success' => true]);