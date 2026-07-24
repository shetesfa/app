<?php
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Get downloaded content
$stmt = $pdo->prepare("SELECT c.*, d.downloaded_at FROM content c 
                       JOIN downloads d ON c.id = d.content_id 
                       WHERE d.user_id = ? 
                       ORDER BY d.downloaded_at DESC");
$stmt->execute([$user_id]);
$downloaded_content = $stmt->fetchAll();

// Calculate total size (this would need to be stored in DB)
$total_size = 0;
foreach ($downloaded_content as $content) {
    if ($content['file_path'] && file_exists($content['file_path'])) {
        $total_size += filesize($content['file_path']);
    }
}

// Format bytes
function formatBytes($bytes) {
    if ($bytes == 0) return '0 B';
    $k = 1024;
    $sizes = ['B', 'KB', 'MB', 'GB'];
    $i = floor(log($bytes) / log($k));
    return round($bytes / pow($k, $i), 2) . ' ' . $sizes[$i];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offline Manager - EduLink Ethiopia</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: #f5f7fb;
            padding: 20px;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
        }
        
        .header {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .header h1 {
            color: #333;
            font-size: 24px;
        }
        
        .back-btn {
            background: #667eea;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .storage-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .storage-card h3 {
            margin-bottom: 10px;
        }
        
        .storage-size {
            font-size: 36px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .storage-bar {
            background: rgba(255,255,255,0.3);
            height: 10px;
            border-radius: 5px;
            overflow: hidden;
            margin-top: 15px;
        }
        
        .storage-used {
            background: #ffd700;
            height: 100%;
            width: 0%;
            transition: width 0.3s;
        }
        
        .content-list {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .content-item {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            border-bottom: 1px solid #e0e0e0;
            transition: background 0.3s;
        }
        
        .content-item:hover {
            background: #f8f9fa;
        }
        
        .content-icon {
            font-size: 32px;
            margin-right: 15px;
        }
        
        .content-info {
            flex: 1;
        }
        
        .content-title {
            font-weight: bold;
            margin-bottom: 5px;
            color: #333;
        }
        
        .content-meta {
            font-size: 12px;
            color: #999;
        }
        
        .content-actions {
            display: flex;
            gap: 10px;
        }
        
        .btn {
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .btn-view {
            background: #667eea;
            color: white;
        }
        
        .btn-delete {
            background: #f44336;
            color: white;
        }
        
        .btn-share {
            background: #4caf50;
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }
        
        .empty-state .icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        @media (max-width: 768px) {
            .content-item {
                flex-direction: column;
                text-align: center;
            }
            
            .content-icon {
                margin-right: 0;
                margin-bottom: 10px;
            }
            
            .content-actions {
                margin-top: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📱 Offline Content Manager</h1>
            <a href="../dashboard.php" class="back-btn">← Back to Dashboard</a>
        </div>
        
        <div class="storage-card">
            <h3>📦 Offline Storage</h3>
            <div class="storage-size"><?php echo formatBytes($total_size); ?></div>
            <p>used of 500 MB available</p>
            <div class="storage-bar">
                <div class="storage-used" style="width: <?php echo min(($total_size / (500 * 1024 * 1024)) * 100, 100); ?>%"></div>
            </div>
            <p style="margin-top: 10px; font-size: 12px;">Downloaded <?php echo count($downloaded_content); ?> items</p>
        </div>
        
        <div class="content-list">
            <div style="padding: 15px 20px; background: #f8f9fa; font-weight: bold; border-bottom: 1px solid #e0e0e0;">
                Your Downloaded Content
            </div>
            
            <?php if ($downloaded_content): ?>
                <?php foreach ($downloaded_content as $content): ?>
                <div class="content-item" id="content-<?php echo $content['id']; ?>">
                    <div class="content-icon">
                        <?php
                        $icons = ['video' => '🎬', 'pdf' => '📄', 'youtube' => '▶️', 'text' => '📝'];
                        echo $icons[$content['type']] ?? '📚';
                        ?>
                    </div>
                    <div class="content-info">
                        <div class="content-title"><?php echo htmlspecialchars($content['title']); ?></div>
                        <div class="content-meta">
                            <?php echo $content['subject']; ?> • Grade <?php echo $content['grade']; ?>
                            • Downloaded: <?php echo date('M j, Y', strtotime($content['downloaded_at'])); ?>
                        </div>
                    </div>
                    <div class="content-actions">
                        <button class="btn btn-view" onclick="viewContent(<?php echo $content['id']; ?>, '<?php echo $content['type']; ?>')">View</button>
                        <button class="btn btn-share" onclick="shareContent(<?php echo $content['id']; ?>)">Share</button>
                        <button class="btn btn-delete" onclick="deleteContent(<?php echo $content['id']; ?>)">Delete</button>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="icon">📭</div>
                    <h3>No Downloaded Content</h3>
                    <p>Download lessons from the content library to access them offline</p>
                    <a href="my_content.php" style="display: inline-block; margin-top: 20px; padding: 10px 20px; background: #667eea; color: white; text-decoration: none; border-radius: 8px;">Browse Content →</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function viewContent(id, type) {
            // Check if we're offline
            if (!navigator.onLine) {
                // Open offline content
                window.location.href = `../view_offline.php?id=${id}`;
            } else {
                window.location.href = `../view_content.php?id=${id}`;
            }
        }
        
        async function deleteContent(id) {
            if (confirm('Are you sure you want to delete this content? It will be removed from your device.')) {
                try {
                    const response = await fetch(`../api/delete_offline.php?id=${id}`, {
                        method: 'DELETE'
                    });
                    const data = await response.json();
                    
                    if (data.success) {
                        document.getElementById(`content-${id}`).remove();
                        alert('Content deleted successfully');
                        location.reload();
                    } else {
                        alert('Failed to delete content');
                    }
                } catch (error) {
                    alert('Error deleting content');
                }
            }
        }
        
        async function shareContent(id) {
            if (navigator.share) {
                try {
                    await navigator.share({
                        title: 'EduLink Ethiopia Content',
                        text: 'Check out this lesson I downloaded!',
                        url: window.location.origin + `/view_content.php?id=${id}`
                    });
                } catch (error) {
                    alert('Sharing cancelled or failed');
                }
            } else {
                // Fallback for browsers that don't support Web Share API
                const url = window.location.origin + `/view_content.php?id=${id}`;
                prompt('Copy this link to share:', url);
            }
        }
        
        // Check offline status
        function checkOfflineStatus() {
            if (!navigator.onLine) {
                const banner = document.createElement('div');
                banner.style.cssText = 'position:fixed;bottom:0;left:0;right:0;background:#ffc107;color:#333;text-align:center;padding:10px;z-index:10000';
                banner.innerHTML = '⚠️ You are offline. Downloaded content is available for viewing.';
                document.body.appendChild(banner);
            }
        }
        
        window.addEventListener('load', checkOfflineStatus);
    </script>
</body>
</html>