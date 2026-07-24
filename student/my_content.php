<?php
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user = getUser($user_id);

// Get filters
$subject = $_GET['subject'] ?? 'all';
$grade = $_GET['grade'] ?? 'all';
$type = $_GET['type'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT c.*, u.name as teacher_name FROM content c JOIN users u ON c.teacher_id = u.id WHERE (c.language = ? OR c.language = 'en')";
$params = [$user['language']];

if ($subject !== 'all') {
    $query .= " AND c.subject = ?";
    $params[] = $subject;
}
if ($grade !== 'all') {
    $query .= " AND c.grade = ?";
    $params[] = $grade;
}
if ($type !== 'all') {
    $query .= " AND c.type = ?";
    $params[] = $type;
}
if ($search) {
    $query .= " AND (c.title LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY c.created_at DESC LIMIT 50";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$contents = $stmt->fetchAll();

// Get downloaded IDs
$stmt = $pdo->prepare("SELECT content_id FROM downloads WHERE user_id = ?");
$stmt->execute([$user_id]);
$downloaded = array_column($stmt->fetchAll(), 'content_id');

// Get subjects for filter
$stmt = $pdo->prepare("SELECT DISTINCT subject FROM content ORDER BY subject");
$stmt->execute();
$subjects = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Content - EduLink Ethiopia</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fb; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: white; padding: 20px; border-radius: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .search-bar { display: flex; gap: 10px; flex: 1; max-width: 400px; }
        .search-bar input { flex: 1; padding: 10px; border: 2px solid #e0e0e0; border-radius: 8px; }
        .search-bar button { padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 8px; cursor: pointer; }
        .filters { background: white; padding: 15px; border-radius: 15px; margin-bottom: 20px; display: flex; gap: 15px; flex-wrap: wrap; }
        .filters select { padding: 8px 15px; border: 2px solid #e0e0e0; border-radius: 8px; }
        .content-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; }
        .content-card { background: white; border-radius: 15px; overflow: hidden; transition: transform 0.3s; cursor: pointer; }
        .content-card:hover { transform: translateY(-5px); box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .content-thumbnail { height: 160px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; font-size: 48px; color: white; }
        .content-info { padding: 15px; }
        .content-title { font-weight: bold; font-size: 16px; margin-bottom: 8px; }
        .content-description { color: #666; font-size: 13px; margin-bottom: 10px; line-height: 1.4; }
        .content-meta { display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: #999; }
        .download-btn { background: #667eea; color: white; border: none; padding: 5px 12px; border-radius: 5px; cursor: pointer; font-size: 12px; }
        .downloaded-badge { background: #4caf50; color: white; padding: 5px 12px; border-radius: 5px; font-size: 12px; }
        .back-btn { background: #6c757d; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
        @media (max-width: 768px) { .content-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📚 Browse Lessons</h1>
            <div style="display: flex; gap: 10px;">
                <a href="offline_manager.php" class="back-btn">📱 Offline Manager</a>
                <a href="../dashboard.php" class="back-btn">← Back</a>
            </div>
        </div>
        
        <div class="search-bar">
            <form method="GET" style="display: flex; gap: 10px; width: 100%;">
                <input type="text" name="search" placeholder="Search lessons..." value="<?php echo htmlspecialchars($search); ?>">
                <button type="submit">Search</button>
                <?php if ($search): ?>
                    <a href="my_content.php" style="padding: 10px 15px; background:#e0e0e0; border-radius:8px; text-decoration:none; color:#333;">Clear</a>
                <?php endif; ?>
            </form>
        </div>
        
        <div class="filters">
            <select name="subject" onchange="location.href='?subject='+this.value+'&grade=<?php echo $grade; ?>&type=<?php echo $type; ?>'">
                <option value="all">All Subjects</option>
                <?php foreach ($subjects as $s): ?>
                    <option value="<?php echo $s['subject']; ?>" <?php echo $subject == $s['subject'] ? 'selected' : ''; ?>><?php echo $s['subject']; ?></option>
                <?php endforeach; ?>
            </select>
            
            <select name="grade" onchange="location.href='?subject=<?php echo $subject; ?>&grade='+this.value+'&type=<?php echo $type; ?>'">
                <option value="all">All Grades</option>
                <?php for($i=1;$i<=12;$i++): ?>
                    <option value="<?php echo $i; ?>" <?php echo $grade == $i ? 'selected' : ''; ?>>Grade <?php echo $i; ?></option>
                <?php endfor; ?>
            </select>
            
            <select name="type" onchange="location.href='?subject=<?php echo $subject; ?>&grade=<?php echo $grade; ?>&type='+this.value">
                <option value="all">All Types</option>
                <option value="video" <?php echo $type == 'video' ? 'selected' : ''; ?>>Video</option>
                <option value="pdf" <?php echo $type == 'pdf' ? 'selected' : ''; ?>>PDF</option>
                <option value="youtube" <?php echo $type == 'youtube' ? 'selected' : ''; ?>>YouTube</option>
                <option value="text" <?php echo $type == 'text' ? 'selected' : ''; ?>>Text</option>
            </select>
        </div>
        
        <div class="content-grid">
            <?php if ($contents): ?>
                <?php foreach ($contents as $content): ?>
                <div class="content-card" onclick="viewContent(<?php echo $content['id']; ?>)">
                    <div class="content-thumbnail">
                        <?php $icons = ['video' => '🎬', 'pdf' => '📄', 'youtube' => '▶️', 'text' => '📝']; echo $icons[$content['type']] ?? '📚'; ?>
                    </div>
                    <div class="content-info">
                        <div class="content-title"><?php echo htmlspecialchars($content['title']); ?></div>
                        <div class="content-description"><?php echo htmlspecialchars(substr($content['description'], 0, 100)); ?></div>
                        <div class="content-meta">
                            <span><?php echo $content['subject']; ?> • Grade <?php echo $content['grade']; ?></span>
                            <span>👨‍🏫 <?php echo $content['teacher_name']; ?></span>
                        </div>
                        <div class="content-meta" style="margin-top: 10px;">
                            <span>📥 <?php echo $content['downloads']; ?> downloads</span>
                            <?php if (in_array($content['id'], $downloaded)): ?>
                                <span class="downloaded-badge">✓ Downloaded</span>
                            <?php else: ?>
                                <button class="download-btn" onclick="event.stopPropagation(); downloadContent(<?php echo $content['id']; ?>)">Download</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="grid-column:1/-1; text-align:center; padding:60px; background:white; border-radius:15px;">
                    <div style="font-size:48px;">📭</div>
                    <h3>No content found</h3>
                    <p>Try different filters or check back later for new lessons</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
        function viewContent(id) {
            window.location.href = `../view_content.php?id=${id}`;
        }
        
        async function downloadContent(id) {
            if (!navigator.onLine) {
                alert('Please connect to internet to download content');
                return;
            }
            
            const btn = event.target;
            btn.textContent = 'Downloading...';
            btn.disabled = true;
            
            try {
                const response = await fetch(`../api/download.php?id=${id}`);
                const data = await response.json();
                
                if (data.success) {
                    alert('Content downloaded successfully!');
                    btn.textContent = '✓ Downloaded';
                    btn.style.background = '#4caf50';
                    location.reload();
                } else {
                    alert('Download failed: ' + data.message);
                    btn.textContent = 'Download';
                    btn.disabled = false;
                }
            } catch (error) {
                alert('Download failed. Please try again.');
                btn.textContent = 'Download';
                btn.disabled = false;
            }
        }
    </script>
</body>
</html>