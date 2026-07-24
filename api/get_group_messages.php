<?php
header('Content-Type: application/json');
require_once '../config.php';

if (!isLoggedIn()) {
    echo json_encode(['messages' => []]);
    exit();
}

$group_id = $_GET['group_id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Verify user is in group
$stmt = $pdo->prepare("SELECT id FROM chat_participants WHERE chat_id = ? AND user_id = ?");
$stmt->execute([$group_id, $user_id]);
if (!$stmt->fetch()) {
    echo json_encode(['messages' => []]);
    exit();
}

$stmt = $pdo->prepare("SELECT m.*, u.name as sender_name, 
                       CASE WHEN m.sender_id = ? THEN 1 ELSE 0 END as is_sent,
                       DATE_FORMAT(m.created_at, '%H:%i') as time
                       FROM messages m 
                       JOIN users u ON m.sender_id = u.id 
                       WHERE m.chat_id = ? 
                       ORDER BY m.created_at ASC 
                       LIMIT 100");
$stmt->execute([$user_id, $group_id]);
$messages = $stmt->fetchAll();

echo json_encode(['messages' => $messages]);