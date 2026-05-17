<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/security.php';

startSecureSession();

if (!isset($_SESSION['user_id'])) {
    header('Location: /ParentPal%20Maternal%20System/login.php');
    exit;
}

$role = $_SESSION['role'] ?? '';
$base = '/ParentPal%20Maternal%20System';

$dashboards = [
    'Mother'               => $base . '/dashboard/mother.php',
    'Newborn'              => $base . '/dashboard/mother.php',
    'ASW-THCBH'            => $base . '/dashboard/asw.php',
    'Midwife II'           => $base . '/dashboard/midwife2.php',
    'Midwife III'          => $base . '/dashboard/midwife3.php',
    'Midwife'              => $base . '/dashboard/midwife.php',
    'Medical Technologist' => $base . '/dashboard/medtech.php',
];

// DEBUG: log what role we got — remove after fixing
error_log("REDIRECT.PHP — user_id=" . ($_SESSION['user_id'] ?? 'MISSING') . " role='" . $role . "'");

if (!isset($dashboards[$role])) {
    // Role not found — show debug info instead of silently going to login
    die("<pre style='font-family:monospace;background:#111;color:#f00;padding:20px'>"
      . "redirect.php: No dashboard for role: '" . htmlspecialchars($role) . "'\n"
      . "Session data:\n" . htmlspecialchars(print_r($_SESSION, true))
      . "</pre>");
}

header('Location: ' . $dashboards[$role]);
exit;
