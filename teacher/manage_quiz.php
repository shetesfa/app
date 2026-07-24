<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('teacher')) {
    redirect('../login.php');
}

$teacher_id = $_SESSION['user_id'];

// Handle delete
if (isset($_POST['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM quizzes WHERE id = ? AND teacher_id = ?");
    $stmt->execute([$_POST['quiz_id'], $teacher_id]);
    $success = "Quiz deleted successfully";
}

// Get teacher's quizzes
$stmt = $pdo->prepare("SELECT q.*, 
                       (SELECT COUNT(*) FROM quiz_attempts WHERE quiz_id = q.id) as attempts_count,
                       (SELECT AVG(score) FROM quiz_attempts WHERE quiz_id = q.id) as avg_score
                       FROM quizzes q WHERE q.teacher_id = ? ORDER BY q.created_at DESC");
$stmt->execute([$teacher_id]);
$quizzes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Quizzes - Teacher Panel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fb; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: white; padding: 20px; border-radius: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .btn { padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-danger { background: #f44336; color: white; }
        .quiz-card { background: white; border-radius: 15px; padding: 20px; margin-bottom: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .quiz-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 10px; }
        .quiz-title { font-size: 18px; font-weight: bold; color: #333; }
        .quiz-stats { display: flex; gap: 20px; margin: 10px 0; font-size: 14px; color: #666; }
        .quiz-actions { display: flex; gap: 10px; margin-top: 10px; }
        .empty-state { text-align: center; padding: 60px; background: white; border-radius: 15px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📝 My Quizzes</h1>
            <div>
                <a href="create_quiz.php" class="btn btn-primary">+ Create New Quiz</a>
                <a href="../dashboard.php" class="btn" style="background:#6c757d; color:white;">← Back</a>
            </div>
        </div>
        
        <?php if (isset($success)): ?>
            <div style="background:#d4edda; color:#155724; padding:12px; border-radius:10px; margin-bottom:20px;"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($quizzes): ?>
            <?php foreach ($quizzes as $quiz): ?>
            <div class="quiz-card">
                <div class="quiz-header">
                    <span class="quiz-title"><?php echo htmlspecialchars($quiz['title']); ?></span>
                    <span style="background:#e3f2fd; padding:4px 12px; border-radius:20px; font-size:12px;"><?php echo $quiz['language']; ?></span>
                </div>
                <p style="color:#666; margin-bottom:10px;"><?php echo htmlspecialchars($quiz['description']); ?></p>
                <div class="quiz-stats">
                    <span>📊 Passing: <?php echo $quiz['passing_score']; ?>%</span>
                    <span>📝 Attempts: <?php echo $quiz['attempts_count']; ?></span>
                    <span>⭐ Avg Score: <?php echo round($quiz['avg_score'], 1); ?>%</span>
                    <span>❓ <?php echo count(json_decode($quiz['questions'], true)); ?> questions</span>
                </div>
                <div class="quiz-actions">
                    <a href="edit_quiz.php?id=<?php echo $quiz['id']; ?>" class="btn" style="background:#ff9800; color:white;">Edit</a>
                    <a href="quiz_results.php?id=<?php echo $quiz['id']; ?>" class="btn" style="background:#2196f3; color:white;">View Results</a>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this quiz? All attempts will be lost.');">
                        <input type="hidden" name="quiz_id" value="<?php echo $quiz['id']; ?>">
                        <button type="submit" name="delete" class="btn btn-danger">Delete</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <div style="font-size:48px; margin-bottom:20px;">📝</div>
                <h3>No Quizzes Yet</h3>
                <p style="margin:10px 0 20px;">Create your first quiz to test your students</p>
                <a href="create_quiz.php" class="btn btn-primary">Create Quiz</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>