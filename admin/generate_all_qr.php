<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/qr_generator.php';

startSecureSession();
requireRole(['ASW-THCBH']);

$db      = getDB();
$force   = isset($_GET['force']); // force=1 regenerates even existing ones
$results = [];

$users = $db->query("SELECT id, first_name, last_name, qr_code_path FROM users ORDER BY id")->fetchAll();

foreach ($users as $u) {
    $fileOk = $u['qr_code_path']
           && file_exists(APP_ROOT . '/uploads/' . $u['qr_code_path'])
           && filesize(APP_ROOT . '/uploads/' . $u['qr_code_path']) > 100;

    if ($fileOk && !$force) {
        // Already exists — skip (QR data is permanent, no need to regenerate)
        $results[] = [
            'id'     => $u['id'],
            'name'   => $u['first_name'] . ' ' . $u['last_name'],
            'status' => 'exists',
            'path'   => $u['qr_code_path'],
            'data'   => _getQRData($u['id'], $u['first_name'], $u['last_name']),
        ];
        continue;
    }

    // Generate (or regenerate) — QR DATA IS ALWAYS THE SAME for the same user
    $path = generateUserQR($u['id'], $u['first_name'], $u['last_name']);
    if ($path) {
        $db->prepare("UPDATE users SET qr_code_path = ? WHERE id = ?")->execute([$path, $u['id']]);
        $results[] = [
            'id'     => $u['id'],
            'name'   => $u['first_name'] . ' ' . $u['last_name'],
            'status' => $force ? 'regenerated' : 'generated',
            'path'   => $path,
            'data'   => _getQRData($u['id'], $u['first_name'], $u['last_name']),
        ];
    } else {
        $results[] = [
            'id'     => $u['id'],
            'name'   => $u['first_name'] . ' ' . $u['last_name'],
            'status' => 'failed',
            'path'   => null,
            'data'   => '',
        ];
    }
}

// Helper to show what data is encoded in the QR
function _getQRData($userId, $firstName, $lastName) {
    return 'PARENTPAL|ID:' . str_pad($userId, 6, '0', STR_PAD_LEFT)
         . '|' . strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1))
         . '|' . substr(hash('sha256', 'pp_salt_2024_' . $userId), 0, 8);
}

$gen  = count(array_filter($results, fn($r) => in_array($r['status'], ['generated','regenerated'])));
$skip = count(array_filter($results, fn($r) => $r['status'] === 'exists'));
$fail = count(array_filter($results, fn($r) => $r['status'] === 'failed'));
?>
<!DOCTYPE html>
<html>
<head>
<title>QR Code Management | ParentPal</title>
<link rel="stylesheet" href="/ParentPal%20Maternal%20System/assets/css/main.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body style="background:var(--dark);padding:2rem;font-family:'Inter',sans-serif">
<div style="max-width:860px;margin:0 auto">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.5rem;flex-wrap:wrap;gap:1rem">
        <h1 style="font-family:'Poppins',sans-serif;font-size:1.5rem;background:linear-gradient(135deg,#a78bfa,#f472b6);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text">
            <i class="fa-solid fa-qrcode"></i> QR Code Management
        </h1>
        <a href="/ParentPal%20Maternal%20System/dashboard/asw.php" class="btn btn-ghost btn-sm">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <!-- Important notice -->
    <div class="alert alert-info mb-3">
        <span class="alert-icon">🔒</span>
        <div class="alert-body">
            <div class="alert-title">QR Codes are Permanently Linked to Each Account</div>
            <div class="alert-text">
                Each user's QR code encodes a <strong>unique permanent identifier</strong> based on their User ID and a fixed security hash.
                Even if you regenerate the image file, the <strong>QR data never changes</strong> — it will always scan to the same user.
                This means QR codes are safe to use for attendance tracking.
            </div>
        </div>
    </div>

    <!-- Stats -->
    <div class="stats-grid mb-3">
        <div class="stat-card">
            <div class="stat-icon teal">✅</div>
            <div class="stat-body">
                <div class="stat-value"><?= $gen ?></div>
                <div class="stat-label"><?= $force ? 'Regenerated' : 'Generated' ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">⏭️</div>
            <div class="stat-body">
                <div class="stat-value"><?= $skip ?></div>
                <div class="stat-label">Already Existed</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon pink">❌</div>
            <div class="stat-body">
                <div class="stat-value"><?= $fail ?></div>
                <div class="stat-label">Failed</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon amber">👥</div>
            <div class="stat-body">
                <div class="stat-value"><?= count($results) ?></div>
                <div class="stat-label">Total Users</div>
            </div>
        </div>
    </div>

    <!-- Table -->
    <div class="card mb-3">
        <div style="overflow-x:auto">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Status</th>
                        <th>QR Preview</th>
                        <th>Encoded Data (permanent)</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($results as $r): ?>
                <tr>
                    <td style="font-size:.82rem;font-family:monospace"><?= str_pad($r['id'], 6, '0', STR_PAD_LEFT) ?></td>
                    <td style="font-weight:600"><?= htmlspecialchars($r['name']) ?></td>
                    <td>
                        <?php if ($r['status'] === 'generated'): ?>
                            <span class="badge badge-active"><i class="fa-solid fa-check"></i> Generated</span>
                        <?php elseif ($r['status'] === 'regenerated'): ?>
                            <span class="badge badge-primary"><i class="fa-solid fa-rotate-right"></i> Regenerated</span>
                        <?php elseif ($r['status'] === 'exists'): ?>
                            <span class="badge badge-info"><i class="fa-solid fa-circle-check"></i> Active</span>
                        <?php else: ?>
                            <span class="badge badge-rejected"><i class="fa-solid fa-xmark"></i> Failed</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($r['path'] && file_exists(APP_ROOT . '/uploads/' . $r['path'])): ?>
                        <img src="/ParentPal%20Maternal%20System/uploads/<?= htmlspecialchars($r['path']) ?>"
                             style="width:64px;height:64px;background:#fff;border-radius:6px;padding:3px;display:block">
                        <?php else: ?>
                        <span style="color:var(--text-dim)">—</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <code style="font-size:.72rem;color:var(--accent);background:rgba(0,212,170,.08);padding:.2rem .5rem;border-radius:4px;word-break:break-all">
                            <?= htmlspecialchars($r['data']) ?>
                        </code>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Action buttons -->
    <div style="display:flex;gap:1rem;flex-wrap:wrap">
        <a href="generate_all_qr.php" class="btn btn-primary">
            <i class="fa-solid fa-plus"></i> Generate Missing QRs Only
        </a>
        <a href="generate_all_qr.php?force=1"
           onclick="return confirm('This will recreate all QR image files. The QR DATA stays the same — all existing scans will still work. Continue?')"
           class="btn btn-ghost">
            <i class="fa-solid fa-rotate-right"></i> Recreate All Image Files
        </a>
        <a href="/ParentPal%20Maternal%20System/dashboard/asw.php" class="btn btn-ghost">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <p style="margin-top:1.5rem;font-size:.78rem;color:var(--text-dim)">
        <i class="fa-solid fa-info-circle"></i>
        "Generate Missing QRs Only" — safe to run anytime, only creates QRs for users who don't have one.<br>
        "Recreate All Image Files" — rebuilds the PNG/SVG files but the encoded data is identical. All existing scans remain valid.
    </p>

</div>
</body>
</html>
