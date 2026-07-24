<?php
// Database configuration
$host = 'localhost';
$dbname = 'edulink_db';
$username = 'root';
$password = '';

// Enable error reporting for development (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("SET NAMES utf8mb4");
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function getUser($user_id = null) {
    global $pdo;
    if (!$user_id && isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }
    if ($user_id) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        return $stmt->fetch();
    }
    return null;
}

function getContent($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM content WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function isDownloaded($user_id, $content_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT id FROM downloads WHERE user_id = ? AND content_id = ?");
    $stmt->execute([$user_id, $content_id]);
    return $stmt->rowCount() > 0;
}

function markDownloaded($user_id, $content_id) {
    global $pdo;
    if (!isDownloaded($user_id, $content_id)) {
        $stmt = $pdo->prepare("INSERT INTO downloads (user_id, content_id) VALUES (?, ?)");
        $stmt->execute([$user_id, $content_id]);
        
        // Increment download count
        $stmt = $pdo->prepare("UPDATE content SET downloads = downloads + 1 WHERE id = ?");
        $stmt->execute([$content_id]);
        return true;
    }
    return false;
}

function getUnreadMessages($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0");
    $stmt->execute([$user_id]);
    return $stmt->fetchColumn();
}

function addNotification($user_id, $title, $message, $type = 'info') {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$user_id, $title, $message, $type]);
}

function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)));
}

function generateToken($length = 32) {
    return bin2hex(random_bytes($length));
}

function uploadFile($file, $target_dir, $allowed_types = ['mp4', 'pdf', 'jpg', 'png']) {
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $allowed_types)) {
        return ['error' => 'File type not allowed'];
    }
    
    if ($file['size'] > 50000000) { // 50MB max
        return ['error' => 'File too large'];
    }
    
    $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $extension;
    $target_file = $target_dir . $filename;
    
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'filename' => $filename, 'path' => $target_file];
    }
    return ['error' => 'Upload failed'];
}

// Create upload directories if they don't exist
$upload_dirs = ['uploads/', 'uploads/videos/', 'uploads/pdfs/', 'uploads/thumbnails/', 'uploads/audio/'];
foreach ($upload_dirs as $dir) {
    if (!file_exists($dir)) {
        mkdir($dir, 0777, true);
    }
}
?>