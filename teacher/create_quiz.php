<?php
require_once '../config.php';

if (!isLoggedIn() || !hasRole('teacher')) {
    redirect('../login.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $content_id = $_POST['content_id'] ?: null;
    $passing_score = $_POST['passing_score'];
    $time_limit = $_POST['time_limit'] ?: null;
    $language = $_POST['language'];
    
    // Build questions array
    $questions = [];
    if (isset($_POST['question_text'])) {
        foreach ($_POST['question_text'] as $i => $text) {
            if ($text) {
                $options = [
                    $_POST['option_0'][$i] ?? '',
                    $_POST['option_1'][$i] ?? '',
                    $_POST['option_2'][$i] ?? '',
                    $_POST['option_3'][$i] ?? ''
                ];
                $correct = $_POST['correct'][$i];
                $questions[] = [
                    'text' => $text,
                    'options' => $options,
                    'correct' => (int)$correct
                ];
            }
        }
    }
    
    if (count($questions) < 1) {
        $error = "Please add at least one question";
    } else {
        $stmt = $pdo->prepare("INSERT INTO quizzes (title, description, content_id, teacher_id, questions, passing_score, time_limit, language) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$title, $description, $content_id, $_SESSION['user_id'], json_encode($questions), $passing_score, $time_limit, $language])) {
            $success = "Quiz created successfully!";
        } else {
            $error = "Failed to create quiz";
        }
    }
}

// Get teacher's content for linking
$stmt = $pdo->prepare("SELECT id, title FROM content WHERE teacher_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$contents = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Quiz - Teacher Panel</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fb; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        .header { background: white; padding: 20px; border-radius: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .form-container { background: white; border-radius: 15px; padding: 30px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 500; color: #555; }
        input, select, textarea { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 16px; }
        .question-card { background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px; }
        .question-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; }
        .remove-question { background: #f44336; color: white; border: none; padding: 5px 10px; border-radius: 5px; cursor: pointer; }
        .option-row { display: flex; gap: 10px; margin-bottom: 10px; align-items: center; }
        .option-row input { flex: 1; }
        .correct-radio { width: auto; margin-right: 5px; }
        .btn-add { background: #667eea; color: white; border: none; padding: 10px 20px; border-radius: 8px; cursor: pointer; margin-top: 10px; }
        .btn-submit { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; width: 100%; padding: 14px; border: none; border-radius: 10px; font-size: 16px; font-weight: bold; cursor: pointer; margin-top: 20px; }
        .error { background: #fee; color: #c33; padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .success { background: #efe; color: #3c3; padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .back-btn { background: #6c757d; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📝 Create New Quiz</h1>
            <a href="manage_quiz.php" class="back-btn">← My Quizzes</a>
        </div>
        
        <div class="form-container">
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" id="quizForm">
                <div class="form-group">
                    <label>Quiz Title *</label>
                    <input type="text" name="title" required placeholder="e.g., Mathematics Chapter 1 Quiz">
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="3" placeholder="Describe what this quiz covers..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Link to Content (Optional)</label>
                    <select name="content_id">
                        <option value="">-- No linked content --</option>
                        <?php foreach ($contents as $content): ?>
                            <option value="<?php echo $content['id']; ?>"><?php echo htmlspecialchars($content['title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Passing Score (%)</label>
                    <input type="number" name="passing_score" value="70" min="0" max="100" required>
                </div>
                
                <div class="form-group">
                    <label>Time Limit (minutes, optional)</label>
                    <input type="number" name="time_limit" placeholder="Leave empty for no time limit">
                </div>
                
                <div class="form-group">
                    <label>Language</label>
                    <select name="language">
                        <option value="en">English</option>
                        <option value="am">አማርኛ</option>
                        <option value="om">Afaan Oromoo</option>
                        <option value="so">Somali</option>
                    </select>
                </div>
                
                <div id="questions-container">
                    <div class="question-card" data-index="0">
                        <div class="question-header">
                            <strong>Question 1</strong>
                            <button type="button" class="remove-question" onclick="removeQuestion(this)">Remove</button>
                        </div>
                        <div class="form-group">
                            <label>Question Text</label>
                            <input type="text" name="question_text[]" required placeholder="Enter your question">
                        </div>
                        <div class="option-row">
                            <input type="radio" name="correct[0]" value="0" class="correct-radio" required>
                            <input type="text" name="option_0[]" placeholder="Option A" required>
                        </div>
                        <div class="option-row">
                            <input type="radio" name="correct[0]" value="1" class="correct-radio">
                            <input type="text" name="option_1[]" placeholder="Option B" required>
                        </div>
                        <div class="option-row">
                            <input type="radio" name="correct[0]" value="2" class="correct-radio">
                            <input type="text" name="option_2[]" placeholder="Option C" required>
                        </div>
                        <div class="option-row">
                            <input type="radio" name="correct[0]" value="3" class="correct-radio">
                            <input type="text" name="option_3[]" placeholder="Option D" required>
                        </div>
                    </div>
                </div>
                
                <button type="button" class="btn-add" onclick="addQuestion()">+ Add Another Question</button>
                <button type="submit" class="btn-submit">Create Quiz</button>
            </form>
        </div>
    </div>
    
    <script>
        let questionCount = 1;
        
        function addQuestion() {
            const container = document.getElementById('questions-container');
            const newQuestion = document.createElement('div');
            newQuestion.className = 'question-card';
            newQuestion.setAttribute('data-index', questionCount);
            newQuestion.innerHTML = `
                <div class="question-header">
                    <strong>Question ${questionCount + 1}</strong>
                    <button type="button" class="remove-question" onclick="removeQuestion(this)">Remove</button>
                </div>
                <div class="form-group">
                    <label>Question Text</label>
                    <input type="text" name="question_text[]" required placeholder="Enter your question">
                </div>
                <div class="option-row">
                    <input type="radio" name="correct[${questionCount}]" value="0" class="correct-radio" required>
                    <input type="text" name="option_0[]" placeholder="Option A" required>
                </div>
                <div class="option-row">
                    <input type="radio" name="correct[${questionCount}]" value="1" class="correct-radio">
                    <input type="text" name="option_1[]" placeholder="Option B" required>
                </div>
                <div class="option-row">
                    <input type="radio" name="correct[${questionCount}]" value="2" class="correct-radio">
                    <input type="text" name="option_2[]" placeholder="Option C" required>
                </div>
                <div class="option-row">
                    <input type="radio" name="correct[${questionCount}]" value="3" class="correct-radio">
                    <input type="text" name="option_3[]" placeholder="Option D" required>
                </div>
            `;
            container.appendChild(newQuestion);
            questionCount++;
        }
        
        function removeQuestion(btn) {
            const card = btn.closest('.question-card');
            if (document.querySelectorAll('.question-card').length > 1) {
                card.remove();
                // Re-index
                document.querySelectorAll('.question-card').forEach((card, idx) => {
                    card.querySelector('strong').textContent = `Question ${idx + 1}`;
                });
            } else {
                alert('You must have at least one question');
            }
        }
    </script>
</body>
</html>