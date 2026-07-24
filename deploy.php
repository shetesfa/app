<?php
// deployment.php - Run this to prepare for public access
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduLink Ethiopia - Deployment Setup</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        h1 {
            color: #667eea;
            margin-bottom: 20px;
        }
        .step {
            background: #f8f9fa;
            padding: 20px;
            margin: 20px 0;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }
        .step h3 {
            color: #667eea;
            margin-bottom: 10px;
        }
        .code-block {
            background: #2d2d2d;
            color: #f8f8f2;
            padding: 15px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            overflow-x: auto;
            margin: 10px 0;
        }
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            margin: 10px;
        }
        .btn:hover {
            transform: translateY(-2px);
        }
        .warning {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 15px;
            margin: 20px 0;
            border-radius: 8px;
        }
        .success {
            background: #d4edda;
            border-left: 4px solid #28a745;
            padding: 15px;
            margin: 20px 0;
            border-radius: 8px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚀 EduLink Ethiopia - Deployment Guide</h1>
        <p>Follow these steps to make your application accessible to ALL users worldwide!</p>
        
        <div class="step">
            <h3>Step 1: Choose Your Hosting Option</h3>
            <button class="btn" onclick="showOption('hostinger')">🌐 Hostinger (International)</button>
            <button class="btn" onclick="showOption('ethiotelecom')">🇪🇹 EthioTelecom (Local)</button>
            <button class="btn" onclick="showOption('digitalocean')">☁️ DigitalOcean (Cloud)</button>
            <button class="btn" onclick="showOption('localhost')">💻 Your Own Server</button>
        </div>
        
        <div id="hostinger" style="display:none;">
            <div class="success">
                <h3>✅ Hostinger Deployment Steps:</h3>
                <ol>
                    <li>Go to <a href="https://www.hostinger.com" target="_blank">Hostinger.com</a></li>
                    <li>Buy a domain (e.g., edulinkethiopia.com)</li>
                    <li>Choose "Business Web Hosting" plan</li>
                    <li>Upload all files to public_html folder via FTP</li>
                    <li>Import database via phpMyAdmin</li>
                    <li>Update config.php with your database details</li>
                </ol>
                <div class="code-block">
                    # FTP Details<br>
                    Host: ftp.yourdomain.com<br>
                    Username: your_username<br>
                    Password: your_password<br>
                    Folder: /public_html/
                </div>
            </div>
        </div>
        
        <div id="ethiotelecom" style="display:none;">
            <div class="success">
                <h3>✅ EthioTelecom Deployment Steps:</h3>
                <ol>
                    <li>Contact EthioTelecom for hosting services</li>
                    <li>Request: 0707 11 22 33 or visit any branch</li>
                    <li>Get your hosting package (starting from 500 ETB/month)</li>
                    <li>Upload files via cPanel or FTP</li>
                    <li>Configure database in cPanel</li>
                </ol>
                <div class="code-block">
                    # After setup, your site will be at:<br>
                    http://yourname.ethiotelecom.et/edulink/
                </div>
            </div>
        </div>
        
        <div id="digitalocean" style="display:none;">
            <div class="success">
                <h3>✅ DigitalOcean Deployment Steps:</h3>
                <ol>
                    <li>Sign up at <a href="https://www.digitalocean.com" target="_blank">DigitalOcean.com</a></li>
                    <li>Create a droplet (Ubuntu 20.04 LTS, $5/month)</li>
                    <li>SSH into your server</li>
                    <li>Install LAMP stack</li>
                    <li>Clone or upload files</li>
                </ol>
                <div class="code-block">
                    # SSH Commands:<br>
                    ssh root@your_server_ip<br>
                    apt update && apt upgrade -y<br>
                    apt install apache2 mysql-server php php-mysql -y<br>
                    cd /var/www/html/<br>
                    git clone your-repo edulink<br>
                    chmod -R 755 edulink/
                </div>
            </div>
        </div>
        
        <div id="localhost" style="display:none;">
            <div class="warning">
                <h3>⚠️ Making Your Local Server Public:</h3>
                <ol>
                    <li>Get a static IP from EthioTelecom (costs extra)</li>
                    <li>Configure port forwarding on your router</li>
                    <li>Set up Dynamic DNS (No-IP or DuckDNS)</li>
                    <li>Configure Apache to accept external connections</li>
                </ol>
                <div class="code-block">
                    # Edit Apache config:<br>
                    # File: C:\xampp\apache\conf\httpd.conf<br>
                    Listen 0.0.0.0:80<br>
                    <br>
                    # Allow external access:<br>
                    Require all granted
                </div>
                <p><strong>⚠️ WARNING:</strong> This is not recommended for production. Use a hosting service!</p>
            </div>
        </div>
        
        <div class="step">
            <h3>Step 2: Database Setup for Production</h3>
            <div class="code-block">
                <?php
                // Generate secure database configuration
                $db_host = 'localhost';
                $db_name = 'edulink_prod';
                $db_user = 'edulink_user';
                $db_pass = bin2hex(random_bytes(16));
                ?>
                // Update your config.php with:
                $host = '<?php echo $db_host; ?>';
                $dbname = '<?php echo $db_name; ?>';
                $username = '<?php echo $db_user; ?>';
                $password = '<?php echo $db_pass; ?>';
            </div>
            <button class="btn" onclick="generateSecureConfig()">Generate Secure Config</button>
        </div>
        
        <div class="step">
            <h3>Step 3: Security Setup</h3>
            <div class="code-block">
                # Create .htaccess file for security:
                <IfModule mod_rewrite.c>
                    RewriteEngine On
                    # Prevent directory listing
                    Options -Indexes
                    # Block access to sensitive files
                    <FilesMatch "\.(env|sql|log|ini)$">
                        Require all denied
                    </FilesMatch>
                    # Force HTTPS
                    RewriteCond %{HTTPS} off
                    RewriteRule ^(.*)$ https://%{HTTP_HOST}/$1 [R=301,L]
                </IfModule>
            </div>
        </div>
        
        <div class="step">
            <h3>Step 4: Create Admin User (For Production)</h3>
            <form id="createAdmin" onsubmit="createAdmin(event)">
                <input type="text" id="adminName" placeholder="Admin Name" required>
                <input type="email" id="adminEmail" placeholder="Admin Email" required>
                <input type="password" id="adminPass" placeholder="Strong Password" required>
                <button type="submit" class="btn">Create Admin User</button>
            </form>
            <div id="adminResult"></div>
        </div>
        
        <div class="step">
            <h3>Step 5: Enable HTTPS (SSL Certificate)</h3>
            <div class="code-block">
                # For Hostinger/DigitalOcean:
                # Use Let's Encrypt free SSL
                sudo apt install certbot python3-certbot-apache
                sudo certbot --apache -d yourdomain.com
                
                # For EthioTelecom:
                # They provide SSL certificate with hosting package
                # Just enable it in cPanel
            </div>
        </div>
        
        <div class="step">
            <h3>Step 6: Performance Optimization</h3>
            <div class="code-block">
                # Enable caching
                <IfModule mod_expires.c>
                    ExpiresActive On
                    ExpiresByType image/jpg "access plus 1 year"
                    ExpiresByType image/jpeg "access plus 1 year"
                    ExpiresByType image/gif "access plus 1 year"
                    ExpiresByType image/png "access plus 1 year"
                    ExpiresByType text/css "access plus 1 month"
                    ExpiresByType application/javascript "access plus 1 month"
                </IfModule>
                
                # Enable compression
                <IfModule mod_deflate.c>
                    AddOutputFilterByType DEFLATE text/html text/css text/javascript
                </IfModule>
            </div>
        </div>
        
        <div class="step">
            <h3>Step 7: Monitoring & Analytics</h3>
            <div class="code-block">
                # Add Google Analytics code to track users
                &lt;!-- Global site tag (gtag.js) - Google Analytics --&gt;
                &lt;script async src="https://www.googletagmanager.com/gtag/js?id=UA-XXXXX-X"&gt;&lt;/script&gt;
                &lt;script&gt;
                  window.dataLayer = window.dataLayer || [];
                  function gtag(){dataLayer.push(arguments);}
                  gtag('js', new Date());
                  gtag('config', 'UA-XXXXX-X');
                &lt;/script&gt;
            </div>
        </div>
        
        <div class="step">
            <h3>Step 8: Backup System</h3>
            <div class="code-block">
                # Automatic backup script (cron job)
                #!/bin/bash
                # backup.sh
                DATE=$(date +%Y%m%d)
                mysqldump -u root -p edulink_db > /backups/edulink_$DATE.sql
                tar -czf /backups/edulink_files_$DATE.tar.gz /var/www/html/edulink/
                
                # Add to crontab (runs daily at 2 AM)
                # 0 2 * * * /root/backup.sh
            </div>
        </div>
        
        <div class="success">
            <h3>🎉 After Deployment, Your App Will Be Accessible To:</h3>
            <ul>
                <li>✅ All students in Ethiopia</li>
                <li>✅ Teachers from any school</li>
                <li>✅ Anyone with internet access</li>
                <li>✅ Mobile users (Android app via APK)</li>
                <li>✅ Users with low internet (offline mode works)</li>
            </ul>
        </div>
        
        <div class="warning">
            <h3>📱 Mobile App Distribution</h3>
            <p>To make the mobile app available to all:</p>
            <ol>
                <li>Generate APK file from React Native project</li>
                <li>Upload to Google Play Store (cost $25 one-time)</li>
                <li>Or host APK on your website for direct download</li>
                <li>Share download link with students</li>
            </ol>
            <div class="code-block">
                # Generate APK for Android:
                cd mobile
                npx react-native bundle --platform android --dev false --entry-file index.js --bundle-output android/app/src/main/assets/index.android.bundle
                cd android
                ./gradlew assembleRelease
                # APK location: android/app/build/outputs/apk/release/
            </div>
        </div>
    </div>
    
    <script>
        function showOption(option) {
            document.getElementById('hostinger').style.display = 'none';
            document.getElementById('ethiotelecom').style.display = 'none';
            document.getElementById('digitalocean').style.display = 'none';
            document.getElementById('localhost').style.display = 'none';
            document.getElementById(option).style.display = 'block';
        }
        
        function generateSecureConfig() {
            const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789!@#$%^&*()';
            let password = '';
            for (let i = 0; i < 32; i++) {
                password += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            alert(`Your secure database password: ${password}\n\nSave this in a safe place!`);
        }
        
        function createAdmin(event) {
            event.preventDefault();
            const name = document.getElementById('adminName').value;
            const email = document.getElementById('adminEmail').value;
            const pass = document.getElementById('adminPass').value;
            
            // AJAX request to create admin
            fetch('api/create_admin.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({name, email, password: pass})
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById('adminResult').innerHTML = 
                    '<div class="success">✅ Admin user created! Email: ' + email + '</div>';
            })
            .catch(err => {
                document.getElementById('adminResult').innerHTML = 
                    '<div class="warning">⚠️ Error: ' + err.message + '</div>';
            });
        }
        
        // Check if running on localhost
        if (window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1') {
            console.log('Running locally - ready for deployment');
        }
    </script>
</body>
</html>