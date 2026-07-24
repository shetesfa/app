<?php
header('Content-Type: application/json');
require_once '../config.php';

if (!isLoggedIn() || !hasRole('teacher')) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$username = $data['username'] ?? '';
$message = $data['message'] ?? '';
$teacher_id = $_SESSION['user_id'];

// Find student by username or email
$stmt = $pdo->prepare("SELECT id FROM users WHERE (name = ? OR email = ?) AND role = 'student'");
$stmt->execute([$username, $username]);
$student = $stmt->fetch();

if (!$student) {
    echo json_encode(['success' => false, 'message' => 'Student not found']);
    exit();
}

// Check if already connected
$stmt = $pdo->prepare("SELECT id FROM teacher_students WHERE teacher_id = ? AND student_id = ?");
$stmt->execute([$teacher_id, $student['id']]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Student already in your class']);
    exit();
}

// Create invitation
$token = bin2hex(random_bytes(16));
$stmt = $pdo->prepare("INSERT INTO invitations (teacher_id, student_id, email_or_username, token, message) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([$teacher_id, $student['id'], $username, $token, $message]);

// Send notification to student
addNotification($student['id'], 'New Class Invitation', 
    $_SESSION['user_name'] . ' invited you to join their class. Use code: ' . $token, 'info');

echo json_encode(['success' => true, 'invite_code' => $token]);