<?php
require_once '../config.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Create group
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_group'])) {
    $group_name = sanitize($_POST['group_name']);
    $members = $_POST['members'] ?? [];
    $members[] = $user_id; // Add creator
    
    if ($group_name && count($members) >= 2) {
        $stmt = $pdo->prepare("INSERT INTO chats (name, type, created_by) VALUES (?, 'group', ?)");
        $stmt->execute([$group_name, $user_id]);
        $chat_id = $pdo->lastInsertId();
        
        foreach ($members as $member) {
            $stmt = $pdo->prepare("INSERT INTO chat_participants (chat_id, user_id) VALUES (?, ?)");
            $stmt->execute([$chat_id, $member]);
        }
        
        $success = "Group created successfully!";
    } else {
        $error = "Please provide group name and at least one member";
    }
}

// Get all users for adding to group
$stmt = $pdo->prepare("SELECT id, name FROM users WHERE id != ? ORDER BY name");
$stmt->execute([$user_id]);
$users = $stmt->fetchAll();

// Get user's groups
$stmt = $pdo->prepare("SELECT c.* FROM chats c 
                       JOIN chat_participants cp ON c.id = cp.chat_id 
                       WHERE cp.user_id = ? AND c.type = 'group'");
$stmt->execute([$user_id]);
$groups = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Group Chat - EduLink Ethiopia</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fb; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; }
        .header { background: white; padding: 20px; border-radius: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .form-container { background: white; border-radius: 15px; padding: 30px; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 500; }
        input, select { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 10px; }
        .member-list { max-height: 200px; overflow-y: auto; border: 2px solid #e0e0e0; border-radius: 10px; padding: 10px; }
        .member-item { padding: 8px; cursor: pointer; }
        .member-item:hover { background: #f0f4ff; }
        .member-item input { width: auto; margin-right: 10px; }
        .btn { padding: 12px 24px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 10px; cursor: pointer; }
        .group-card { background: white; border-radius: 15px; padding: 15px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        .error { background: #fee; color: #c33; padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .success { background: #efe; color: #3c3; padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .back-btn { background: #6c757d; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👥 Group Chats</h1>
            <a href="index.php" class="back-btn">← Back to Chats</a>
        </div>
        
        <div class="form-container">
            <h3>Create New Group</h3>
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Group Name</label>
                    <input type="text" name="group_name" required placeholder="e.g., Grade 10 Math Study Group">
                </div>
                
                <div class="form-group">
                    <label>Add Members</label>
                    <div class="member-list">
                        <?php foreach ($users as $user): ?>
                        <div class="member-item" onclick="toggleMember(this)">
                            <input type="checkbox" name="members[]" value="<?php echo $user['id']; ?>">
                            <?php echo htmlspecialchars($user['name']); ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <button type="submit" name="create_group" class="btn">Create Group</button>
            </form>
        </div>
        
        <h3 style="margin: 20px 0 10px;">Your Groups</h3>
        <?php if ($groups): ?>
            <?php foreach ($groups as $group): ?>
            <div class="group-card">
                <div>
                    <strong><?php echo htmlspecialchars($group['name']); ?></strong>
                    <div style="font-size:12px; color:#666;">Created: <?php echo date('M j, Y', strtotime($group['created_at'])); ?></div>
                </div>
                <a href="group_messages.php?id=<?php echo $group['id']; ?>" class="btn" style="padding:8px 16px;">Open Chat</a>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div style="text-align:center; padding:40px; background:white; border-radius:15px; color:#999;">
                No groups yet. Create your first group!
            </div>
        <?php endif; ?>
    </div>
    
    <script>
        function toggleMember(div) {
            const checkbox = div.querySelector('input');
            checkbox.checked = !checkbox.checked;
            div.style.background = checkbox.checked ? '#f0f4ff' : '';
        }
    </script>
</body>
</html>