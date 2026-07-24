<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$user = getUser($user_id);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $school = sanitize($_POST['school']);
    $language = $_POST['language'];
    
    if (isset($_POST['update_profile'])) {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, school = ?, language = ? WHERE id = ?");
        if ($stmt->execute([$name, $email, $school, $language, $user_id])) {
            $_SESSION['user_name'] = $name;
            $_SESSION['language'] = $language;
            $success = "Profile updated successfully!";
        }
    }
    
    if (isset($_POST['change_password'])) {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if (!password_verify($current, $user['password'])) {
            $error = "Current password is incorrect";
        } elseif ($new !== $confirm) {
            $error = "New passwords do not match";
        } elseif (strlen($new) < 6) {
            $error = "Password must be at least 6 characters";
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->execute([$hashed, $user_id]);
            $success = "Password changed successfully!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile - EduLink Ethiopia</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f5f7fb; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; }
        .header { background: white; padding: 20px; border-radius: 15px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .section { background: white; border-radius: 15px; padding: 30px; margin-bottom: 20px; }
        .section h3 { margin-bottom: 20px; color: #333; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; color: #555; font-weight: 500; }
        input, select { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 16px; }
        input:focus, select:focus { outline: none; border-color: #667eea; }
        .btn { padding: 12px 24px; background: #667eea; color: white; border: none; border-radius: 10px; cursor: pointer; font-size: 16px; }
        .btn:hover { transform: translateY(-2px); }
        .error { background: #fee; color: #c33; padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .success { background: #efe; color: #3c3; padding: 12px; border-radius: 10px; margin-bottom: 20px; }
        .back-btn { background: #6c757d; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
        .avatar-section { text-align: center; margin-bottom: 30px; }
        .avatar { width: 100px; height: 100px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 48px; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>👤 My Profile</h1>
            <a href="dashboard.php" class="back-btn">← Back</a>
        </div>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <div class="section">
            <div class="avatar-section">
                <div class="avatar"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></div>
                <h3><?php echo htmlspecialchars($user['name']); ?></h3>
                <p style="color:#666;"><?php echo ucfirst($user['role']); ?></p>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                <div class="form-group">
                    <label>School/Institution</label>
                    <input type="text" name="school" value="<?php echo htmlspecialchars($user['school'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label>Language</label>
                    <select name="language">
                        <option value="en" <?php echo $user['language'] == 'en' ? 'selected' : ''; ?>>English</option>
                        <option value="am" <?php echo $user['language'] == 'am' ? 'selected' : ''; ?>>አማርኛ</option>
                        <option value="om" <?php echo $user['language'] == 'om' ? 'selected' : ''; ?>>Afaan Oromoo</option>
                        <option value="so" <?php echo $user['language'] == 'so' ? 'selected' : ''; ?>>Somali</option>
                    </select>
                </div>
                <button type="submit" name="update_profile" class="btn">Update Profile</button>
            </form>
        </div>
        
        <div class="section">
            <h3>🔒 Change Password</h3>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Current Password</label>
                    <input type="password" name="current_password" required>
                </div>
                <div class="form-group">
                    <label>New Password</label>
                    <input type="password" name="new_password" required>
                </div>
                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" required>
                </div>
                <button type="submit" name="change_password" class="btn">Change Password</button>
            </form>
        </div>
    </div>
</body>
</html>