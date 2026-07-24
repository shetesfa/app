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

$user_id = $_SESSION['user_id'];
$is_downloaded = isDownloaded($user_id, $content_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($content['title']); ?> - EduLink Ethiopia</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fb; }
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .content-card { background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .content-header { padding: 30px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .content-title { font-size: 28px; margin-bottom: 10px; }
        .content-meta { display: flex; gap: 20px; margin-top: 15px; font-size: 14px; opacity: 0.9; }
        .content-body { padding: 30px; }
        .video-container { position: relative; padding-bottom: 56.25%; height: 0; overflow: hidden; }
        .video-container video, .video-container iframe { position: absolute; top: 0; left: 0; width: 100%; height: 100%; }
        .pdf-viewer { width: 100%; height: 600px; border: none; }
        .text-content { line-height: 1.8; font-size: 16px; }
        .actions { display: flex; gap: 15px; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e0e0e0; }
        .btn { padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-download { background: #4caf50; color: white; }
        .btn-back { background: #6c757d; color: white; }
        .btn-quiz { background: #ff9800; color: white; }
        .rating { margin-top: 20px; }
        .stars { display: flex; gap: 5px; cursor: pointer; }
        .star { font-size: 24px; color: #ddd; }
        .star.active { color: #ffc107; }
        @media (max-width: 768px) { .content-header { padding: 20px; } .content-title { font-size: 22px; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="content-card">
            <div class="content-header">
                <div class="content-title"><?php echo htmlspecialchars($content['title']); ?></div>
                <p><?php echo htmlspecialchars($content['description']); ?></p>
                <div class="content-meta">
                    <span>📚 <?php echo $content['subject']; ?></span>
                    <span>🎓 Grade <?php echo $content['grade']; ?></span>
                    <span>📥 <?php echo $content['downloads']; ?> downloads</span>
                    <span>⭐ <?php echo $content['rating']; ?>/5</span>
                </div>
            </div>
            
            <div class="content-body">
                <?php if ($content['type'] === 'video' && $content['file_path']): ?>
                    <div class="video-container">
                        <video controls>
                            <source src="<?php echo $content['file_path']; ?>" type="video/mp4">
                            Your browser does not support video playback.
                        </video>
                    </div>
                    
                <?php elseif ($content['type'] === 'youtube' && $content['youtube_id']): ?>
                    <div class="video-container">
                        <iframe src="https://www.youtube.com/embed/<?php echo $content['youtube_id']; ?>" frameborder="0" allowfullscreen></iframe>
                    </div>
                    
                <?php elseif ($content['type'] === 'pdf' && $content['file_path']): ?>
                    <iframe class="pdf-viewer" src="<?php echo $content['file_path']; ?>"></iframe>
                    
                <?php elseif ($content['type'] === 'text'): ?>
                    <div class="text-content">
                        <?php echo nl2br(htmlspecialchars($content['description'])); ?>
                    </div>
                    
                <?php elseif ($content['type'] === 'link' && $content['external_url']): ?>
                    <div style="text-align: center; padding: 40px;">
                        <p>External Resource</p>
                        <a href="<?php echo $content['external_url']; ?>" target="_blank" class="btn btn-download" style="margin-top:20px;">Open Link →</a>
                    </div>
                <?php endif; ?>
                
                <div class="actions">
                    <?php if (!$is_downloaded): ?>
                        <button class="btn btn-download" onclick="downloadContent(<?php echo $content['id']; ?>)">📥 Download for Offline</button>
                    <?php else: ?>
                        <span class="btn" style="background:#e8f5e9; color:#4caf50;">✓ Downloaded</span>
                    <?php endif; ?>
                    
                    <a href="student/take_quiz.php?content_id=<?php echo $content['id']; ?>" class="btn btn-quiz">📝 Take Quiz</a>
                    <a href="dashboard.php" class="btn btn-back">← Back</a>
                </div>
                
                <div class="rating">
                    <h4>Rate this content</h4>
                    <div class="stars" id="stars">
                        <span class="star" data-rating="1">★</span>
                        <span class="star" data-rating="2">★</span>
                        <span class="star" data-rating="3">★</span>
                        <span class="star" data-rating="4">★</span>
                        <span class="star" data-rating="5">★</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        async function downloadContent(contentId) {
            if (!navigator.onLine) {
                alert('Please connect to internet to download');
                return;
            }
            
            try {
                const response = await fetch(`api/download.php?id=${contentId}`);
                const data = await response.json();
                if (data.success) {
                    alert('Content downloaded! You can now access it offline.');
                    location.reload();
                } else {
                    alert('Download failed: ' + data.message);
                }
            } catch (error) {
                alert('Download failed');
            }
        }
        
        // Rating system
        const stars = document.querySelectorAll('.star');
        stars.forEach(star => {
            star.addEventListener('click', async function() {
                const rating = this.dataset.rating;
                const response = await fetch('api/rate.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        content_id: <?php echo $content['id']; ?>,
                        rating: rating
                    })
                });
                
                if (response.ok) {
                    stars.forEach(s => {
                        if (s.dataset.rating <= rating) {
                            s.classList.add('active');
                        } else {
                            s.classList.remove('active');
                        }
                    });
                }
            });
        });
    </script>
</body>
</html>