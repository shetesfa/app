<?php
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$group_id = $_GET['id'] ?? 0;

// Get group info
$stmt = $pdo->prepare("SELECT c.* FROM chats c 
                       JOIN chat_participants cp ON c.id = cp.chat_id 
                       WHERE c.id = ? AND cp.user_id = ? AND c.type = 'group'");
$stmt->execute([$group_id, $_SESSION['user_id']]);
$group = $stmt->fetch();

if (!$group) {
    redirect('index.php');
}

// Get group members
$stmt = $pdo->prepare("SELECT u.id, u.name FROM users u 
                       JOIN chat_participants cp ON u.id = cp.user_id 
                       WHERE cp.chat_id = ?");
$stmt->execute([$group_id]);
$members = $stmt->fetchAll();

// Get messages
$stmt = $pdo->prepare("SELECT m.*, u.name as sender_name, DATE_FORMAT(m.created_at, '%H:%i') as time 
                       FROM messages m 
                       JOIN users u ON m.sender_id = u.id 
                       WHERE m.chat_id = ? 
                       ORDER BY m.created_at ASC LIMIT 100");
$stmt->execute([$group_id]);
$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($group['name']); ?> - Group Chat</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fb; height: 100vh; display: flex; flex-direction: column; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; }
        .header h3 { margin: 0; }
        .members { padding: 10px 20px; background: white; border-bottom: 1px solid #e0e0e0; font-size: 12px; color: #666; }
        .messages { flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 10px; }
        .message { max-width: 70%; padding: 8px 12px; border-radius: 10px; }
        .message.sent { align-self: flex-end; background: #e3f2fd; }
        .message.received { align-self: flex-start; background: white; }
        .message-sender { font-size: 12px; font-weight: bold; margin-bottom: 3px; color: #667eea; }
        .message-time { font-size: 10px; color: #999; margin-top: 3px; }
        .input-area { padding: 15px; background: white; border-top: 1px solid #e0e0e0; display: flex; gap: 10px; }
        .input-area input { flex: 1; padding: 10px; border: 2px solid #e0e0e0; border-radius: 20px; }
        .input-area button { padding: 10px 20px; background: #667eea; color: white; border: none; border-radius: 20px; cursor: pointer; }
        .back-btn { background: rgba(255,255,255,0.2); color: white; padding: 8px 15px; border-radius: 8px; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <h3><?php echo htmlspecialchars($group['name']); ?></h3>
        </div>
        <a href="index.php" class="back-btn">← Back</a>
    </div>
    
    <div class="members">
        👥 Members: <?php echo implode(', ', array_column($members, 'name')); ?>
    </div>
    
    <div class="messages" id="messagesArea">
        <?php foreach ($messages as $msg): ?>
        <div class="message <?php echo $msg['sender_id'] == $_SESSION['user_id'] ? 'sent' : 'received'; ?>">
            <?php if ($msg['sender_id'] != $_SESSION['user_id']): ?>
                <div class="message-sender"><?php echo htmlspecialchars($msg['sender_name']); ?></div>
            <?php endif; ?>
            <div><?php echo htmlspecialchars($msg['message']); ?></div>
            <div class="message-time"><?php echo $msg['time']; ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="input-area">
        <input type="text" id="messageInput" placeholder="Type a message..." onkeypress="if(event.key==='Enter') sendMessage()">
        <button onclick="sendMessage()">Send</button>
    </div>
    
    <script>
        async function sendMessage() {
            const input = document.getElementById('messageInput');
            const message = input.value.trim();
            if (!message) return;
            
            try {
                const response = await fetch('../api/send_group_message.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        chat_id: <?php echo $group_id; ?>,
                        message: message
                    })
                });
                
                if (response.ok) {
                    input.value = '';
                    location.reload();
                }
            } catch (error) {
                alert('Failed to send message');
            }
        }
        
        // Refresh messages every 3 seconds
        setInterval(() => {
            fetch(`?id=<?php echo $group_id; ?>`)
                .then(response => response.text())
                .then(html => {
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    document.getElementById('messagesArea').innerHTML = doc.getElementById('messagesArea').innerHTML;
                    document.getElementById('messagesArea').scrollTop = document.getElementById('messagesArea').scrollHeight;
                });
        }, 3000);
    </script>
</body>
</html>