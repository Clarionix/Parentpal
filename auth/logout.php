<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

startSecureSession();

if (isset($_SESSION['user_id'])) {
    // Invalidate DB session
    try {
        $db = getDB();
        $stmt = $db->prepare("UPDATE sessions SET is_active = 0 WHERE user_id = ? AND is_active = 1");
        $stmt->execute([$_SESSION['user_id']]);
    } catch (Exception $e) {}
}

session_unset();
session_destroy();

$timeout = isset($_GET['timeout']) ? '?timeout=1' : '';
header('Location: /ParentPal%20Maternal%20System/login.php' . $timeout);
exit;
