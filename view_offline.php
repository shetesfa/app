<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$content_id = $_GET['id'] ?? 0;
$content = getContent($content_id);

if (!$content) {
    redirect('dashboard.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($content['title']); ?> - Offline View</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fb; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background: white; border-radius: 20px; padding: 30px; }
        h1 { color: #333; margin-bottom: 20px; }
        .content-body { line-height: 1.8; }
        .back-btn { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 8px; }
        .offline-badge { display: inline-block; background: #ffc107; color: #333; padding: 5px 10px; border-radius: 5px; font-size: 12px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="offline-badge">📱 Offline Mode</div>
        <h1><?php echo htmlspecialchars($content['title']); ?></h1>
        <div class="content-body">
            <?php echo nl2br(htmlspecialchars($content['description'])); ?>
        </div>
        <a href="dashboard.php" class="back-btn">← Back</a>
    </div>
</body>
</html>