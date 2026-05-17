<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

header('Content-Type: application/json');
startSecureSession();

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

requireRole(['Mother', 'Newborn']);

$role = sanitize($_GET['role'] ?? '');
$allowed = ['Midwife II', 'Midwife III', 'Midwife', 'Medical Technologist'];

if (!in_array($role, $allowed)) {
    echo json_encode(['success' => false, 'message' => 'Invalid role']);
    exit;
}

$db = getDB();
$motherId = $_SESSION['user_id'];

// Get professionals of this role who are active and available
$stmt = $db->prepare("
    SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.bio,
           u.profile_picture, u.is_available,
           (SELECT COUNT(*) FROM professional_assignments pa
            WHERE pa.professional_id = u.id AND pa.status = 'accepted') AS client_count,
           (SELECT status FROM professional_assignments
            WHERE mother_id = ? AND professional_id = u.id LIMIT 1) AS my_status
    FROM users u
    WHERE u.role = ?
      AND u.status = 'active'
      AND u.is_available = 1
    ORDER BY u.first_name ASC
");
$stmt->execute([$motherId, $role]);
$professionals = $stmt->fetchAll();

// Format for response
$result = array_map(function($p) {
    return [
        'id'            => $p['id'],
        'name'          => $p['first_name'] . ' ' . $p['last_name'],
        'email'         => $p['email'],
        'phone'         => $p['phone'] ?? '',
        'bio'           => $p['bio'] ?? '',
        'profile_picture' => $p['profile_picture'] ? '/ParentPal%20Maternal%20System/uploads/' . $p['profile_picture'] : null,
        'client_count'  => (int)$p['client_count'],
        'my_status'     => $p['my_status'] ?? null,
    ];
}, $professionals);

echo json_encode(['success' => true, 'professionals' => $result]);
