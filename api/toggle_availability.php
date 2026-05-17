<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

header('Content-Type: application/json');
startSecureSession();

requireRole(['Midwife II', 'Midwife III', 'Midwife', 'Medical Technologist']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

if (!validateCSRF($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$userId = $_SESSION['user_id'];
$db = getDB();

// Toggle current availability
$stmt = $db->prepare("SELECT is_available FROM users WHERE id = ?");
$stmt->execute([$userId]);
$current = $stmt->fetchColumn();

$newValue = $current ? 0 : 1;
$db->prepare("UPDATE users SET is_available = ? WHERE id = ?")->execute([$newValue, $userId]);

$label = $newValue ? 'Available for New Clients' : 'Not Accepting New Clients';
logAdminActivity($userId, 'Toggled Availability', 'users', $userId, $label);

echo json_encode([
    'success'      => true,
    'is_available' => (bool)$newValue,
    'label'        => $label,
    'message'      => 'Availability updated: ' . $label
]);
