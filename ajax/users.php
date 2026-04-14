<?php
require_once '../includes/config.php';
requireAdmin('../index.php');

$db = getDB();
$action = $_REQUEST['action'] ?? 'list';

if ($action === 'list') {
    $stmt = $db->query("SELECT id, username, full_name, role, phone, email, is_active, last_login, created_at FROM users ORDER BY role, full_name");
    jsonSuccess('', ['users' => $stmt->fetchAll()]);
}

if ($action === 'get') {
    $id = intval($_GET['id'] ?? 0);
    $stmt = $db->prepare("SELECT id, username, full_name, role, phone, email, is_active FROM users WHERE id=?");
    $stmt->execute([$id]);
    jsonSuccess('', ['user' => $stmt->fetch()]);
}

if ($action === 'save') {
    $id        = intval($_POST['id'] ?? 0);
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $role      = in_array($_POST['role'], ['admin','salesman']) ? $_POST['role'] : 'salesman';
    $phone     = trim($_POST['phone'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $is_active = intval($_POST['is_active'] ?? 1);
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['password_confirm'] ?? '';

    if (!$full_name || !$username) jsonError('Full name and username are required.');
    if ($password && $password !== $confirm) jsonError('Passwords do not match.');

    // Check unique username
    $stmt = $db->prepare("SELECT id FROM users WHERE username=? AND id!=?");
    $stmt->execute([$username, $id]);
    if ($stmt->fetch()) jsonError('Username already exists.');

    if ($id > 0) {
        if ($password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare("UPDATE users SET full_name=?,username=?,role=?,phone=?,email=?,is_active=?,password=? WHERE id=?")->execute([$full_name,$username,$role,$phone,$email,$is_active,$hash,$id]);
        } else {
            $db->prepare("UPDATE users SET full_name=?,username=?,role=?,phone=?,email=?,is_active=? WHERE id=?")->execute([$full_name,$username,$role,$phone,$email,$is_active,$id]);
        }
        logActivity('UPDATE_USER', "Updated user: $username");
        jsonSuccess('User updated successfully.');
    } else {
        if (!$password) jsonError('Password is required for new user.');
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $db->prepare("INSERT INTO users (full_name,username,password,role,phone,email,is_active) VALUES (?,?,?,?,?,?,?)")->execute([$full_name,$username,$hash,$role,$phone,$email,$is_active]);
        logActivity('ADD_USER', "Added user: $username");
        jsonSuccess('User created successfully.');
    }
}

if ($action === 'delete') {
    $id = intval($_POST['id'] ?? 0);
    if ($id == $_SESSION['user_id']) jsonError('Cannot delete your own account.');
    $db->prepare("DELETE FROM users WHERE id=?")->execute([$id]);
    logActivity('DELETE_USER', "Deleted user ID: $id");
    jsonSuccess('User deleted.');
}

if ($action === 'change_password') {
    $id       = intval($_POST['id'] ?? 0);
    $password = $_POST['password'] ?? '';
    if (!$password || strlen($password) < 4) jsonError('Password must be at least 4 characters.');
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $id]);
    logActivity('CHANGE_PASSWORD', "Changed password for user ID: $id");
    jsonSuccess('Password changed successfully.');
}

if ($action === 'change_my_password') {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    if (!$current || !$new || strlen($new) < 4) jsonError('Invalid password.');
    $stmt = $db->prepare("SELECT password FROM users WHERE id=?");
    $stmt->execute([$_SESSION['user_id']]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($current, $row['password'])) jsonError('Current password is incorrect.');
    $hash = password_hash($new, PASSWORD_DEFAULT);
    $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $_SESSION['user_id']]);
    logActivity('CHANGE_PASSWORD', 'User changed their own password');
    jsonSuccess('Password changed successfully.');
}

if ($action === 'clear_logs') {
    $db->exec("DELETE FROM activity_log");
    jsonSuccess('Activity logs cleared.');
}
?>
