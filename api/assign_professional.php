<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

header('Content-Type: application/json');
startSecureSession();

requireRole(['Mother', 'Newborn']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid method']);
    exit;
}

if (!validateCSRF($_POST['csrf_token'] ?? '')) {
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

$motherId      = $_SESSION['user_id'];
$professionalId = (int)($_POST['professional_id'] ?? 0);
$db = getDB();

// Validate professional exists, is active, available
$stmt = $db->prepare("SELECT id, first_name, last_name, role, is_available, status FROM users WHERE id = ? AND role IN ('Midwife II','Midwife III','Midwife','Medical Technologist')");
$stmt->execute([$professionalId]);
$pro = $stmt->fetch();

if (!$pro) {
    echo json_encode(['success' => false, 'message' => 'Professional not found']);
    exit;
}
if ($pro['status'] !== 'active') {
    echo json_encode(['success' => false, 'message' => 'This professional is not active']);
    exit;
}
if (!$pro['is_available']) {
    echo json_encode(['success' => false, 'message' => 'This professional is not accepting new clients']);
    exit;
}

// Check: mother already has an assignment for this role (pending or accepted)
$stmt = $db->prepare("SELECT id, status FROM professional_assignments WHERE mother_id = ? AND role = ?");
$stmt->execute([$motherId, $pro['role']]);
$existing = $stmt->fetch();

if ($existing) {
    if ($existing['status'] === 'accepted') {
        echo json_encode(['success' => false, 'message' => 'You already have an accepted ' . $pro['role'] . '. Remove them first to assign a new one.']);
        exit;
    }
    if ($existing['status'] === 'pending') {
        echo json_encode(['success' => false, 'message' => 'You already have a pending request for ' . $pro['role'] . '. Wait for a response or cancel it first.']);
        exit;
    }
    // If rejected, allow re-assignment — delete old record
    $db->prepare("DELETE FROM professional_assignments WHERE id = ?")->execute([$existing['id']]);
}

// Create assignment request
$stmt = $db->prepare("INSERT INTO professional_assignments (mother_id, professional_id, role, status) VALUES (?,?,?,'pending')");
$stmt->execute([$motherId, $professionalId, $pro['role']]);

// Get mother name for notification
$stmt = $db->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->execute([$motherId]);
$mother = $stmt->fetch();

echo json_encode([
    'success' => true,
    'message' => 'Request sent to ' . $pro['first_name'] . ' ' . $pro['last_name'] . '. Waiting for their approval.'
]);
