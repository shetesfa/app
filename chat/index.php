<?php
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$user_name = $_SESSION['user_name'];

// Get all private chats
$stmt = $pdo->prepare("
    SELECT DISTINCT 
        CASE 
            WHEN m.sender_id = ? THEN m.receiver_id 
            ELSE m.sender_id 
        END as other_user_id,
        u.name as other_user_name,
        u.role as other_user_role,
        u.is_online,
        (SELECT message FROM messages 
         WHERE (sender_id = ? AND receiver_id = other_user_id) 
            OR (sender_id = other_user_id AND receiver_id = ?) 
         ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages 
         WHERE (sender_id = ? AND receiver_id = other_user_id) 
            OR (sender_id = other_user_id AND receiver_id = ?) 
         ORDER BY created_at DESC LIMIT 1) as last_time,
        (SELECT COUNT(*) FROM messages 
         WHERE receiver_id = ? AND sender_id = other_user_id AND is_read = 0) as unread
    FROM messages m 
    JOIN users u ON (u.id = CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END)
    WHERE m.sender_id = ? OR m.receiver_id = ?
    GROUP BY other_user_id
    ORDER BY last_time DESC
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
$private_chats = $stmt->fetchAll();

// Get user's groups
$stmt = $pdo->prepare("
    SELECT c.*, 
           (SELECT message FROM messages WHERE chat_id = c.id ORDER BY created_at DESC LIMIT 1) as last_message,
           (SELECT created_at FROM messages WHERE chat_id = c.id ORDER BY created_at DESC LIMIT 1) as last_time,
           (SELECT COUNT(*) FROM chat_participants WHERE chat_id = c.id) as member_count
    FROM chats c 
    JOIN chat_participants cp ON c.id = cp.chat_id 
    WHERE cp.user_id = ? AND c.type = 'group'
    ORDER BY c.created_at DESC
");
$stmt->execute([$user_id]);
$groups = $stmt->fetchAll();

// Get all users for new chat (teachers see students, students see teachers)
if ($user_role === 'teacher') {
    // Teachers see their students
    $stmt = $pdo->prepare("
        SELECT u.id, u.name, u.is_online 
        FROM users u 
        INNER JOIN teacher_students ts ON u.id = ts.student_id 
        WHERE ts.teacher_id = ? AND ts.status = 'active'
        ORDER BY u.name
    ");
    $stmt->execute([$user_id]);
} else {
    // Students see all teachers and their connected teachers
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.name, u.is_online 
        FROM users u 
        LEFT JOIN teacher_students ts ON u.id = ts.teacher_id AND ts.student_id = ?
        WHERE u.role = 'teacher' OR ts.teacher_id = u.id
        ORDER BY u.name
    ");
    $stmt->execute([$user_id]);
}
$available_users = $stmt->fetchAll();

// Get online users
$online_users = array_filter($available_users, function($u) { return $u['is_online'] == 1; });

// Get total unread messages
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0 AND chat_id IS NULL");
$stmt->execute([$user_id]);
$total_unread = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - EduLink Ethiopia</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f5f7fb;
            height: 100vh;
            overflow: hidden;
        }
        
        .chat-container {
            display: flex;
            height: 100vh;
            max-width: 1400px;
            margin: 0 auto;
            background: white;
        }
        
        /* Sidebar */
        .sidebar {
            width: 350px;
            border-right: 1px solid #e0e0e0;
            display: flex;
            flex-direction: column;
            background: white;
        }
        
        .sidebar-header {
            padding: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .sidebar-header h2 {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .unread-badge {
            background: #f44336;
            color: white;
            border-radius: 50%;
            padding: 2px 8px;
            font-size: 12px;
        }
        
        .tab-buttons {
            display: flex;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .tab-btn {
            flex: 1;
            padding: 12px;
            border: none;
            background: none;
            cursor: pointer;
            font-weight: 500;
            color: #666;
            transition: all 0.3s;
            border-bottom: 2px solid transparent;
        }
        
        .tab-btn.active {
            color: #667eea;
            border-bottom-color: #667eea;
        }
        
        .search-box {
            padding: 10px 15px;
            border-bottom: 1px solid #e0e0e0;
        }
        
        .search-box input {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            font-size: 14px;
            background: #f5f7fb;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .chat-list {
            flex: 1;
            overflow-y: auto;
        }
        
        .chat-item {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            cursor: pointer;
            transition: background 0.3s;
            border-bottom: 1px solid #f5f5f5;
            gap: 12px;
        }
        
        .chat-item:hover {
            background: #f8f9fa;
        }
        
        .chat-item.active {
            background: #e3f2fd;
            border-left: 3px solid #667eea;
        }
        
        .chat-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: #667eea;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .chat-avatar.group {
            background: #ff9800;
        }
        
        .chat-info {
            flex: 1;
            min-width: 0;
        }
        
        .chat-name {
            font-weight: 600;
            margin-bottom: 3px;
            color: #333;
        }
        
        .chat-last-message {
            font-size: 12px;
            color: #999;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .chat-meta {
            text-align: right;
            flex-shrink: 0;
        }
        
        .chat-time {
            font-size: 11px;
            color: #999;
            margin-bottom: 3px;
        }
        
        .unread-count {
            background: #667eea;
            color: white;
            border-radius: 50%;
            padding: 1px 6px;
            font-size: 11px;
            display: inline-block;
        }
        
        .online-dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            background: #4caf50;
            border-radius: 50%;
            margin-right: 5px;
        }
        
        /* Main Chat Area */
        .main-chat {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: #f8f9fa;
        }
        
        .chat-header {
            padding: 15px 20px;
            background: white;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .chat-header-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .chat-header-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #667eea;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }
        
        .chat-header-name {
            font-weight: 600;
            font-size: 16px;
        }
        
        .chat-header-status {
            font-size: 12px;
            color: #999;
        }
        
        .chat-header-actions {
            display: flex;
            gap: 10px;
        }
        
        .header-btn {
            padding: 8px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
        }
        
        .invite-btn {
            background: #4caf50;
            color: white;
        }
        
        .group-btn {
            background: #ff9800;
            color: white;
        }
        
        .back-btn {
            background: #6c757d;
            color: white;
        }
        
        .messages-area {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .message-wrapper {
            display: flex;
            gap: 10px;
            max-width: 70%;
        }
        
        .message-wrapper.sent {
            align-self: flex-end;
            flex-direction: row-reverse;
        }
        
        .message-wrapper.received {
            align-self: flex-start;
        }
        
        .message-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #667eea;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: bold;
            flex-shrink: 0;
        }
        
        .message-bubble {
            padding: 10px 15px;
            border-radius: 15px;
            position: relative;
        }
        
        .message-wrapper.sent .message-bubble {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom-right-radius: 5px;
        }
        
        .message-wrapper.received .message-bubble {
            background: white;
            color: #333;
            border: 1px solid #e0e0e0;
            border-bottom-left-radius: 5px;
        }
        
        .message-sender {
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 3px;
            color: #667eea;
        }
        
        .message-time {
            font-size: 10px;
            opacity: 0.7;
            margin-top: 5px;
            text-align: right;
        }
        
        .message-date-divider {
            text-align: center;
            font-size: 12px;
            color: #999;
            margin: 15px 0;
        }
        
        .message-date-divider span {
            background: #f8f9fa;
            padding: 5px 15px;
            border-radius: 15px;
        }
        
        .message-input-area {
            padding: 15px 20px;
            background: white;
            border-top: 1px solid #e0e0e0;
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .message-input-area input {
            flex: 1;
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            font-size: 14px;
        }
        
        .message-input-area input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .send-btn {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: #667eea;
            color: white;
            border: none;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .send-btn:hover {
            background: #5a6fd6;
            transform: scale(1.05);
        }
        
        .empty-state {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #999;
        }
        
        .empty-state .icon {
            font-size: 64px;
            margin-bottom: 20px;
        }
        
        .empty-state h3 {
            margin-bottom: 10px;
        }
        
        /* Modal */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 3000;
            display: none;
            align-items: center;
            justify-content: center;
        }
        
        .modal-overlay.show {
            display: flex;
        }
        
        .modal {
            background: white;
            border-radius: 20px;
            padding: 30px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .modal h3 {
            margin-bottom: 20px;
            color: #333;
        }
        
        .modal .form-group {
            margin-bottom: 20px;
        }
        
        .modal label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        .modal input, .modal textarea, .modal select {
            width: 100%;
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 14px;
        }
        
        .modal input:focus, .modal textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }
        
        .modal-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 14px;
        }
        
        .modal-btn.primary {
            background: #667eea;
            color: white;
        }
        
        .modal-btn.secondary {
            background: #e0e0e0;
            color: #333;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                position: fixed;
                z-index: 100;
                height: 100vh;
            }
            
            .sidebar.hidden {
                display: none;
            }
            
            .main-chat {
                position: fixed;
                width: 100%;
            }
            
            .message-wrapper {
                max-width: 85%;
            }
        }
    </style>
</head>
<body>
    <div class="chat-container">
        <!-- Sidebar -->
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h2>
                    💬 Messages
                    <?php if ($total_unread > 0): ?>
                        <span class="unread-badge"><?php echo $total_unread; ?></span>
                    <?php endif; ?>
                </h2>
                <div style="display: flex; gap: 10px; margin-top: 10px;">
                    <button class="header-btn invite-btn" onclick="showInviteModal()" style="flex:1;">
                        <?php echo $user_role === 'teacher' ? '📨 Invite Student' : '🔗 Join Class'; ?>
                    </button>
                    <button class="header-btn group-btn" onclick="showCreateGroupModal()" style="flex:1;">👥 New Group</button>
                </div>
            </div>
            
            <div class="tab-buttons">
                <button class="tab-btn active" onclick="switchTab('private')">Private</button>
                <button class="tab-btn" onclick="switchTab('groups')">Groups</button>
                <button class="tab-btn" onclick="switchTab('online')">Online</button>
            </div>
            
            <div class="search-box">
                <input type="text" placeholder="Search conversations..." id="searchInput" onkeyup="filterChats()">
            </div>
            
            <!-- Private Chats -->
            <div class="chat-list" id="privateChats">
                <?php foreach ($private_chats as $chat): ?>
                <div class="chat-item" onclick="loadPrivateChat(<?php echo $chat['other_user_id']; ?>, '<?php echo addslashes($chat['other_user_name']); ?>', '<?php echo $chat['other_user_role']; ?>')">
                    <div class="chat-avatar"><?php echo strtoupper(substr($chat['other_user_name'], 0, 1)); ?></div>
                    <div class="chat-info">
                        <div class="chat-name">
                            <?php if ($chat['is_online']): ?>
                                <span class="online-dot"></span>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($chat['other_user_name']); ?>
                            <span style="font-size:11px; color:#999;">(<?php echo $chat['other_user_role']; ?>)</span>
                        </div>
                        <div class="chat-last-message"><?php echo htmlspecialchars(substr($chat['last_message'] ?? 'No messages', 0, 50)); ?></div>
                    </div>
                    <div class="chat-meta">
                        <div class="chat-time"><?php echo $chat['last_time'] ? date('H:i', strtotime($chat['last_time'])) : ''; ?></div>
                        <?php if ($chat['unread'] > 0): ?>
                            <span class="unread-count"><?php echo $chat['unread']; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($private_chats)): ?>
                <div style="text-align:center; padding:40px; color:#999;">
                    <div style="font-size:48px;">💬</div>
                    <p>No conversations yet</p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Group Chats -->
            <div class="chat-list" id="groupChats" style="display:none;">
                <?php foreach ($groups as $group): ?>
                <div class="chat-item" onclick="loadGroupChat(<?php echo $group['id']; ?>, '<?php echo addslashes($group['name']); ?>')">
                    <div class="chat-avatar group">👥</div>
                    <div class="chat-info">
                        <div class="chat-name"><?php echo htmlspecialchars($group['name']); ?></div>
                        <div class="chat-last-message"><?php echo htmlspecialchars(substr($group['last_message'] ?? 'No messages', 0, 50)); ?></div>
                    </div>
                    <div class="chat-meta">
                        <div class="chat-time"><?php echo $group['last_time'] ? date('H:i', strtotime($group['last_time'])) : ''; ?></div>
                        <div style="font-size:11px; color:#999;"><?php echo $group['member_count']; ?> members</div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($groups)): ?>
                <div style="text-align:center; padding:40px; color:#999;">
                    <div style="font-size:48px;">👥</div>
                    <p>No groups yet</p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Online Users -->
            <div class="chat-list" id="onlineChats" style="display:none;">
                <?php foreach ($available_users as $user): ?>
                <?php if ($user['id'] != $user_id): ?>
                <div class="chat-item" onclick="loadPrivateChat(<?php echo $user['id']; ?>, '<?php echo addslashes($user['name']); ?>', '')">
                    <div class="chat-avatar"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></div>
                    <div class="chat-info">
                        <div class="chat-name">
                            <?php if ($user['is_online']): ?>
                                <span class="online-dot"></span>
                            <?php endif; ?>
                            <?php echo htmlspecialchars($user['name']); ?>
                        </div>
                        <div class="chat-last-message" style="color: <?php echo $user['is_online'] ? '#4caf50' : '#999'; ?>;">
                            <?php echo $user['is_online'] ? 'Online' : 'Offline'; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Main Chat Area -->
        <div class="main-chat" id="mainChat">
            <div class="chat-header" id="chatHeader">
                <div class="chat-header-info">
                    <div class="chat-header-avatar">💬</div>
                    <div>
                        <div class="chat-header-name" id="currentChatName">Select a conversation</div>
                        <div class="chat-header-status" id="currentChatStatus"></div>
                    </div>
                </div>
                <div class="chat-header-actions">
                    <button class="header-btn back-btn" onclick="window.location.href='../dashboard.php'">← Dashboard</button>
                </div>
            </div>
            
            <div class="messages-area" id="messagesArea">
                <div class="empty-state">
                    <div class="icon">💬</div>
                    <h3>Welcome to Messages</h3>
                    <p>Select a conversation to start chatting</p>
                </div>
            </div>
            
            <div class="message-input-area" id="messageInputArea" style="display:none;">
                <input type="text" id="messageInput" placeholder="Type a message..." onkeypress="if(event.key==='Enter')sendMessage()">
                <button class="send-btn" onclick="sendMessage()">➤</button>
            </div>
        </div>
    </div>
    
    <!-- Invite Student Modal -->
    <div class="modal-overlay" id="inviteModal">
        <div class="modal">
            <h3><?php echo $user_role === 'teacher' ? '📨 Invite Student' : '🔗 Join with Invite Code'; ?></h3>
            
            <?php if ($user_role === 'teacher'): ?>
            <form id="inviteForm" onsubmit="sendInvitation(event)">
                <div class="form-group">
                    <label>Student Username or Email</label>
                    <input type="text" id="inviteUsername" placeholder="Enter username or email" required>
                </div>
                <div class="form-group">
                    <label>Message (Optional)</label>
                    <textarea id="inviteMessage" rows="3" placeholder="Add a personal message..."></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="modal-btn secondary" onclick="closeModal('inviteModal')">Cancel</button>
                    <button type="submit" class="modal-btn primary">Send Invitation</button>
                </div>
            </form>
            <?php else: ?>
            <form onsubmit="acceptInvitation(event)">
                <div class="form-group">
                    <label>Invite Code</label>
                    <input type="text" id="inviteCode" placeholder="Enter invite code from your teacher" required>
                </div>
                <div class="modal-actions">
                    <button type="button" class="modal-btn secondary" onclick="closeModal('inviteModal')">Cancel</button>
                    <button type="submit" class="modal-btn primary">Join Class</button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Create Group Modal -->
    <div class="modal-overlay" id="createGroupModal">
        <div class="modal">
            <h3>👥 Create New Group</h3>
            <form onsubmit="createGroup(event)">
                <div class="form-group">
                    <label>Group Name</label>
                    <input type="text" id="groupName" placeholder="e.g., Grade 10 Math Study Group" required>
                </div>
                <div class="form-group">
                    <label>Add Members</label>
                    <div style="max-height:200px; overflow-y:auto; border:2px solid #e0e0e0; border-radius:10px; padding:10px;">
                        <?php foreach ($available_users as $user): ?>
                        <?php if ($user['id'] != $user_id): ?>
                        <label style="display:flex; align-items:center; gap:8px; padding:8px; cursor:pointer; border-radius:5px;" onmouseover="this.style.background='#f0f4ff'" onmouseout="this.style.background=''">
                            <input type="checkbox" name="members[]" value="<?php echo $user['id']; ?>">
                            <span><?php echo htmlspecialchars($user['name']); ?></span>
                            <?php if ($user['is_online']): ?>
                                <span style="font-size:11px; color:#4caf50;">● Online</span>
                            <?php endif; ?>
                        </label>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-actions">
                    <button type="button" class="modal-btn secondary" onclick="closeModal('createGroupModal')">Cancel</button>
                    <button type="submit" class="modal-btn primary">Create Group</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        let currentChatType = null; // 'private' or 'group'
        let currentChatId = null;
        let currentChatName = '';
        let pollingInterval = null;
        
        // Tab switching
        function switchTab(tab) {
            document.getElementById('privateChats').style.display = tab === 'private' ? 'block' : 'none';
            document.getElementById('groupChats').style.display = tab === 'groups' ? 'block' : 'none';
            document.getElementById('onlineChats').style.display = tab === 'online' ? 'block' : 'none';
            
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');
        }
        
        // Filter chats
        function filterChats() {
            const search = document.getElementById('searchInput').value.toLowerCase();
            document.querySelectorAll('.chat-item').forEach(item => {
                const name = item.querySelector('.chat-name')?.textContent.toLowerCase() || '';
                const message = item.querySelector('.chat-last-message')?.textContent.toLowerCase() || '';
                item.style.display = (name.includes(search) || message.includes(search)) ? 'flex' : 'none';
            });
        }
        
        // Load private chat
        function loadPrivateChat(userId, userName, userRole) {
            currentChatType = 'private';
            currentChatId = userId;
            currentChatName = userName;
            
            document.getElementById('currentChatName').textContent = userName;
            document.getElementById('currentChatStatus').textContent = userRole ? `(${userRole})` : '';
            document.getElementById('messageInputArea').style.display = 'flex';
            
            // Highlight active chat
            document.querySelectorAll('.chat-item').forEach(item => item.classList.remove('active'));
            event.currentTarget?.classList.add('active');
            
            loadMessages(userId);
            
            if (pollingInterval) clearInterval(pollingInterval);
            pollingInterval = setInterval(() => loadMessages(userId), 3000);
            
            // Mark as read
            fetch('../api/mark_read.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({user_id: userId})
            });
        }
        
        // Load group chat
        function loadGroupChat(groupId, groupName) {
            currentChatType = 'group';
            currentChatId = groupId;
            currentChatName = groupName;
            
            document.getElementById('currentChatName').textContent = groupName;
            document.getElementById('currentChatStatus').textContent = 'Group';
            document.getElementById('messageInputArea').style.display = 'flex';
            
            document.querySelectorAll('.chat-item').forEach(item => item.classList.remove('active'));
            event.currentTarget?.classList.add('active');
            
            loadGroupMessages(groupId);
            
            if (pollingInterval) clearInterval(pollingInterval);
            pollingInterval = setInterval(() => loadGroupMessages(groupId), 3000);
        }
        
        // Load private messages
        async function loadMessages(userId) {
            try {
                const response = await fetch(`../api/get_messages.php?user_id=${userId}`);
                const data = await response.json();
                
                const messagesArea = document.getElementById('messagesArea');
                let lastDate = null;
                
                messagesArea.innerHTML = data.messages.map(msg => {
                    const msgDate = new Date(msg.created_at).toLocaleDateString();
                    let dateDivider = '';
                    if (msgDate !== lastDate) {
                        lastDate = msgDate;
                        dateDivider = `<div class="message-date-divider"><span>${msgDate}</span></div>`;
                    }
                    
                    return `
                        ${dateDivider}
                        <div class="message-wrapper ${msg.is_sent ? 'sent' : 'received'}">
                            ${!msg.is_sent ? `<div class="message-avatar">${(msg.sender_name || 'U').charAt(0).toUpperCase()}</div>` : ''}
                            <div class="message-bubble">
                                ${!msg.is_sent ? `<div class="message-sender">${msg.sender_name || 'Unknown'}</div>` : ''}
                                ${msg.message}
                                <div class="message-time">${msg.time}</div>
                            </div>
                        </div>
                    `;
                }).join('');
                
                messagesArea.scrollTop = messagesArea.scrollHeight;
            } catch (error) {
                console.error('Error loading messages:', error);
            }
        }
        
        // Load group messages
        async function loadGroupMessages(groupId) {
            try {
                const response = await fetch(`../api/get_group_messages.php?group_id=${groupId}`);
                const data = await response.json();
                
                const messagesArea = document.getElementById('messagesArea');
                messagesArea.innerHTML = data.messages.map(msg => `
                    <div class="message-wrapper ${msg.is_sent ? 'sent' : 'received'}">
                        ${!msg.is_sent ? `<div class="message-avatar">${(msg.sender_name || 'U').charAt(0).toUpperCase()}</div>` : ''}
                        <div class="message-bubble">
                            ${!msg.is_sent ? `<div class="message-sender">${msg.sender_name || 'Unknown'}</div>` : ''}
                            ${msg.message}
                            <div class="message-time">${msg.time}</div>
                        </div>
                    </div>
                `).join('');
                
                messagesArea.scrollTop = messagesArea.scrollHeight;
            } catch (error) {
                console.error('Error loading group messages:', error);
            }
        }
        
        // Send message
        async function sendMessage() {
            const input = document.getElementById('messageInput');
            const message = input.value.trim();
            
            if (!message) return;
            
            if (currentChatType === 'private') {
                await sendPrivateMessage();
            } else if (currentChatType === 'group') {
                await sendGroupMessage();
            }
            
            input.value = '';
        }
        
        async function sendPrivateMessage() {
            const message = document.getElementById('messageInput').value.trim();
            if (!message || !currentChatId) return;
            
            try {
                const response = await fetch('../api/send_message.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        receiver_id: currentChatId,
                        message: message
                    })
                });
                
                if (response.ok) {
                    loadMessages(currentChatId);
                }
            } catch (error) {
                saveOfflineMessage(currentChatId, message);
                alert('Message saved offline. Will send when online.');
            }
        }
        
        async function sendGroupMessage() {
            const message = document.getElementById('messageInput').value.trim();
            if (!message || !currentChatId) return;
            
            try {
                const response = await fetch('../api/send_group_message.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        chat_id: currentChatId,
                        message: message
                    })
                });
                
                if (response.ok) {
                    loadGroupMessages(currentChatId);
                }
            } catch (error) {
                alert('Failed to send message. Please try again.');
            }
        }
        
        function saveOfflineMessage(receiverId, message) {
            let offlineMessages = JSON.parse(localStorage.getItem('offline_messages') || '[]');
            offlineMessages.push({
                receiver_id: receiverId,
                message: message,
                timestamp: new Date().toISOString()
            });
            localStorage.setItem('offline_messages', JSON.stringify(offlineMessages));
        }
        
        // Invitation system
        async function sendInvitation(event) {
            event.preventDefault();
            
            const username = document.getElementById('inviteUsername').value;
            const message = document.getElementById('inviteMessage').value;
            
            try {
                const response = await fetch('../api/send_invitation.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({username, message})
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert(`Invitation sent! Share this code with student: ${data.invite_code}`);
                    closeModal('inviteModal');
                    location.reload();
                } else {
                    alert('Failed to send invitation: ' + data.message);
                }
            } catch (error) {
                alert('Error sending invitation');
            }
        }
        
        async function acceptInvitation(event) {
            event.preventDefault();
            
            const code = document.getElementById('inviteCode').value;
            
            try {
                const response = await fetch('../api/accept_invitation.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({code})
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('Successfully joined the class!');
                    closeModal('inviteModal');
                    location.reload();
                } else {
                    alert('Failed to join: ' + data.message);
                }
            } catch (error) {
                alert('Error accepting invitation');
            }
        }
        
        // Create group
        async function createGroup(event) {
            event.preventDefault();
            
            const name = document.getElementById('groupName').value;
            const members = Array.from(document.querySelectorAll('input[name="members[]"]:checked'))
                .map(cb => cb.value);
            
            try {
                const response = await fetch('../api/create_group.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({name, members})
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('Group created successfully!');
                    closeModal('createGroupModal');
                    location.reload();
                } else {
                    alert('Failed to create group');
                }
            } catch (error) {
                alert('Error creating group');
            }
        }
        
        // Modal functions
        function showInviteModal() {
            document.getElementById('inviteModal').classList.add('show');
        }
        
        function showCreateGroupModal() {
            document.getElementById('createGroupModal').classList.add('show');
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }
        
        // Close modals on outside click
        document.querySelectorAll('.modal-overlay').forEach(overlay => {
            overlay.addEventListener('click', function(e) {
                if (e.target === this) {
                    this.classList.remove('show');
                }
            });
        });
        
        // Sync offline messages when online
        window.addEventListener('online', async () => {
            const offlineMessages = JSON.parse(localStorage.getItem('offline_messages') || '[]');
            for (const msg of offlineMessages) {
                await fetch('../api/send_message.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(msg)
                });
            }
            localStorage.removeItem('offline_messages');
            location.reload();
        });
        
        // Service worker
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(console.log);
        }
    </script>
</body>
</html>