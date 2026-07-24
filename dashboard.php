<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user = getUser($user_id);

// Get statistics
$stmt = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ?");
$stmt->execute([$user_id]);
$downloaded_count = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM quiz_attempts WHERE user_id = ?");
$stmt->execute([$user_id]);
$quiz_count = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT AVG(score) FROM quiz_attempts WHERE user_id = ?");
$stmt->execute([$user_id]);
$avg_score = round($stmt->fetchColumn() ?? 0, 1);

// Get recent content - Fixed: removed language filter since column doesn't exist
$stmt = $pdo->prepare("SELECT * FROM content ORDER BY created_at DESC LIMIT 12");
$stmt->execute();
$recent_content = $stmt->fetchAll();

// Get unread messages count
$unread_count = getUnreadMessages($user_id);

// Get pending quizzes for students - Fixed: removed grade filter since column doesn't exist
$pending_quizzes = [];
if ($user_role === 'student') {
    $stmt = $pdo->prepare("SELECT q.* FROM quizzes q 
                           LEFT JOIN quiz_attempts qa ON q.id = qa.quiz_id AND qa.user_id = ?
                           WHERE qa.id IS NULL 
                           ORDER BY q.created_at DESC LIMIT 5");
    $stmt->execute([$user_id]);
    $pending_quizzes = $stmt->fetchAll();
}

// Get notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$user_id]);
$notifications = $stmt->fetchAll();

// Mark notifications as read after viewing
if (isset($_GET['read_notifications'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
    $stmt->execute([$user_id]);
}

// Calculate learning streak (simplified)
$learning_streak = 7; // In production, calculate from actual login data
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - EduLink Ethiopia</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: #f5f7fb;
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 280px;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            transition: all 0.3s;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .logo {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .logo span {
            color: #ffd700;
        }
        
        .user-info {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }
        
        .user-avatar {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
            margin: 0 auto 15px;
        }
        
        .user-name {
            font-size: 18px;
            font-weight: bold;
        }
        
        .user-role {
            font-size: 14px;
            opacity: 0.8;
            margin-top: 5px;
        }
        
        .nav-menu {
            list-style: none;
        }
        
        .nav-item {
            margin-bottom: 5px;
        }
        
        .nav-link {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            color: white;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s;
            gap: 12px;
        }
        
        .nav-link:hover, .nav-link.active {
            background: rgba(255,255,255,0.2);
        }
        
        .nav-icon {
            font-size: 20px;
        }
        
        .badge {
            background: #f44336;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 12px;
            margin-left: auto;
        }
        
        /* Main Content */
        .main-content {
            margin-left: 280px;
            padding: 20px;
        }
        
        /* Header */
        .header {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .welcome {
            font-size: 24px;
            color: #333;
        }
        
        .welcome small {
            font-size: 14px;
            color: #666;
            display: block;
            margin-top: 5px;
        }
        
        .header-actions {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        
        .notification-icon {
            position: relative;
            cursor: pointer;
            font-size: 24px;
        }
        
        .notification-badge {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #f44336;
            color: white;
            border-radius: 50%;
            padding: 2px 6px;
            font-size: 11px;
        }
        
        .avatar {
            width: 40px;
            height: 40px;
            background: #667eea;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }
        
        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .stat-info h3 {
            font-size: 14px;
            color: #666;
            margin-bottom: 8px;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #667eea;
        }
        
        .stat-icon {
            font-size: 48px;
            opacity: 0.3;
        }
        
        /* Quick Actions */
        .quick-actions {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .action-btn {
            background: white;
            border: none;
            padding: 12px 24px;
            border-radius: 10px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 500;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: all 0.3s;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        /* Content Sections */
        .section-title {
            font-size: 20px;
            margin: 25px 0 15px;
            color: #333;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .content-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }
        
        .content-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s;
            cursor: pointer;
        }
        
        .content-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .content-thumbnail {
            height: 160px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
        }
        
        .content-info {
            padding: 15px;
        }
        
        .content-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 8px;
            color: #333;
        }
        
        .content-description {
            color: #666;
            font-size: 13px;
            margin-bottom: 10px;
            line-height: 1.4;
        }
        
        .content-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: #999;
        }
        
        .download-badge {
            background: #e8f5e9;
            color: #4caf50;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
        }
        
        /* Language Selector */
        .language-selector {
            position: fixed;
            bottom: 20px;
            left: 20px;
            padding: 8px 12px;
            border-radius: 8px;
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            cursor: pointer;
            z-index: 1001;
        }
        
        .language-selector option {
            color: #333;
            background: white;
        }
        
        /* Notification Panel */
        .notification-panel {
            position: fixed;
            top: 0;
            right: -400px;
            width: 380px;
            height: 100%;
            background: white;
            box-shadow: -5px 0 30px rgba(0,0,0,0.1);
            transition: right 0.3s;
            z-index: 2000;
            overflow-y: auto;
        }
        
        .notification-panel.open {
            right: 0;
        }
        
        .notification-header {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .notification-list {
            padding: 10px;
        }
        
        .notification-item {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
            cursor: pointer;
        }
        
        .notification-item:hover {
            background: #f8f9fa;
        }
        
        .notification-item strong {
            display: block;
            margin-bottom: 5px;
        }
        
        .notification-item p {
            font-size: 13px;
            color: #666;
            margin: 5px 0;
        }
        
        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1999;
            display: none;
        }
        
        .overlay.show {
            display: block;
        }
        
        /* Mobile Menu Button */
        .menu-toggle {
            display: none;
            position: fixed;
            top: 15px;
            left: 15px;
            background: #667eea;
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 10px;
            font-size: 24px;
            cursor: pointer;
            z-index: 1002;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.open {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 60px 15px 15px;
            }
            
            .menu-toggle {
                display: block;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .notification-panel {
                width: 100%;
                right: -100%;
            }
        }
    </style>
</head>
<body>
    <button class="menu-toggle" onclick="toggleSidebar()">☰</button>
    
    <div class="sidebar" id="sidebar">
        <div class="logo">EduLink <span>Ethiopia</span></div>
        
        <div class="user-info">
            <div class="user-avatar"><?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?></div>
            <div class="user-name"><?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></div>
            <div class="user-role"><?php echo ucfirst($_SESSION['role'] ?? ''); ?></div>
        </div>
        
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link active">
                    <span class="nav-icon">🏠</span>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="<?php echo $user_role === 'teacher' ? 'teacher/manage_content.php' : 'student/my_content.php'; ?>" class="nav-link">
                    <span class="nav-icon">📚</span>
                    <span>My Content</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="chat/index.php" class="nav-link">
                    <span class="nav-icon">💬</span>
                    <span>Messages</span>
                    <?php if ($unread_count > 0): ?>
                        <span class="badge"><?php echo $unread_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php if ($user_role === 'teacher'): ?>
            <li class="nav-item">
                <a href="teacher/upload_content.php" class="nav-link">
                    <span class="nav-icon">📤</span>
                    <span>Upload Content</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="teacher/create_quiz.php" class="nav-link">
                    <span class="nav-icon">📝</span>
                    <span>Create Quiz</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="teacher/analytics.php" class="nav-link">
                    <span class="nav-icon">📊</span>
                    <span>Analytics</span>
                </a>
            </li>
            <?php else: ?>
            <li class="nav-item">
                <a href="student/take_quiz.php" class="nav-link">
                    <span class="nav-icon">✍️</span>
                    <span>Take Quiz</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="student/progress.php" class="nav-link">
                    <span class="nav-icon">📈</span>
                    <span>My Progress</span>
                </a>
            </li>
            <?php endif; ?>
            <li class="nav-item">
                <a href="student/offline_manager.php" class="nav-link">
                    <span class="nav-icon">📱</span>
                    <span>Offline Manager</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="call/video_call.php" class="nav-link">
                    <span class="nav-icon">🎥</span>
                    <span>Video Call</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="profile.php" class="nav-link">
                    <span class="nav-icon">👤</span>
                    <span>Profile</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="logout.php" class="nav-link">
                    <span class="nav-icon">🚪</span>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
        
        <select class="language-selector" id="languageSelect" onchange="changeLanguage(this.value)">
            <option value="en">English</option>
            <option value="am">አማርኛ</option>
            <option value="om">Afaan Oromoo</option>
            <option value="so">Somali</option>
        </select>
    </div>
    
    <div class="main-content">
        <div class="header">
            <div class="welcome">
                Welcome back, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?>!
                <small><?php echo date('l, F j, Y'); ?></small>
            </div>
            <div class="header-actions">
                <div class="notification-icon" onclick="toggleNotifications()">
                    🔔
                    <?php if (count($notifications) > 0): ?>
                        <span class="notification-badge"><?php echo count($notifications); ?></span>
                    <?php endif; ?>
                </div>
                <div class="avatar" onclick="location.href='profile.php'" title="View Profile">
                    <?php echo strtoupper(substr($_SESSION['user_name'] ?? 'U', 0, 1)); ?>
                </div>
            </div>
        </div>
        
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Content Downloaded</h3>
                    <div class="stat-number"><?php echo $downloaded_count; ?></div>
                </div>
                <div class="stat-icon">📥</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Quizzes Completed</h3>
                    <div class="stat-number"><?php echo $quiz_count; ?></div>
                </div>
                <div class="stat-icon">📝</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Average Score</h3>
                    <div class="stat-number"><?php echo $avg_score; ?>%</div>
                </div>
                <div class="stat-icon">🎯</div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <h3>Learning Streak</h3>
                    <div class="stat-number"><?php echo $learning_streak; ?></div>
                </div>
                <div class="stat-icon">🔥</div>
            </div>
        </div>
        
        <div class="quick-actions">
            <button class="action-btn" onclick="location.href='<?php echo $user_role === 'teacher' ? 'teacher/upload_content.php' : 'student/my_content.php'; ?>'">
                📥 <?php echo $user_role === 'teacher' ? 'Upload Lesson' : 'Browse Content'; ?>
            </button>
            <button class="action-btn" onclick="location.href='call/video_call.php'">
                🎥 Start Video Call
            </button>
            <button class="action-btn" onclick="location.href='chat/index.php'">
                💬 Group Chat
            </button>
            <button class="action-btn" onclick="location.href='student/offline_manager.php'">
                📱 Manage Offline
            </button>
        </div>
        
        <div class="section-title">
            <span>📖 Recent Lessons</span>
            <a href="content.php" style="font-size: 14px; color: #667eea; text-decoration: none;">View All →</a>
        </div>
        
        <div class="content-grid">
            <?php foreach ($recent_content as $content): ?>
            <div class="content-card" onclick="viewContent(<?php echo $content['id']; ?>)">
                <div class="content-thumbnail">
                    <?php
                    $icons = ['video' => '🎬', 'pdf' => '📄', 'youtube' => '▶️', 'text' => '📝', 'link' => '🔗'];
                    echo $icons[$content['type']] ?? '📚';
                    ?>
                </div>
                <div class="content-info">
                    <div class="content-title"><?php echo htmlspecialchars($content['title']); ?></div>
                    <div class="content-description"><?php echo htmlspecialchars(substr($content['description'] ?? '', 0, 80)); ?></div>
                    <div class="content-meta">
                        <span><?php echo htmlspecialchars($content['subject'] ?? 'General'); ?> • Grade <?php echo $content['grade'] ?? 'All'; ?></span>
                        <?php if (isDownloaded($user_id, $content['id'])): ?>
                            <span class="download-badge">✓ Downloaded</span>
                        <?php else: ?>
                            <button class="download-badge" onclick="event.stopPropagation(); downloadContent(<?php echo $content['id']; ?>)" style="background:#667eea; color:white; border:none; cursor:pointer;">Download</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            
            <?php if (empty($recent_content)): ?>
            <div style="text-align: center; padding: 40px; color: #999; grid-column: 1 / -1;">
                <div style="font-size: 48px; margin-bottom: 15px;">📚</div>
                <p>No lessons available yet. Check back later!</p>
            </div>
            <?php endif; ?>
        </div>
        
        <?php if ($pending_quizzes): ?>
        <div class="section-title">
            <span>✍️ Pending Quizzes</span>
            <a href="student/take_quiz.php" style="font-size: 14px; color: #667eea; text-decoration: none;">Take Quiz →</a>
        </div>
        
        <div class="content-grid">
            <?php foreach ($pending_quizzes as $quiz): ?>
            <div class="content-card" onclick="location.href='student/take_quiz.php?id=<?php echo $quiz['id']; ?>'">
                <div class="content-thumbnail" style="background: linear-gradient(135deg, #ff9800 0%, #f44336 100%);">📝</div>
                <div class="content-info">
                    <div class="content-title"><?php echo htmlspecialchars($quiz['title']); ?></div>
                    <div class="content-description"><?php echo htmlspecialchars(substr($quiz['description'] ?? '', 0, 80)); ?></div>
                    <div class="content-meta">
                        <span>Passing: <?php echo $quiz['passing_score']; ?>%</span>
                        <?php if ($quiz['time_limit']): ?>
                            <span>⏱️ <?php echo $quiz['time_limit']; ?> min</span>
                        <?php endif; ?>
                        <button class="download-badge" style="background:#4caf50; color:white; border:none; cursor:pointer;">Take Quiz</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Notification Panel -->
    <div class="overlay" id="overlay" onclick="toggleNotifications()"></div>
    <div class="notification-panel" id="notificationPanel">
        <div class="notification-header">
            <h3>Notifications</h3>
            <button onclick="toggleNotifications()" style="background:none; border:none; font-size:20px; cursor:pointer;">✕</button>
        </div>
        <div class="notification-list">
            <?php if ($notifications): ?>
                <?php foreach ($notifications as $notification): ?>
                    <div class="notification-item">
                        <strong><?php echo htmlspecialchars($notification['title']); ?></strong>
                        <p><?php echo htmlspecialchars($notification['message']); ?></p>
                        <small style="color:#999;"><?php echo date('M j, g:i a', strtotime($notification['created_at'])); ?></small>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #999;">
                    <div style="font-size: 48px; margin-bottom: 10px;">🔔</div>
                    No new notifications
                </div>
            <?php endif; ?>
        </div>
        <?php if ($notifications): ?>
            <div style="padding: 15px; border-top: 1px solid #e0e0e0;">
                <a href="?read_notifications=1" style="color: #667eea; text-decoration: none;">Mark all as read</a>
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        // Translations for multi-language support
        const translations = {
            en: {},
            am: {},
            om: {},
            so: {}
        };
        
        function changeLanguage(lang) {
            localStorage.setItem('preferred_language', lang);
            location.reload();
        }
        
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('open');
        }
        
        function toggleNotifications() {
            const panel = document.getElementById('notificationPanel');
            const overlay = document.getElementById('overlay');
            panel.classList.toggle('open');
            overlay.classList.toggle('show');
        }
        
        async function downloadContent(contentId) {
            if (!navigator.onLine) {
                alert('Please connect to internet to download content');
                return;
            }
            
            const btn = event.target;
            btn.textContent = 'Downloading...';
            btn.disabled = true;
            
            try {
                const response = await fetch(`api/download.php?id=${contentId}`);
                const data = await response.json();
                
                if (data.success) {
                    alert('Content downloaded successfully! You can now access it offline.');
                    btn.textContent = '✓ Downloaded';
                    btn.style.background = '#4caf50';
                    
                    // Save to IndexedDB for offline access
                    saveToOfflineStorage(contentId, data);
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
        
        function saveToOfflineStorage(contentId, data) {
            let offlineContent = JSON.parse(localStorage.getItem('offline_content') || '[]');
            if (!offlineContent.find(c => c.id == contentId)) {
                offlineContent.push({
                    id: contentId,
                    title: data.title,
                    type: data.type,
                    savedAt: new Date().toISOString()
                });
                localStorage.setItem('offline_content', JSON.stringify(offlineContent));
            }
        }
        
        function viewContent(contentId) {
            const offlineContent = JSON.parse(localStorage.getItem('offline_content') || '[]');
            const isOffline = offlineContent.find(c => c.id == contentId);
            
            if (isOffline && !navigator.onLine) {
                window.location.href = `view_offline.php?id=${contentId}`;
            } else {
                window.location.href = `view_content.php?id=${contentId}`;
            }
        }
        
        // Load saved language
        const savedLang = localStorage.getItem('preferred_language');
        if (savedLang) {
            document.getElementById('languageSelect').value = savedLang;
        }
        
        // Check offline status
        function checkOfflineStatus() {
            if (!navigator.onLine) {
                const banner = document.createElement('div');
                banner.style.cssText = 'position:fixed;bottom:0;left:0;right:0;background:#ffc107;color:#333;text-align:center;padding:10px;z-index:10000;font-size:14px;';
                banner.innerHTML = '⚠️ You are offline. Downloaded content is available.';
                document.body.appendChild(banner);
            }
        }
        
        window.addEventListener('load', checkOfflineStatus);
        window.addEventListener('online', () => location.reload());
        window.addEventListener('offline', checkOfflineStatus);
        
        // Service Worker registration
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(err => console.log('SW registration failed:', err));
        }
        
        // IndexedDB for offline storage
        let db;
        const request = indexedDB.open('EduLinkDB', 1);
        
        request.onerror = (event) => {
            console.log('IndexedDB error:', event);
        };
        
        request.onupgradeneeded = (event) => {
            db = event.target.result;
            if (!db.objectStoreNames.contains('offline_content')) {
                db.createObjectStore('offline_content', { keyPath: 'id' });
            }
            if (!db.objectStoreNames.contains('offline_messages')) {
                db.createObjectStore('offline_messages', { keyPath: 'id', autoIncrement: true });
            }
        };
        
        request.onsuccess = (event) => {
            db = event.target.result;
            console.log('IndexedDB connected');
        };
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const menuToggle = document.querySelector('.menu-toggle');
            
            if (window.innerWidth <= 768) {
                if (!sidebar.contains(e.target) && e.target !== menuToggle && sidebar.classList.contains('open')) {
                    sidebar.classList.remove('open');
                }
            }
        });
    </script>
</body>
</html>