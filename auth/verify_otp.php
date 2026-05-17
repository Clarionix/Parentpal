<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

header('Content-Type: application/json');

startSecureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$email = sanitizeEmail($_POST['email'] ?? '');
$otp = sanitize($_POST['otp'] ?? '');

if (empty($email) || empty($otp)) {
    echo json_encode(['success' => false, 'message' => 'Email and OTP are required']);
    exit;
}

$db = getDB();

// Get OTP record
$stmt = $db->prepare("SELECT * FROM otp_codes WHERE email = ? AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$email]);
$otpRecord = $stmt->fetch();

if (!$otpRecord) {
    echo json_encode(['success' => false, 'message' => 'OTP expired or not found. Please request a new one.']);
    exit;
}

// Verify OTP
if (hash('sha256', $otp) !== $otpRecord['otp_code']) {
    echo json_encode(['success' => false, 'message' => 'Invalid OTP code. Please try again.']);
    exit;
}

// OTP is valid - get user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$otpRecord['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'User not found']);
    exit;
}

// Check status
if ($user['status'] !== 'active') {
    logLoginAttempt($email, false, $user['id']);
    echo json_encode(['success' => false, 'message' => 'Your account is not active. Please contact the administrator.']);
    exit;
}

// Login successful
logLoginAttempt($email, true, $user['id']);
session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['role'] = $user['role'];
$_SESSION['first_name'] = $user['first_name'];
$_SESSION['last_name'] = $user['last_name'];
$_SESSION['email'] = $user['email'];
$_SESSION['created'] = time();

// Log session
$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
$token = bin2hex(random_bytes(32));
$sStmt = $db->prepare("INSERT INTO sessions (user_id, session_token, ip_address, user_agent, expires_at) VALUES (?,?,?,?,DATE_ADD(NOW(), INTERVAL 1800 SECOND))");
$sStmt->execute([$user['id'], hash('sha256', $token), $ip, $ua]);

// Delete used OTP
$stmt = $db->prepare("DELETE FROM otp_codes WHERE id = ?");
$stmt->execute([$otpRecord['id']]);

echo json_encode([
    'success' => true,
    'message' => 'Login successful',
    'redirect' => '/ParentPal%20Maternal%20System/auth/redirect.php'
]);
