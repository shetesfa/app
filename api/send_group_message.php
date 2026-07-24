<?php
header('Content-Type: application/json');
require_once '../config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$sender_id = $_SESSION['user_id'];
$chat_id = $data['chat_id'];
$message = sanitize($data['message']);

if ($message) {
    $stmt = $pdo->prepare("INSERT INTO messages (sender_id, chat_id, message) VALUES (?, ?, ?)");
    $stmt->execute([$sender_id, $chat_id, $message]);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}