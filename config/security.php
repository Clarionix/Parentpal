<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

// ─── Session Security ────────────────────────────────────────────────────────
function startSecureSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => false, // set true in production with HTTPS
            'httponly' => true,
            'samesite' => 'Strict'
        ]);
        session_start();
    }
    // Session timeout check
    if (isset($_SESSION['last_activity'])) {
        if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
            session_unset();
            session_destroy();
            header('Location: /ParentPal%20Maternal%20System/login.php?timeout=1');
            exit;
        }
    }
    $_SESSION['last_activity'] = time();
    // Regenerate session ID periodically
    if (!isset($_SESSION['created'])) {
        $_SESSION['created'] = time();
    } elseif (time() - $_SESSION['created'] > 300) {
        session_regenerate_id(true);
        $_SESSION['created'] = time();
    }
}

// ─── Authentication Check ────────────────────────────────────────────────────
function requireLogin() {
    startSecureSession();
    if (!isset($_SESSION['user_id'])) {
        header('Location: /ParentPal%20Maternal%20System/login.php');
        exit;
    }
}

function requireRole($roles) {
    requireLogin();
    if (!is_array($roles)) $roles = [$roles];
    if (!in_array($_SESSION['role'], $roles)) {
        http_response_code(403);
        include APP_ROOT . '/errors/403.php';
        exit;
    }
}

// ─── Password Policy ─────────────────────────────────────────────────────────
function validatePassword($password) {
    $errors = [];
    if (strlen($password) < 8)          $errors[] = 'At least 8 characters';
    if (!preg_match('/[A-Z]/', $password)) $errors[] = 'At least one uppercase letter';
    if (!preg_match('/[a-z]/', $password)) $errors[] = 'At least one lowercase letter';
    if (!preg_match('/[0-9]/', $password)) $errors[] = 'At least one number';
    if (!preg_match('/[\W_]/', $password)) $errors[] = 'At least one special character';
    return $errors;
}

function hashPassword($password) {
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// ─── Login Attempt Tracking ──────────────────────────────────────────────────
function logLoginAttempt($email, $success, $userId = null) {
    $db = getDB();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $db->prepare("INSERT INTO login_attempts (user_id, email_attempted, ip_address, success) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $email, $ip, $success ? 1 : 0]);
}

function isLockedOut($email) {
    $db = getDB();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $since = date('Y-m-d H:i:s', time() - LOCKOUT_TIME);
    $stmt = $db->prepare("SELECT COUNT(*) FROM login_attempts WHERE (email_attempted = ? OR ip_address = ?) AND success = 0 AND attempted_at > ?");
    $stmt->execute([$email, $ip, $since]);
    return $stmt->fetchColumn() >= MAX_LOGIN_ATTEMPTS;
}

// ─── Admin Activity Logging ──────────────────────────────────────────────────
function logAdminActivity($adminId, $action, $targetType = null, $targetId = null, $details = null) {
    $db = getDB();
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $stmt = $db->prepare("INSERT INTO admin_activity_logs (admin_id, action, target_type, target_id, details, ip_address) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$adminId, $action, $targetType, $targetId, $details, $ip]);
}

// ─── CSRF Protection ─────────────────────────────────────────────────────────
function generateCSRF() {
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRF($token) {
    startSecureSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ─── Encryption for Sensitive Fields ─────────────────────────────────────────
function encryptField($data) {
    $iv = random_bytes(16);
    $encrypted = openssl_encrypt($data, 'AES-256-CBC', ENCRYPTION_KEY, 0, $iv);
    return base64_encode($iv . $encrypted);
}

function decryptField($data) {
    $decoded = base64_decode($data);
    $iv = substr($decoded, 0, 16);
    $encrypted = substr($decoded, 16);
    return openssl_decrypt($encrypted, 'AES-256-CBC', ENCRYPTION_KEY, 0, $iv);
}

// ─── Input Sanitization ──────────────────────────────────────────────────────
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

function sanitizeEmail($email) {
    return filter_var(trim($email), FILTER_SANITIZE_EMAIL);
}
