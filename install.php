<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pharmacy CMS - Setup</title>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { font-family:'Nunito',sans-serif; background:linear-gradient(135deg,#0f4d2e,#1a7a4a,#2ecc71); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
        .setup-box { background:white; border-radius:20px; width:100%; max-width:600px; overflow:hidden; box-shadow:0 30px 80px rgba(0,0,0,0.3); }
        .setup-header { background:linear-gradient(135deg,#0f4d2e,#1a7a4a); padding:30px; text-align:center; color:white; }
        .setup-header h1 { font-size:22px; font-weight:800; }
        .setup-header p { font-size:13px; opacity:0.7; margin-top:6px; }
        .setup-body { padding:30px; }
        .step { margin-bottom:16px; padding:14px; border-radius:10px; border:1px solid #e8e8e8; }
        .step.success { background:#f0fff4; border-color:#c3e6cb; }
        .step.error { background:#fff5f5; border-color:#f5c6cb; }
        .step.pending { background:#f8f9fa; border-color:#e8e8e8; }
        .step i { margin-right:8px; }
        .form-group { margin-bottom:14px; }
        .form-group label { display:block; font-size:13px; font-weight:700; margin-bottom:6px; }
        .form-group input { width:100%; padding:10px 14px; border:1.5px solid #e8e8e8; border-radius:8px; font-size:14px; font-family:'Nunito',sans-serif; }
        .form-group input:focus { outline:none; border-color:#1a7a4a; }
        .btn-setup { width:100%; padding:14px; background:linear-gradient(135deg,#1a7a4a,#2ecc71); color:white; border:none; border-radius:10px; font-size:16px; font-weight:700; font-family:'Nunito',sans-serif; cursor:pointer; }
        .btn-setup:hover { opacity:0.9; }
        .form-row { display:grid; grid-template-columns:1fr 1fr; gap:12px; }
    </style>
</head>
<body>
<?php
date_default_timezone_set('Asia/Karachi');

$errors = [];
$success = [];
$installed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = trim($_POST['db_host'] ?? 'localhost');
    $db_user = trim($_POST['db_user'] ?? 'root');
    $db_pass = $_POST['db_pass'] ?? '';
    $db_name = trim($_POST['db_name'] ?? 'pharmacy_cms');

    // Test connection
    try {
        $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $success[] = "✓ Database connection successful";

        // Create database
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `$db_name`");
        $pdo->exec("SET time_zone = '+05:00'");
        $success[] = "✓ Database '$db_name' created/selected";

        // Create all tables
        $sql = file_get_contents(__DIR__ . '/database.sql');
        // Remove the USE statement and CREATE DATABASE
        $sql = preg_replace('/CREATE DATABASE.*?;\s*/s', '', $sql);
        $sql = preg_replace('/USE.*?;\s*/s', '', $sql);

        // Execute SQL
        $pdo->exec($sql);
        $success[] = "✓ All tables created successfully";
        $success[] = "✓ Default data inserted (categories, settings)";
        $success[] = "✓ Default users created (admin/password, salesman1/password)";

        // Update config file
        $config = file_get_contents(__DIR__ . '/includes/config.php');
        $config = str_replace("define('DB_HOST', 'localhost');", "define('DB_HOST', '$db_host');", $config);
        $config = str_replace("define('DB_USER', 'root');", "define('DB_USER', '$db_user');", $config);
        $config = str_replace("define('DB_PASS', '');", "define('DB_PASS', '$db_pass');", $config);
        $config = str_replace("define('DB_NAME', 'pharmacy_cms');", "define('DB_NAME', '$db_name');", $config);
        file_put_contents(__DIR__ . '/includes/config.php', $config);
        $success[] = "✓ Configuration file updated";

        $installed = true;

    } catch (PDOException $e) {
        $errors[] = "✗ Database error: " . $e->getMessage();
    }
}
?>
<div class="setup-box">
    <div class="setup-header">
        <h1>🏥 Pharmacy CMS Setup</h1>
        <p>Pakistan Pharmacy Management System — Database Installation</p>
    </div>
    <div class="setup-body">
        <?php if ($errors): ?>
            <?php foreach ($errors as $e): ?>
            <div class="step error"><i class="fas fa-times-circle" style="color:#c0392b"></i><?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($success): ?>
            <?php foreach ($success as $s): ?>
            <div class="step success"><i class="fas fa-check-circle" style="color:#1a7a4a"></i><?= htmlspecialchars($s) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($installed): ?>
            <div class="step success" style="text-align:center; padding:20px; margin-top:10px">
                <i class="fas fa-check-circle" style="color:#1a7a4a; font-size:36px; display:block; margin-bottom:10px"></i>
                <strong style="font-size:16px; color:#1a7a4a">Installation Complete!</strong><br>
                <p style="font-size:13px; color:#666; margin:8px 0">Login with: admin / password</p>
                <a href="index.php" style="display:inline-block; margin-top:12px; padding:12px 24px; background:#1a7a4a; color:white; border-radius:8px; text-decoration:none; font-weight:700">
                    <i class="fas fa-sign-in-alt"></i> Go to Login
                </a>
            </div>
        <?php else: ?>
            <form method="POST">
                <h3 style="font-size:16px; margin-bottom:16px; color:#2c3e50">Database Configuration</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Database Host</label>
                        <input type="text" name="db_host" value="localhost" required>
                    </div>
                    <div class="form-group">
                        <label>Database Name</label>
                        <input type="text" name="db_name" value="pharmacy_cms" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="db_user" value="root" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="db_pass" placeholder="Leave blank if none">
                    </div>
                </div>
                <div class="step pending" style="font-size:13px; margin-bottom:16px">
                    <i class="fas fa-info-circle" style="color:#3498db"></i>
                    After installation:<br>
                    Admin Login: <strong>admin</strong> / <strong>password</strong><br>
                    Salesman Login: <strong>salesman1</strong> / <strong>password</strong><br>
                    <span style="color:#c0392b">⚠ Change passwords after first login!</span>
                </div>
                <button type="submit" class="btn-setup"><i class="fas fa-database"></i> Install Database & Setup</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
