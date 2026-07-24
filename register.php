<?php
require_once 'config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $school = sanitize($_POST['school']);
    $grade = $_POST['grade'];
    $language = $_POST['language'];
    
    // Validation
    if (strlen($password) < 6) {
        $error = "Password must be at least 6 characters!";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $error = "Email already registered!";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role, school, grade, language) VALUES (?, ?, ?, ?, ?, ?, ?)");
            if ($stmt->execute([$name, $email, $hashed_password, $role, $school, $grade, $language])) {
                $success = "Registration successful! Please login.";
                // Send welcome email (implement later)
            } else {
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - EduLink Ethiopia</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 40px 20px;
        }
        
        .register-container {
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            animation: slideUp 0.5s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .logo {
            text-align: center;
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 30px;
            color: #667eea;
        }
        
        .logo span {
            color: #764ba2;
        }
        
        h2 {
            text-align: center;
            margin-bottom: 30px;
            color: #333;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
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
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn-register {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .btn-register:hover {
            transform: translateY(-2px);
        }
        
        .error {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .success {
            background: #efe;
            color: #3c3;
            padding: 12px;
            border-radius: 10px;
            margin-bottom: 20px;
            text-align: center;
        }
        
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        
        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: bold;
        }
        
        .role-selector {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
        }
        
        .role-option {
            flex: 1;
            text-align: center;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .role-option.selected {
            border-color: #667eea;
            background: #f0f4ff;
        }
        
        .role-option input {
            display: none;
        }
        
        .password-strength {
            height: 4px;
            background: #e0e0e0;
            border-radius: 2px;
            margin-top: 8px;
            overflow: hidden;
        }
        
        .strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s;
        }
        
        .strength-text {
            font-size: 12px;
            margin-top: 5px;
            color: #666;
        }
        
        @media (max-width: 768px) {
            .register-container {
                padding: 30px 20px;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo">EduLink <span>Ethiopia</span></div>
        <h2>Create Your Account</h2>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" id="registerForm">
            <div class="form-group">
                <label>Full Name *</label>
                <input type="text" name="name" required placeholder="Enter your full name">
            </div>
            
            <div class="form-group">
                <label>Email Address *</label>
                <input type="email" name="email" required placeholder="Enter your email">
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>Password *</label>
                    <input type="password" name="password" id="password" required placeholder="Create password">
                    <div class="password-strength">
                        <div class="strength-bar" id="strengthBar"></div>
                    </div>
                    <div class="strength-text" id="strengthText"></div>
                </div>
                
                <div class="form-group">
                    <label>Confirm Password *</label>
                    <input type="password" name="confirm_password" id="confirm_password" required placeholder="Confirm password">
                </div>
            </div>
            
            <div class="form-group">
                <label>I am a:</label>
                <div class="role-selector">
                    <div class="role-option selected" onclick="selectRole('student')">
                        <input type="radio" name="role" value="student" checked> Student
                    </div>
                    <div class="role-option" onclick="selectRole('teacher')">
                        <input type="radio" name="role" value="teacher"> Teacher
                    </div>
                </div>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label>School/Institution</label>
                    <input type="text" name="school" placeholder="Your school name">
                </div>
                
                <div class="form-group">
                    <label>Grade/Level</label>
                    <select name="grade">
                        <option value="">Select Grade</option>
                        <?php for($i = 1; $i <= 12; $i++): ?>
                            <option value="<?php echo $i; ?>">Grade <?php echo $i; ?></option>
                        <?php endfor; ?>
                        <option value="university">University</option>
                        <option value="adult">Adult Learner</option>
                    </select>
                </div>
            </div>
            
            <div class="form-group">
                <label>Preferred Language</label>
                <select name="language">
                    <option value="en">English</option>
                    <option value="am">አማርኛ</option>
                    <option value="om">Afaan Oromoo</option>
                    <option value="so">Somali</option>
                </select>
            </div>
            
            <button type="submit" class="btn-register">Create Account</button>
        </form>
        
        <div class="login-link">
            Already have an account? <a href="login.php">Login here</a>
        </div>
    </div>
    
    <script>
        function selectRole(role) {
            const options = document.querySelectorAll('.role-option');
            options.forEach(opt => opt.classList.remove('selected'));
            event.currentTarget.classList.add('selected');
            document.querySelector(`input[name="role"][value="${role}"]`).checked = true;
        }
        
        // Password strength checker
        const password = document.getElementById('password');
        const confirm = document.getElementById('confirm_password');
        const strengthBar = document.getElementById('strengthBar');
        const strengthText = document.getElementById('strengthText');
        
        function checkPasswordStrength() {
            const val = password.value;
            let strength = 0;
            let message = '';
            let color = '';
            
            if (val.length >= 8) strength++;
            if (val.match(/[a-z]/)) strength++;
            if (val.match(/[A-Z]/)) strength++;
            if (val.match(/[0-9]/)) strength++;
            if (val.match(/[^a-zA-Z0-9]/)) strength++;
            
            switch(strength) {
                case 0:
                case 1:
                    message = 'Very Weak';
                    color = '#f44336';
                    strengthBar.style.width = '20%';
                    break;
                case 2:
                    message = 'Weak';
                    color = '#ff9800';
                    strengthBar.style.width = '40%';
                    break;
                case 3:
                    message = 'Medium';
                    color = '#ffc107';
                    strengthBar.style.width = '60%';
                    break;
                case 4:
                    message = 'Strong';
                    color = '#4caf50';
                    strengthBar.style.width = '80%';
                    break;
                case 5:
                    message = 'Very Strong';
                    color = '#2e7d32';
                    strengthBar.style.width = '100%';
                    break;
            }
            
            strengthBar.style.background = color;
            strengthText.textContent = message;
        }
        
        password.addEventListener('input', checkPasswordStrength);
        
        // Password match validation
        function checkPasswordMatch() {
            if (confirm.value && password.value !== confirm.value) {
                confirm.setCustomValidity('Passwords do not match');
            } else {
                confirm.setCustomValidity('');
            }
        }
        
        password.addEventListener('change', checkPasswordMatch);
        confirm.addEventListener('keyup', checkPasswordMatch);
        
        // Form validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            if (password.value !== confirm.value) {
                e.preventDefault();
                alert('Passwords do not match!');
            }
        });
        
        // Load saved language
        const savedLang = localStorage.getItem('preferred_language');
        if (savedLang) {
            const langSelect = document.querySelector('select[name="language"]');
            if (langSelect) langSelect.value = savedLang;
        }
        
        // Check if offline
        window.addEventListener('load', () => {
            if (!navigator.onLine) {
                alert('You are offline. Please connect to internet to register.');
            }
        });
    </script>
</body>
</html>