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

$professionalId  = $_SESSION['user_id'];
$assignmentId    = (int)($_POST['assignment_id'] ?? 0);
$action          = sanitize($_POST['action'] ?? '');
$rejectionReason = sanitize($_POST['rejection_reason'] ?? '');

if (!in_array($action, ['accept', 'reject'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid action']);
    exit;
}

if ($action === 'reject' && empty(trim($rejectionReason))) {
    echo json_encode(['success' => false, 'message' => 'Rejection reason is required']);
    exit;
}

$db = getDB();

// Verify this assignment belongs to this professional and is pending
$stmt = $db->prepare("SELECT * FROM professional_assignments WHERE id = ? AND professional_id = ? AND status = 'pending'");
$stmt->execute([$assignmentId, $professionalId]);
$assignment = $stmt->fetch();

if (!$assignment) {
    echo json_encode(['success' => false, 'message' => 'Assignment not found or already responded']);
    exit;
}

if ($action === 'accept') {
    $stmt = $db->prepare("UPDATE professional_assignments SET status = 'accepted', responded_at = NOW() WHERE id = ?");
    $stmt->execute([$assignmentId]);
    logAdminActivity($professionalId, 'Accepted Client Assignment', 'professional_assignments', $assignmentId, 'Accepted mother ID: ' . $assignment['mother_id']);
    echo json_encode(['success' => true, 'message' => 'Client accepted successfully! They are now assigned to you.']);
} else {
    $stmt = $db->prepare("UPDATE professional_assignments SET status = 'rejected', rejection_reason = ?, responded_at = NOW() WHERE id = ?");
    $stmt->execute([$rejectionReason, $assignmentId]);
    logAdminActivity($professionalId, 'Rejected Client Assignment', 'professional_assignments', $assignmentId, 'Reason: ' . $rejectionReason);
    echo json_encode(['success' => true, 'message' => 'Request rejected.']);
}
