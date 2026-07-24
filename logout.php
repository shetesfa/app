<?php
require_once 'config.php';

if (isset($_SESSION['user_id'])) {
    // Update online status
    $stmt = $pdo->prepare("UPDATE users SET is_online = 0 WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
}

// Clear session
session_destroy();

// Clear remember me cookie
setcookie('remember_token', '', time() - 3600, '/');

// Redirect to login
header("Location: login.php");
exit();
?>