<?php
header('Content-Type: application/json');
require_once '../config.php';

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'student'");
$stmt->execute();
$students = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'");
$stmt->execute();
$teachers = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM content");
$stmt->execute();
$lessons = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT SUM(downloads) as total FROM content");
$stmt->execute();
$downloads = $stmt->fetchColumn();

echo json_encode([
    'success' => true,
    'students' => (int)$students,
    'teachers' => (int)$teachers,
    'lessons' => (int)$lessons,
    'downloads' => (int)$downloads
]);
?>