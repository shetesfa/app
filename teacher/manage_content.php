<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('teacher')) {
    redirect('../login.php');
}

$teacher_id = $_SESSION['user_id'];

// Handle delete
if (isset($_POST['delete'])) {
    $content_id = $_POST['content_id'];
    $stmt = $pdo->prepare("DELETE FROM content WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$content_id, $teacher_id]);
    $success = "Content deleted successfully";
}

// Get teacher's content
$stmt = $pdo->prepare("SELECT * FROM content WHERE teacher_id = ? ORDER BY created_at DESC");
$stmt->execute([$teacher_id]);
$contents = $stmt->fetchAll();

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) as total, SUM(downloads) as total_downloads FROM content WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$stats = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Content - Teacher Panel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fb; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: white; padding: 20px; border-radius: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .header h1 { color: #333; font-size: 24px; }
        .btn { padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-danger { background: #f44336; color: white; }
        .btn-edit { background: #ff9800; color: white; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .stat-card { background: white; padding: 20px; border-radius: 15px; text-align: center; }
        .stat-number { font-size: 32px; font-weight: bold; color: #667eea; }
        .stat-label { color: #666; margin-top: 5px; }
        .content-table { background: white; border-radius: 15px; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #f8f9fa; font-weight: bold; color: #555; }
        .content-type { display: inline-block; padding: 4px 8px; border-radius: 5px; font-size: 12px; }
        .type-video { background: #e3f2fd; color: #1976d2; }
        .type-pdf { background: #ffebee; color: #c62828; }
        .type-youtube { background: #fce4ec; color: #c2185b; }
        .actions { display: flex; gap: 8px; }
        .actions button { padding: 5px 10px; font-size: 12px; }
        @media (max-width: 768px) { th, td { padding: 10px; } .actions { flex-direction: column; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📚 Manage My Content</h1>
            <div>
                <a href="upload_content.php" class="btn btn-primary">+ Upload New Content</a>
                <a href="../dashboard.php" class="btn" style="background:#6c757d; color:white;">← Back</a>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total Lessons</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_downloads']; ?></div>
                <div class="stat-label">Total Downloads</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($contents, function($c) { return $c['type'] === 'video'; })); ?></div>
                <div class="stat-label">Videos</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($contents, function($c) { return $c['type'] === 'pdf'; })); ?></div>
                <div class="stat-label">PDFs</div>
            </div>
        </div>
        
        <?php if (isset($success)): ?>
            <div style="background:#d4edda; color:#155724; padding:12px; border-radius:10px; margin-bottom:20px;"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="content-table">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Type</th>
                        <th>Subject</th>
                        <th>Grade</th>
                        <th>Downloads</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($contents): ?>
                        <?php foreach ($contents as $content): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($content['title']); ?></strong><br><small><?php echo htmlspecialchars(substr($content['description'], 0, 50)); ?></small></td>
                            <td><span class="content-type type-<?php echo $content['type']; ?>"><?php echo strtoupper($content['type']); ?></span></td>
                            <td><?php echo $content['subject']; ?></td>
                            <td>Grade <?php echo $content['grade']; ?></td>
                            <td><?php echo $content['downloads']; ?></td>
                            <td><?php echo date('M j, Y', strtotime($content['created_at'])); ?></td>
                            <td class="actions">
                                <a href="edit_content.php?id=<?php echo $content['id']; ?>" class="btn btn-edit" style="padding:5px 10px;">Edit</a>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this content?');">
                                    <input type="hidden" name="content_id" value="<?php echo $content['id']; ?>">
                                    <button type="submit" name="delete" class="btn btn-danger" style="padding:5px 10px;">Delete</button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr><td colspan="7" style="text-align:center; padding:40px;">No content uploaded yet. <a href="upload_content.php">Upload your first lesson</a></td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>