<?php
require_once '../includes/config.php';

$action = $_POST['action'] ?? 'login';

if ($action === 'login') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        jsonError('Please enter username and password.');
    }

    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        jsonError('Invalid username or password.');
    }

    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];

    // Update last login
    $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);

    logActivity('LOGIN', 'User logged in successfully');

    $redirect = ($user['role'] === 'admin') ? 'admin/dashboard.php' : 'salesman/dashboard.php';
    jsonSuccess('Login successful!', ['redirect' => $redirect]);
}

if ($action === 'logout') {
    logActivity('LOGOUT', 'User logged out');
    session_destroy();
    jsonSuccess('Logged out.', ['redirect' => '../index.php']);
}
?>
