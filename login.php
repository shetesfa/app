<?php
require_once 'config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']);
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['language'] = $user['language'];
        
        // Update last login
        $stmt = $pdo->prepare("UPDATE users SET is_online = 1, last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);
        
        if ($remember) {
            $token = generateToken();
            $stmt = $pdo->prepare("UPDATE users SET remember_token = ? WHERE id = ?");
            $stmt->execute([$token, $user['id']]);
            setcookie('remember_token', $token, time() + 86400 * 30, '/');
        }
        
        redirect('dashboard.php');
    } else {
        $error = "Invalid email or password!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - EduLink Ethiopia</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            width: 100%;
            max-width: 450px;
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
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
        }
        
        input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        
        input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .btn-login {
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
        
        .btn-login:hover {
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
        
        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        
        .register-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: bold;
        }
        
        .register-link a:hover {
            text-decoration: underline;
        }
        
        .remember-me {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .remember-me input {
            width: auto;
        }
        
        .language-selector {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 8px 12px;
            border-radius: 5px;
            border: 1px solid white;
            background: rgba(255,255,255,0.2);
            color: white;
            cursor: pointer;
        }
        
        .language-selector option {
            color: #333;
            background: white;
        }
        
        .offline-badge {
            text-align: center;
            margin-top: 15px;
            font-size: 12px;
            padding: 8px;
            border-radius: 8px;
        }
        
        @media (max-width: 768px) {
            .login-container {
                padding: 30px 20px;
            }
            
            .language-selector {
                top: 10px;
                right: 10px;
            }
        }
    </style>
</head>
<body>
    <select class="language-selector" id="languageSelect" onchange="changeLanguage(this.value)">
        <option value="en">English</option>
        <option value="am">አማርኛ</option>
        <option value="om">Afaan Oromoo</option>
        <option value="so">Somali</option>
    </select>
    
    <div class="login-container">
        <div class="logo">EduLink <span>Ethiopia</span></div>
        <h2 id="loginTitle">Welcome Back</h2>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <form method="POST" action="" id="loginForm">
            <div class="form-group">
                <label id="emailLabel">Email Address</label>
                <input type="email" name="email" required placeholder="Enter your email" id="email">
            </div>
            
            <div class="form-group">
                <label id="passwordLabel">Password</label>
                <input type="password" name="password" required placeholder="Enter your password" id="password">
                <div style="text-align: right; margin-top: 5px;">
                    <a href="forgot_password.php" id="forgotLink" style="font-size: 12px; color: #667eea;">Forgot Password?</a>
                </div>
            </div>
            
            <div class="remember-me">
                <input type="checkbox" name="remember" id="remember">
                <label for="remember" id="rememberLabel">Remember me</label>
            </div>
            
            <button type="submit" class="btn-login" id="loginBtn">Login</button>
        </form>
        
        <div class="register-link">
            <span id="noAccount">Don't have an account?</span> <a href="register.php" id="registerLink">Create one now</a>
        </div>
        
        <div class="offline-badge" id="offlineStatus"></div>
    </div>
    
    <script>
        const translations = {
            en: {
                loginTitle: "Welcome Back",
                emailLabel: "Email Address",
                passwordLabel: "Password",
                loginBtn: "Login",
                noAccount: "Don't have an account?",
                registerLink: "Create one now",
                rememberLabel: "Remember me",
                forgotLink: "Forgot Password?"
            },
            am: {
                loginTitle: "እንኳን ደህና መጡ",
                emailLabel: "ኢሜይል አድራሻ",
                passwordLabel: "የይለፍ ቃል",
                loginBtn: "ግባ",
                noAccount: "መለያ የለዎትም?",
                registerLink: "አዲስ ይፍጠሩ",
                rememberLabel: "አስታውሰኝ",
                forgotLink: "የይለፍ ቃል ረሳሁ?"
            },
            om: {
                loginTitle: "Baga Nagaan Dhufte",
                emailLabel: "Teessoo Imeelii",
                passwordLabel: "Jecha Iccitii",
                loginBtn: "Seeni",
                noAccount: "Akaakuun hin jiruu?",
                registerLink: "Haa uumamu",
                rememberLabel: "Yaadadhu",
                forgotLink: "Jecha Iccitii Dhiiste?"
            },
            so: {
                loginTitle: "Ku Soo Dhawoow",
                emailLabel: "Cinwaanka Email-ka",
                passwordLabel: "Furaha Sirta Ah",
                loginBtn: "Soo Gal",
                noAccount: "Ma haysatid akoon?",
                registerLink: "Mid cusub samee",
                rememberLabel: "I Xusuuso",
                forgotLink: "Furaha Sirta Ah Ilaaway?"
            }
        };
        
        function changeLanguage(lang) {
            const t = translations[lang];
            if (t) {
                Object.keys(t).forEach(id => {
                    const el = document.getElementById(id);
                    if (el) el.textContent = t[id];
                });
                localStorage.setItem('preferred_language', lang);
            }
        }
        
        function updateOfflineStatus() {
            const statusDiv = document.getElementById('offlineStatus');
            if (!navigator.onLine) {
                statusDiv.innerHTML = '⚠️ You are offline. You can still access downloaded content after login.';
                statusDiv.style.background = '#fff3cd';
                statusDiv.style.color = '#856404';
            } else {
                statusDiv.innerHTML = '✓ Online';
                statusDiv.style.background = '#d4edda';
                statusDiv.style.color = '#155724';
            }
        }
        
        // Load saved language
        const savedLang = localStorage.getItem('preferred_language') || 'en';
        document.getElementById('languageSelect').value = savedLang;
        changeLanguage(savedLang);
        
        // Save offline login attempts
        function saveOfflineLogin(email, password) {
            const offlineLogins = JSON.parse(localStorage.getItem('offline_logins') || '[]');
            offlineLogins.push({
                email: email,
                password: password,
                timestamp: new Date().toISOString()
            });
            localStorage.setItem('offline_logins', JSON.stringify(offlineLogins));
        }
        
        // Handle offline login
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            if (!navigator.onLine) {
                e.preventDefault();
                const email = document.getElementById('email').value;
                const password = document.getElementById('password').value;
                saveOfflineLogin(email, password);
                alert('You are offline. Your login has been saved and will be processed when you reconnect.');
                return false;
            }
        });
        
        // Check if we have saved credentials
        function checkSavedLogin() {
            const remembered = localStorage.getItem('remembered_user');
            if (remembered) {
                const user = JSON.parse(remembered);
                document.getElementById('email').value = user.email;
                document.getElementById('remember').checked = true;
            }
        }
        
        window.addEventListener('load', () => {
            updateOfflineStatus();
            checkSavedLogin();
            
            // Save credentials if "remember me" is checked on successful login
            const form = document.getElementById('loginForm');
            form.addEventListener('submit', function() {
                if (document.getElementById('remember').checked && navigator.onLine) {
                    const email = document.getElementById('email').value;
                    localStorage.setItem('remembered_user', JSON.stringify({email: email}));
                } else if (!document.getElementById('remember').checked) {
                    localStorage.removeItem('remembered_user');
                }
            });
        });
        
        // Service worker
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('/sw.js').catch(console.log);
        }
        
        // Online/offline event listeners
        window.addEventListener('online', () => {
            updateOfflineStatus();
            // Sync offline logins
            const offlineLogins = JSON.parse(localStorage.getItem('offline_logins') || '[]');
            if (offlineLogins.length > 0) {
                offlineLogins.forEach(login => {
                    fetch('api/sync_login.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify(login)
                    });
                });
                localStorage.removeItem('offline_logins');
            }
        });
        
        window.addEventListener('offline', updateOfflineStatus);
    </script>
</body>
</html>