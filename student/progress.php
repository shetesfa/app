<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];

// Get quiz attempts
$stmt = $pdo->prepare("SELECT qa.*, q.title as quiz_title, q.passing_score 
                       FROM quiz_attempts qa 
                       JOIN quizzes q ON qa.quiz_id = q.id 
                       WHERE qa.user_id = ? 
                       ORDER BY qa.completed_at DESC");
$stmt->execute([$user_id]);
$attempts = $stmt->fetchAll();

// Get downloaded content count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ?");
$stmt->execute([$user_id]);
$downloaded_count = $stmt->fetchColumn();

// Calculate average score
$stmt = $pdo->prepare("SELECT AVG(score) FROM quiz_attempts WHERE user_id = ?");
$stmt->execute([$user_id]);
$avg_score = round($stmt->fetchColumn(), 1);

// Get best score
$stmt = $pdo->prepare("SELECT MAX(score) FROM quiz_attempts WHERE user_id = ?");
$stmt->execute([$user_id]);
$best_score = round($stmt->fetchColumn(), 1);

// Get total quizzes taken
$stmt = $pdo->prepare("SELECT COUNT(DISTINCT quiz_id) FROM quiz_attempts WHERE user_id = ?");
$stmt->execute([$user_id]);
$total_quizzes = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Progress - EduLink Ethiopia</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fb; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        .header { background: white; padding: 20px; border-radius: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 15px; text-align: center; }
        .stat-number { font-size: 36px; font-weight: bold; color: #667eea; }
        .stat-label { color: #666; margin-top: 5px; }
        .section { background: white; border-radius: 15px; padding: 20px; margin-bottom: 20px; }
        .section h3 { margin-bottom: 15px; color: #333; }
        .attempt-item { padding: 15px; border-bottom: 1px solid #e0e0e0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .attempt-score { font-weight: bold; font-size: 18px; }
        .passed { color: #4caf50; }
        .failed { color: #f44336; }
        .progress-bar { background: #e0e0e0; height: 8px; border-radius: 4px; overflow: hidden; width: 150px; }
        .progress-fill { background: #667eea; height: 100%; transition: width 0.3s; }
        .back-btn { background: #6c757d; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
        @media (max-width: 768px) { .attempt-item { flex-direction: column; align-items: flex-start; } }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📈 My Learning Progress</h1>
            <a href="../dashboard.php" class="back-btn">← Back</a>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $downloaded_count; ?></div>
                <div class="stat-label">Lessons Downloaded</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $total_quizzes; ?></div>
                <div class="stat-label">Quizzes Taken</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $avg_score; ?>%</div>
                <div class="stat-label">Average Score</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $best_score; ?>%</div>
                <div class="stat-label">Best Score</div>
            </div>
        </div>
        
        <div class="section">
            <h3>📝 Quiz History</h3>
            <?php if ($attempts): ?>
                <?php foreach ($attempts as $attempt): ?>
                <div class="attempt-item">
                    <div>
                        <strong><?php echo htmlspecialchars($attempt['quiz_title']); ?></strong>
                        <div style="font-size:12px; color:#999;"><?php echo date('F j, Y, g:i a', strtotime($attempt['completed_at'])); ?></div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: <?php echo $attempt['score']; ?>%"></div>
                        </div>
                        <div class="attempt-score <?php echo $attempt['score'] >= $attempt['passing_score'] ? 'passed' : 'failed'; ?>">
                            <?php echo $attempt['score']; ?>%
                        </div>
                        <div>
                            <?php if ($attempt['score'] >= $attempt['passing_score']): ?>
                                ✅ Passed
                            <?php else: ?>
                                ❌ Failed
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align:center; padding:40px; color:#999;">No quizzes taken yet. Start learning!</p>
            <?php endif; ?>
        </div>
        
        <div class="section">
            <h3>💡 Study Tips</h3>
            <ul style="margin-left: 20px; color: #666;">
                <li>Download lessons for offline access when internet is unavailable</li>
                <li>Review quiz answers to understand your mistakes</li>
                <li>Practice regularly to improve your scores</li>
                <li>Join group chats to discuss topics with classmates</li>
                <li>Use the video call feature to ask teachers questions</li>
            </ul>
        </div>
    </div>
</body>
</html>