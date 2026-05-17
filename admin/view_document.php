<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

startSecureSession();
requireRole(['ASW-THCBH']);

$file   = $_GET['file'] ?? '';
$title  = $_GET['title'] ?? 'Document';

// The file parameter may be a full relative path like "professional_docs/doc_xxx.jpg"
// or just a filename. Handle both cases.
$file = str_replace('..', '', $file); // prevent path traversal
$file = ltrim($file, '/\\');

// Determine subdir and filename
if (strpos($file, '/') !== false) {
    $parts  = explode('/', $file, 2);
    $subdir = $parts[0];
    $fname  = $parts[1];
} else {
    $subdir = $_GET['dir'] ?? 'professional_docs';
    $fname  = $file;
}

// Security: whitelist allowed subdirectories
$allowedDirs = ['professional_docs', 'clinical_docs', 'lab_docs', 'profiles', 'qr_codes'];
if (!in_array($subdir, $allowedDirs)) {
    http_response_code(403);
    die('Access denied.');
}

// Security: no path traversal in filename
$fname = basename($fname);

$fullPath = APP_ROOT . '/uploads/' . $subdir . '/' . $fname;

if (!file_exists($fullPath)) {
    http_response_code(404);
    die('File not found. Path checked: ' . htmlspecialchars($subdir . '/' . $fname));
}

$file    = $fname; // use clean filename for display
$ext     = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']);
$isPdf   = $ext === 'pdf';
$fileUrl = '/ParentPal%20Maternal%20System/uploads/' . $subdir . '/' . rawurlencode($file);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> | ParentPal</title>
    <link rel="stylesheet" href="/ParentPal%20Maternal%20System/assets/css/main.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { background: var(--dark); min-height: 100vh; display: flex; flex-direction: column; }
        .doc-toolbar {
            position: sticky; top: 0; z-index: 100;
            background: var(--surface);
            border-bottom: 1px solid var(--glass-border);
            padding: .875rem 1.5rem;
            display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
        }
        .doc-viewer { flex: 1; display: flex; align-items: center; justify-content: center; padding: 2rem; }
        .doc-viewer img { max-width: 100%; max-height: 85vh; border-radius: 8px; box-shadow: 0 8px 40px rgba(0,0,0,.5); }
        .doc-viewer iframe { width: 100%; height: 85vh; border: none; border-radius: 8px; }
    </style>
</head>
<body>
    <!-- Toolbar -->
    <div class="doc-toolbar">
        <div style="display:flex;align-items:center;gap:.875rem">
            <button onclick="window.close()" class="btn btn-ghost btn-sm">
                <i class="fa-solid fa-xmark"></i> Close
            </button>
            <div>
                <div style="font-weight:600;font-size:.95rem"><?= htmlspecialchars($title) ?></div>
                <div style="font-size:.75rem;color:var(--text-muted)"><?= htmlspecialchars($file) ?> &nbsp;·&nbsp; <?= strtoupper($ext) ?></div>
            </div>
        </div>
        <div style="display:flex;gap:.5rem">
            <a href="<?= $fileUrl ?>" download="<?= htmlspecialchars($file) ?>" class="btn btn-ghost btn-sm">
                <i class="fa-solid fa-download"></i> Download
            </a>
            <a href="<?= $fileUrl ?>" target="_blank" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-arrow-up-right-from-square"></i> Open Original
            </a>
        </div>
    </div>

    <!-- Document Viewer -->
    <div class="doc-viewer">
        <?php if ($isImage): ?>
            <img src="<?= $fileUrl ?>" alt="<?= htmlspecialchars($title) ?>">
        <?php elseif ($isPdf): ?>
            <iframe src="<?= $fileUrl ?>" title="<?= htmlspecialchars($title) ?>"></iframe>
        <?php else: ?>
            <div style="text-align:center;color:var(--text-muted)">
                <div style="font-size:4rem;margin-bottom:1rem">📄</div>
                <p style="font-size:1rem;margin-bottom:1.5rem">This file type cannot be previewed directly.</p>
                <a href="<?= $fileUrl ?>" download class="btn btn-primary">
                    <i class="fa-solid fa-download"></i> Download File
                </a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
