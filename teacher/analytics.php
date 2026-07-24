<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('teacher')) {
    redirect('../login.php');
}

$teacher_id = $_SESSION['user_id'];

// Get overall stats
$stmt = $pdo->prepare("SELECT COUNT(*) as total_students FROM users WHERE role = 'student'");
$stmt->execute();
$total_students = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) as total_content FROM content WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$total_content = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT SUM(downloads) as total_downloads FROM content WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$total_downloads = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) as total_quizzes FROM quizzes WHERE teacher_id = ?");
$stmt->execute([$teacher_id]);
$total_quizzes = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(DISTINCT user_id) as total_quiz_takers FROM quiz_attempts qa JOIN quizzes q ON qa.quiz_id = q.id WHERE q.teacher_id = ?");
$stmt->execute([$teacher_id]);
$total_quiz_takers = $stmt->fetchColumn();

// Get popular content
$stmt = $pdo->prepare("SELECT title, downloads, type FROM content WHERE teacher_id = ? ORDER BY downloads DESC LIMIT 5");
$stmt->execute([$teacher_id]);
$popular_content = $stmt->fetchAll();

// Get recent activity
$stmt = $pdo->prepare("SELECT qa.*, q.title as quiz_title, u.name as student_name 
                       FROM quiz_attempts qa 
                       JOIN quizzes q ON qa.quiz_id = q.id 
                       JOIN users u ON qa.user_id = u.id 
                       WHERE q.teacher_id = ? 
                       ORDER BY qa.completed_at DESC LIMIT 10");
$stmt->execute([$teacher_id]);
$recent_activity = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics - Teacher Panel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fb; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: white; padding: 20px; border-radius: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 15px; text-align: center; }
        .stat-number { font-size: 36px; font-weight: bold; color: #667eea; }
        .stat-label { color: #666; margin-top: 5px; }
        .section { background: white; border-radius: 15px; padding: 20px; margin-bottom: 20px; }
        .section h3 { margin-bottom: 15px; color: #333; }
        .content-list { list-style: none; }
        .content-list li { padding: 10px 0; border-bottom: 1px solid #e0e0e0; display: flex; justify-content: space-between; }
        .activity-item { padding: 12px; border-bottom: 1px solid #e0e0e0; }
        .activity-item strong { color: #667eea; }
        .back-btn { background: #6c757d; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Analytics Dashboard</h1>
            <a href="../dashboard.php" class="back-btn">← Back to Dashboard</a>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_students; ?></div>
                <div class="stat-label">Total Students</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_content; ?></div>
                <div class="stat-label">My Lessons</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_downloads; ?></div>
                <div class="stat-label">Total Downloads</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_quizzes; ?></div>
                <div class="stat-label">My Quizzes</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_quiz_takers; ?></div>
                <div class="stat-label">Quiz Takers</div>
            </div>
        </div>
        
        <div class="section">
            <h3>🔥 Most Popular Content</h3>
            <?php if ($popular_content): ?>
                <ul class="content-list">
                    <?php foreach ($popular_content as $content): ?>
                    <li>
                        <span><?php echo htmlspecialchars($content['title']); ?></span>
                        <span style="color:#667eea;"><?php echo $content['downloads']; ?> downloads</span>
                    </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p style="color:#999;">No content uploaded yet</p>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h3>📝 Recent Quiz Activity</h3>
            <?php if ($recent_activity): ?>
                <?php foreach ($recent_activity as $activity): ?>
                <div class="activity-item">
                    <strong><?php echo htmlspecialchars($activity['student_name']); ?></strong> scored 
                    <strong><?php echo $activity['score']; ?>%</strong> on 
                    "<?php echo htmlspecialchars($activity['quiz_title']); ?>"
                    <span style="color:#999; font-size:12px; float:right;"><?php echo date('M j, g:i a', strtotime($activity['completed_at'])); ?></span>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color:#999;">No quiz attempts yet</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>