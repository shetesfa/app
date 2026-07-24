<?php
header('Content-Type: application/json');
require_once '../config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$name = sanitize($data['name']);
$members = $data['members'] ?? [];
$user_id = $_SESSION['user_id'];

// Add creator to members
if (!in_array($user_id, $members)) {
    $members[] = $user_id;
}

if ($name && count($members) >= 2) {
    $pdo->beginTransaction();
    
    try {
        $stmt = $pdo->prepare("INSERT INTO chats (name, type, created_by) VALUES (?, 'group', ?)");
        $stmt->execute([$name, $user_id]);
        $chat_id = $pdo->lastInsertId();
        
        $stmt = $pdo->prepare("INSERT INTO chat_participants (chat_id, user_id) VALUES (?, ?)");
        foreach ($members as $member) {
            $stmt->execute([$chat_id, $member]);
        }
        
        $pdo->commit();
        echo json_encode(['success' => true, 'chat_id' => $chat_id]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Need group name and at least one member']);
}