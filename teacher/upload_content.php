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
    $type = $_POST['type'];
    $subject = sanitize($_POST['subject']);
    $grade = $_POST['grade'];
    $language = $_POST['language'];
    $tags = sanitize($_POST['tags']);
    $is_public = isset($_POST['is_public']) ? 1 : 0;
    
    $file_path = '';
    $youtube_id = '';
    $external_url = '';
    $thumbnail = '';
    
    if ($type === 'youtube') {
        $youtube_url = $_POST['youtube_url'];
        // Extract YouTube ID
        preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $youtube_url, $matches);
        $youtube_id = $matches[1] ?? '';
        $thumbnail = "https://img.youtube.com/vi/$youtube_id/maxresdefault.jpg";
    } elseif ($type === 'link') {
        $external_url = sanitize($_POST['external_url']);
    } elseif (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['video' => ['mp4', 'avi', 'mkv'], 'pdf' => ['pdf'], 'text' => ['txt', 'doc', 'docx']];
        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed_types[$type] ?? [])) {
            $target_dir = "../uploads/{$type}s/";
            $filename = time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
            $target_file = $target_dir . $filename;
            
            if (move_uploaded_file($_FILES['file']['tmp_name'], $target_file)) {
                $file_path = $target_file;
                
                // Generate thumbnail for videos
                if ($type === 'video' && extension_loaded('imagick')) {
                    // Thumbnail generation would go here
                }
            } else {
                $error = "Failed to upload file";
            }
        } else {
            $error = "File type not allowed";
        }
    }
    
    if (empty($error)) {
        $stmt = $pdo->prepare("INSERT INTO content (title, description, type, file_path, youtube_id, external_url, thumbnail, teacher_id, subject, grade, language, tags, is_public) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt->execute([$title, $description, $type, $file_path, $youtube_id, $external_url, $thumbnail, 
                           $_SESSION['user_id'], $subject, $grade, $language, $tags, $is_public])) {
            $success = "Content uploaded successfully!";
        } else {
            $error = "Failed to save to database";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Content - Teacher Panel</title>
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
            max-width: 800px;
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
        
        .form-container {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        input, select, textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .type-selector {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        
        .type-option {
            flex: 1;
            text-align: center;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .type-option.selected {
            border-color: #667eea;
            background: #f0f4ff;
        }
        
        .type-option input {
            display: none;
        }
        
        .file-input {
            border: 2px dashed #e0e0e0;
            padding: 30px;
            text-align: center;
            cursor: pointer;
            border-radius: 10px;
        }
        
        .file-input:hover {
            border-color: #667eea;
        }
        
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 20px;
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .success {
            background: #efe;
            color: #3c3;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .type-selector {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📤 Upload New Content</h1>
            <a href="manage_content.php" class="back-btn">← Back to Content</a>
        </div>
        
        <div class="form-container">
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data" id="uploadForm">
                <div class="form-group">
                    <label>Content Title *</label>
                    <input type="text" name="title" required placeholder="Enter title">
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" placeholder="Describe your content..."></textarea>
                </div>
                
                <div class="form-group">
                    <label>Content Type *</label>
                    <div class="type-selector">
                        <div class="type-option selected" onclick="selectType('video')">
                            <input type="radio" name="type" value="video" checked> 🎬 Video
                        </div>
                        <div class="type-option" onclick="selectType('pdf')">
                            <input type="radio" name="type" value="pdf"> 📄 PDF
                        </div>
                        <div class="type-option" onclick="selectType('text')">
                            <input type="radio" name="type" value="text"> 📝 Text
                        </div>
                        <div class="type-option" onclick="selectType('youtube')">
                            <input type="radio" name="type" value="youtube"> ▶️ YouTube
                        </div>
                        <div class="type-option" onclick="selectType('link')">
                            <input type="radio" name="type" value="link"> 🔗 External Link
                        </div>
                    </div>
                </div>
                
                <div id="videoUpload" class="form-group">
                    <label>Upload Video File</label>
                    <div class="file-input" onclick="document.getElementById('videoFile').click()">
                        📁 Click to select video file (MP4, AVI, MKV)
                        <input type="file" name="file" id="videoFile" accept="video/*" style="display:none">
                    </div>
                </div>
                
                <div id="pdfUpload" style="display:none;" class="form-group">
                    <label>Upload PDF File</label>
                    <div class="file-input" onclick="document.getElementById('pdfFile').click()">
                        📁 Click to select PDF file
                        <input type="file" name="file" id="pdfFile" accept=".pdf" style="display:none">
                    </div>
                </div>
                
                <div id="youtubeUpload" style="display:none;" class="form-group">
                    <label>YouTube URL</label>
                    <input type="url" name="youtube_url" placeholder="https://www.youtube.com/watch?v=...">
                </div>
                
                <div id="linkUpload" style="display:none;" class="form-group">
                    <label>External URL</label>
                    <input type="url" name="external_url" placeholder="https://...">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Subject *</label>
                        <select name="subject" required>
                            <option value="">Select Subject</option>
                            <option>Mathematics</option>
                            <option>Science</option>
                            <option>English</option>
                            <option>Amharic</option>
                            <option>Afaan Oromoo</option>
                            <option>Somali</option>
                            <option>History</option>
                            <option>Geography</option>
                            <option>Physics</option>
                            <option>Chemistry</option>
                            <option>Biology</option>
                            <option>ICT</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Grade Level *</label>
                        <select name="grade" required>
                            <option value="">Select Grade</option>
                            <?php for($i = 1; $i <= 12; $i++): ?>
                                <option value="<?php echo $i; ?>">Grade <?php echo $i; ?></option>
                            <?php endfor; ?>
                            <option value="university">University</option>
                            <option value="all">All Grades</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Language</label>
                        <select name="language">
                            <option value="en">English</option>
                            <option value="am">አማርኛ</option>
                            <option value="om">Afaan Oromoo</option>
                            <option value="so">Somali</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Tags (comma separated)</label>
                        <input type="text" name="tags" placeholder="math, algebra, grade1">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>
                        <input type="checkbox" name="is_public" checked> Make this content public
                    </label>
                </div>
                
                <button type="submit" class="btn-submit">Upload Content</button>
            </form>
        </div>
    </div>
    
    <script>
        function selectType(type) {
            // Update UI
            document.querySelectorAll('.type-option').forEach(opt => {
                opt.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            document.querySelector(`input[name="type"][value="${type}"]`).checked = true;
            
            // Show/hide appropriate upload fields
            document.getElementById('videoUpload').style.display = type === 'video' ? 'block' : 'none';
            document.getElementById('pdfUpload').style.display = type === 'pdf' ? 'block' : 'none';
            document.getElementById('youtubeUpload').style.display = type === 'youtube' ? 'block' : 'none';
            document.getElementById('linkUpload').style.display = type === 'link' ? 'block' : 'none';
        }
        
        // File input display
        document.getElementById('videoFile')?.addEventListener('change', function(e) {
            if (this.files[0]) {
                this.parentElement.innerHTML = `✓ ${this.files[0].name} selected<br><small>Click to change</small>`;
                this.parentElement.onclick = () => this.click();
            }
        });
        
        document.getElementById('pdfFile')?.addEventListener('change', function(e) {
            if (this.files[0]) {
                this.parentElement.innerHTML = `✓ ${this.files[0].name} selected<br><small>Click to change</small>`;
                this.parentElement.onclick = () => this.click();
            }
        });
        
        // Form validation
        document.getElementById('uploadForm').addEventListener('submit', function(e) {
            const type = document.querySelector('input[name="type"]:checked').value;
            
            if (type === 'video') {
                const file = document.getElementById('videoFile').files[0];
                if (!file) {
                    e.preventDefault();
                    alert('Please select a video file');
                }
            } else if (type === 'pdf') {
                const file = document.getElementById('pdfFile').files[0];
                if (!file) {
                    e.preventDefault();
                    alert('Please select a PDF file');
                }
            } else if (type === 'youtube') {
                const url = document.querySelector('input[name="youtube_url"]').value;
                if (!url) {
                    e.preventDefault();
                    alert('Please enter YouTube URL');
                }
            } else if (type === 'link') {
                const url = document.querySelector('input[name="external_url"]').value;
                if (!url) {
                    e.preventDefault();
                    alert('Please enter external URL');
                }
            }
        });
    </script>
</body>
</html>