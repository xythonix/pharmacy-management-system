<?php
// ============================================
// PHARMACY CMS - CONFIG FILE
// ============================================


// IGNORE WARNINGS




// Pakistan Timezone
date_default_timezone_set('Asia/Karachi');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pharmacy_cms');

// App Config
define('APP_NAME', 'Pharmacy CMS');
define('APP_VERSION', '1.0');
define('BASE_URL', 'http://localhost/pharmacy/');

// Session
// Safe session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Connection
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
            $pdo->exec("SET time_zone = '+05:00'"); // Pakistan Standard Time
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// Auth Functions
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin($redirect = '../index.php') {
    if (!isLoggedIn()) {
        header("Location: $redirect");
        exit;
    }
}

function requireAdmin($redirect = '../index.php') {
    requireLogin($redirect);
    if (!isAdmin()) {
        header("Location: ../salesman/dashboard.php");
        exit;
    }
}

function getCurrentUser() {
    return [
        'id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['username'] ?? null,
        'full_name' => $_SESSION['full_name'] ?? null,
        'role' => $_SESSION['role'] ?? null,
    ];
}

// Helper Functions
function getSetting($key) {
    $db = getDB();
    $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : '';
}

function generateInvoiceNo() {
    $prefix = getSetting('invoice_prefix') ?: 'INV';
    $db = getDB();
    $stmt = $db->query("SELECT COUNT(*) as cnt FROM sales");
    $row = $stmt->fetch();
    $num = str_pad($row['cnt'] + 1, 6, '0', STR_PAD_LEFT);
    return $prefix . '-' . date('ymd') . '-' . $num;
}

function logActivity($action, $description) {
    if (!isLoggedIn()) return;
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO activity_log (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $action, $description, $_SERVER['REMOTE_ADDR'] ?? '']);
}

function formatCurrency($amount) {
    return 'Rs. ' . number_format($amount, 2);
}

function formatDate($date) {
    if (!$date) return '';
    return date('d/m/Y', strtotime($date));
}

function formatDateTime($datetime) {
    if (!$datetime) return '';
    return date('d/m/Y h:i A', strtotime($datetime));
}

function pkDate($format = 'd/m/Y') {
    return date($format);
}

function pkDateTime($format = 'd/m/Y h:i A') {
    return date($format);
}

// Response helpers
function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function jsonSuccess($message, $data = []) {
    jsonResponse(array_merge(['success' => true, 'message' => $message], $data));
}

function jsonError($message, $code = 400) {
    jsonResponse(['success' => false, 'message' => $message], $code);
}

// CSRF Protection
function generateCSRF() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
?>
