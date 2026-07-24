<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('student')) {
    redirect('../login.php');
}

$quiz_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Check if already attempted
$stmt = $pdo->prepare("SELECT id FROM quiz_attempts WHERE quiz_id = ? AND user_id = ?");
$stmt->execute([$quiz_id, $user_id]);
if ($stmt->rowCount() > 0) {
    redirect('progress.php?msg=already_taken');
}

// Get quiz
$stmt = $pdo->prepare("SELECT * FROM quizzes WHERE id = ?");
$stmt->execute([$quiz_id]);
$quiz = $stmt->fetch();

if (!$quiz) {
    redirect('my_content.php');
}

$questions = json_decode($quiz['questions'], true);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $answers = $_POST['answers'] ?? [];
    $score = 0;
    
    foreach ($questions as $index => $question) {
        if (isset($answers[$index]) && $answers[$index] == $question['correct']) {
            $score++;
        }
    }
    
    $percentage = ($score / count($questions)) * 100;
    $passed = $percentage >= $quiz['passing_score'];
    
    // Save attempt
    $stmt = $pdo->prepare("INSERT INTO quiz_attempts (quiz_id, user_id, score, answers) VALUES (?, ?, ?, ?)");
    $stmt->execute([$quiz_id, $user_id, $percentage, json_encode($answers)]);
    
    // Update progress
    $stmt = $pdo->prepare("INSERT INTO progress (user_id, quiz_id, score) VALUES (?, ?, ?)");
    $stmt->execute([$user_id, $quiz_id, $percentage]);
    
    $success = "Quiz completed! You scored $percentage%";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($quiz['title']); ?> - Quiz</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fb; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        .quiz-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 20px; margin-bottom: 20px; }
        .quiz-title { font-size: 28px; margin-bottom: 10px; }
        .quiz-meta { display: flex; gap: 20px; margin-top: 15px; font-size: 14px; }
        .question-card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .question-text { font-size: 18px; font-weight: bold; margin-bottom: 20px; }
        .option { margin-bottom: 12px; display: flex; align-items: center; gap: 10px; padding: 10px; border: 2px solid #e0e0e0; border-radius: 10px; cursor: pointer; transition: all 0.3s; }
        .option:hover { border-color: #667eea; background: #f8f9fa; }
        .option input { width: 20px; height: 20px; cursor: pointer; }
        .option label { flex: 1; cursor: pointer; }
        .btn-submit { width: 100%; padding: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 10px; font-size: 18px; font-weight: bold; cursor: pointer; margin-top: 20px; }
        .result-card { background: white; border-radius: 15px; padding: 30px; text-align: center; }
        .score { font-size: 48px; font-weight: bold; color: #667eea; margin: 20px 0; }
        .back-btn { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #6c757d; color: white; text-decoration: none; border-radius: 8px; }
        .timer { position: fixed; top: 20px; right: 20px; background: #333; color: white; padding: 10px 20px; border-radius: 30px; font-weight: bold; }
        @media (max-width: 768px) { .quiz-header { padding: 20px; } .quiz-title { font-size: 22px; } }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($success): ?>
            <div class="result-card">
                <h2>🎉 Quiz Completed!</h2>
                <div class="score"><?php echo round($percentage, 1); ?>%</div>
                <p>You answered <?php echo $score; ?> out of <?php echo count($questions); ?> questions correctly.</p>
                <p>Passing score: <?php echo $quiz['passing_score']; ?>%</p>
                <p style="margin-top: 15px; color: <?php echo $passed ? '#4caf50' : '#f44336'; ?>">
                    <?php echo $passed ? '✅ Congratulations! You passed!' : '❌ You did not pass. Try again!'; ?>
                </p>
                <a href="progress.php" class="back-btn">View My Progress</a>
                <a href="../dashboard.php" class="back-btn" style="margin-left:10px;">Back to Dashboard</a>
            </div>
        <?php else: ?>
            <div class="quiz-header">
                <div class="quiz-title"><?php echo htmlspecialchars($quiz['title']); ?></div>
                <p><?php echo htmlspecialchars($quiz['description']); ?></p>
                <div class="quiz-meta">
                    <span>📝 <?php echo count($questions); ?> questions</span>
                    <span>🎯 Passing: <?php echo $quiz['passing_score']; ?>%</span>
                    <?php if ($quiz['time_limit']): ?>
                        <span>⏱️ <?php echo $quiz['time_limit']; ?> minutes</span>
                    <?php endif; ?>
                </div>
            </div>
            
            <form method="POST" action="" id="quizForm">
                <?php foreach ($questions as $index => $question): ?>
                <div class="question-card">
                    <div class="question-text"><?php echo ($index + 1) . '. ' . htmlspecialchars($question['text']); ?></div>
                    <?php foreach ($question['options'] as $optIndex => $option): ?>
                    <div class="option" onclick="selectOption(this, 'q<?php echo $index; ?>_opt<?php echo $optIndex; ?>')">
                        <input type="radio" name="answers[<?php echo $index; ?>]" value="<?php echo $optIndex; ?>" id="q<?php echo $index; ?>_opt<?php echo $optIndex; ?>" required>
                        <label for="q<?php echo $index; ?>_opt<?php echo $optIndex; ?>"><?php echo chr(65 + $optIndex) . '. ' . htmlspecialchars($option); ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
                
                <button type="submit" class="btn-submit">Submit Quiz</button>
            </form>
            
            <?php if ($quiz['time_limit']): ?>
            <div class="timer" id="timer"><?php echo $quiz['time_limit']; ?>:00</div>
            <script>
                let timeLeft = <?php echo $quiz['time_limit'] * 60; ?>;
                const timerElement = document.getElementById('timer');
                const timer = setInterval(() => {
                    if (timeLeft <= 0) {
                        clearInterval(timer);
                        document.getElementById('quizForm').submit();
                    } else {
                        timeLeft--;
                        const minutes = Math.floor(timeLeft / 60);
                        const seconds = timeLeft % 60;
                        timerElement.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
                    }
                }, 1000);
            </script>
            <?php endif; ?>
        <?php endif; ?>
    </div>
    
    <script>
        function selectOption(div, inputId) {
            const radio = document.getElementById(inputId);
            radio.checked = true;
            
            // Remove highlight from all options in this question
            const parent = div.parentElement;
            parent.querySelectorAll('.option').forEach(opt => {
                opt.style.background = '';
                opt.style.borderColor = '#e0e0e0';
            });
            
            // Highlight selected option
            div.style.background = '#f0f4ff';
            div.style.borderColor = '#667eea';
        }
    </script>
</body>
</html>