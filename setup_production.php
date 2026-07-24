<?php
// setup_production.php - Run this once on production server
?>
<!DOCTYPE html>
<html>
<head>
    <title>EduLink Ethiopia - Production Setup</title>
    <style>
        body {
            font-family: monospace;
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 20px;
        }
        .success { color: #4ec9b0; }
        .error { color: #f48771; }
        .info { color: #ce9178; }
        pre {
            background: #2d2d2d;
            padding: 15px;
            border-radius: 5px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <h1>🚀 EduLink Ethiopia Production Setup</h1>
    
    <?php
    echo "<h2>📋 System Check:</h2>";
    
    // Check PHP version
    if (version_compare(PHP_VERSION, '7.4.0', '>=')) {
        echo "<p class='success'>✅ PHP Version: " . PHP_VERSION . "</p>";
    } else {
        echo "<p class='error'>❌ PHP Version: " . PHP_VERSION . " (Need 7.4+)</p>";
    }
    
    // Check extensions
    $extensions = ['mysqli', 'pdo_mysql', 'curl', 'json', 'gd', 'mbstring'];
    foreach ($extensions as $ext) {
        if (extension_loaded($ext)) {
            echo "<p class='success'>✅ $ext extension loaded</p>";
        } else {
            echo "<p class='error'>❌ $ext extension missing</p>";
        }
    }
    
    // Check file permissions
    $folders = ['uploads', 'uploads/videos', 'uploads/pdfs', 'uploads/thumbnails'];
    foreach ($folders as $folder) {
        if (is_writable($folder)) {
            echo "<p class='success'>✅ $folder is writable</p>";
        } else {
            echo "<p class='error'>❌ $folder is not writable (chmod 755)</p>";
        }
    }
    
    echo "<h2>🔧 Configuration Steps:</h2>";
    echo "<pre>
1. Update config.php with your database details:
   \$host = 'localhost';
   \$dbname = 'edulink_db';
   \$username = 'your_db_user';
   \$password = 'your_strong_password';

2. Import database:
   mysql -u username -p edulink_db < sql/database.sql

3. Set proper file permissions:
   chmod -R 755 uploads/
   chmod 644 config.php

4. Configure .htaccess for security (already included)

5. Set up cron jobs for backups:
   0 2 * * * /usr/bin/php /path/to/backup.php

6. Configure email settings in config.php for notifications

7. Enable HTTPS with SSL certificate

8. Set up monitoring with Google Analytics

9. Create first admin user (if not exists)

10. Test all features before going live!
    </pre>";
    
    echo "<h2>📊 Performance Recommendations:</h2>";
    echo "<pre>
- Enable OPcache: opcache.enable=1
- Increase memory limit: memory_limit = 256M
- Enable MySQL query cache
- Use CDN for static files
- Enable gzip compression (already in .htaccess)
- Implement Redis for sessions (optional)
    </pre>";
    
    echo "<h2>🔒 Security Checklist:</h2>";
    echo "<pre>
☐ Change default database passwords
☐ Enable HTTPS
☐ Set up firewall rules
☐ Disable PHP error display in production
☐ Regular security updates
☐ Backup database daily
☐ Monitor failed login attempts
☐ Use strong admin passwords
☐ Enable two-factor authentication (optional)
    </pre>";
    ?>
    
    <div class="info">
        <h3>📱 After Setup, Your App Will Be Available At:</h3>
        <p>🌐 Web: <?php echo $_SERVER['HTTP_HOST']; ?></p>
        <p>📱 Mobile: Generate APK from React Native project</p>
        <p>📡 API: <?php echo $_SERVER['HTTP_HOST']; ?>/api/</p>
    </div>
</body>
</html>