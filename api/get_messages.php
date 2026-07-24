<?php
header('Content-Type: application/json');
require_once '../config.php';

if (!isLoggedIn()) {
    echo json_encode(['messages' => []]);
    exit();
}

$user_id = $_SESSION['user_id'];
$other_user_id = $_GET['user_id'] ?? 0;

$stmt = $pdo->prepare("SELECT m.*, 
                       CASE WHEN m.sender_id = ? THEN 1 ELSE 0 END as is_sent,
                       DATE_FORMAT(m.created_at, '%H:%i') as time
                       FROM messages m 
                       WHERE (m.sender_id = ? AND m.receiver_id = ?) 
                          OR (m.sender_id = ? AND m.receiver_id = ?)
                       ORDER BY m.created_at ASC 
                       LIMIT 100");
$stmt->execute([$user_id, $user_id, $other_user_id, $other_user_id, $user_id]);
$messages = $stmt->fetchAll();

// Mark messages as read
$stmt = $pdo->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ?");
$stmt->execute([$user_id, $other_user_id]);

echo json_encode(['messages' => $messages]);
?>