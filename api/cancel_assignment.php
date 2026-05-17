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

$motherId     = $_SESSION['user_id'];
$assignmentId = (int)($_POST['assignment_id'] ?? 0);
$db = getDB();

// Only allow cancelling own pending assignments
$stmt = $db->prepare("SELECT id FROM professional_assignments WHERE id = ? AND mother_id = ? AND status = 'pending'");
$stmt->execute([$assignmentId, $motherId]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Assignment not found or cannot be cancelled']);
    exit;
}

$db->prepare("DELETE FROM professional_assignments WHERE id = ?")->execute([$assignmentId]);
echo json_encode(['success' => true, 'message' => 'Request cancelled successfully.']);
