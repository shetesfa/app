<?php
header('Content-Type: application/json');
require_once '../config.php';

if (!isLoggedIn() || !hasRole('student')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$code = $data['code'] ?? '';
$student_id = $_SESSION['user_id'];

// Find invitation
$stmt = $pdo->prepare("SELECT * FROM invitations WHERE token = ? AND status = 'pending'");
$stmt->execute([$code]);
$invitation = $stmt->fetch();

if (!$invitation) {
    echo json_encode(['success' => false, 'message' => 'Invalid or expired invitation code']);
    exit();
}

// Accept invitation
$stmt = $pdo->prepare("UPDATE invitations SET status = 'accepted', student_id = ?, accepted_at = NOW() WHERE id = ?");
$stmt->execute([$student_id, $invitation['id']]);

// Create teacher-student relationship
$stmt = $pdo->prepare("INSERT IGNORE INTO teacher_students (teacher_id, student_id) VALUES (?, ?)");
$stmt->execute([$invitation['teacher_id'], $student_id]);

// Send notification to teacher
addNotification($invitation['teacher_id'], 'Invitation Accepted', 
    $_SESSION['user_name'] . ' accepted your class invitation', 'success');

echo json_encode(['success' => true, 'message' => 'Successfully joined the class']);