<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['ASW-THCBH']);

$db = getDB();
$adminId = $_SESSION['user_id'];

// Fetch admin user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$adminId]);
$admin = $stmt->fetch();

$message = '';
$messageType = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token. Please try again.';
        $messageType = 'error';
    } else {
        $action = $_POST['action'] ?? '';
        $targetId = (int)($_POST['id'] ?? 0);

        if ($action === 'accept' && $targetId > 0) {
            $stmt = $db->prepare("UPDATE users SET status = 'active' WHERE id = ? AND role IN ('Midwife II','Midwife III','Midwife','Medical Technologist')");
            $stmt->execute([$targetId]);
            logAdminActivity($adminId, 'Accepted Professional', 'user', $targetId, 'Professional account approved and activated.');
            $message = 'Professional account has been accepted and activated.';
            $messageType = 'success';
        } elseif ($action === 'reject' && $targetId > 0) {
            $reason = sanitize($_POST['reason'] ?? 'No reason provided.');
            $stmt = $db->prepare("UPDATE users SET status = 'rejected', rejection_reason = ? WHERE id = ? AND role IN ('Midwife II','Midwife III','Midwife','Medical Technologist')");
            $stmt->execute([$reason, $targetId]);
            logAdminActivity($adminId, 'Rejected Professional', 'user', $targetId, 'Reason: ' . $reason);
            $message = 'Professional account has been rejected.';
            $messageType = 'error';
        }
    }
}

// Spotlight user if ?id= is in URL
$spotlightUser = null;
if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? AND role IN ('Midwife II','Midwife III','Midwife','Medical Technologist')");
    $stmt->execute([(int)$_GET['id']]);
    $spotlightUser = $stmt->fetch();
}

// Fetch all pending professionals
$stmt = $db->prepare("
    SELECT * FROM users
    WHERE status = 'pending' AND role IN ('Midwife II','Midwife III','Midwife','Medical Technologist')
    ORDER BY created_at DESC
");
$stmt->execute();
$pendingUsers = $stmt->fetchAll();

$csrf = generateCSRF();

renderHead('Verify Professionals');
?>
<div class="dashboard-layout">
    <?php renderSidebar('ASW-THCBH', 'verify_pro'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Professional Verification', $admin); ?>
        <div class="page-content">

            <?php if ($message): ?>
            <div class="glass-card mb-3" style="padding:1rem 1.25rem;border-color:<?= $messageType === 'success' ? 'rgba(0,212,170,0.4)' : 'rgba(255,77,77,0.4)' ?>;background:<?= $messageType === 'success' ? 'rgba(0,212,170,0.1)' : 'rgba(255,77,77,0.1)' ?>;">
                <div style="display:flex;align-items:center;gap:0.75rem;">
                    <i class="fa-solid <?= $messageType === 'success' ? 'fa-circle-check' : 'fa-circle-xmark' ?>" style="color:<?= $messageType === 'success' ? 'var(--accent)' : 'var(--danger)' ?>;font-size:1.1rem;"></i>
                    <span style="font-size:0.9rem;"><?= htmlspecialchars($message) ?></span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Spotlight: specific user detail -->
            <?php if ($spotlightUser): ?>
            <div class="glass-card mb-3" style="background:linear-gradient(135deg,rgba(108,99,255,0.15),rgba(0,212,170,0.08));border-color:rgba(108,99,255,0.35);">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:1.5rem;">
                    <div style="display:flex;align-items:center;gap:1.25rem;">
                        <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:700;color:#fff;flex-shrink:0;">
                            <?= strtoupper(substr($spotlightUser['first_name'],0,1).substr($spotlightUser['last_name'],0,1)) ?>
                        </div>
                        <div>
                            <h2 style="font-size:1.2rem;margin-bottom:0.25rem;"><?= htmlspecialchars($spotlightUser['first_name'].' '.$spotlightUser['last_name']) ?></h2>
                            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.5rem;">
                                <span class="badge badge-pending"><?= htmlspecialchars($spotlightUser['role']) ?></span>
                                <span class="badge badge-pending">Pending Verification</span>
                            </div>
                            <div style="font-size:0.85rem;color:var(--text-muted);display:flex;flex-direction:column;gap:0.2rem;">
                                <span><i class="fa-solid fa-envelope" style="width:16px;"></i> <?= htmlspecialchars($spotlightUser['email']) ?></span>
                                <?php if (!empty($spotlightUser['prc_id'])): ?>
                                <span><i class="fa-solid fa-id-card" style="width:16px;"></i> PRC ID: <?= htmlspecialchars($spotlightUser['prc_id']) ?></span>
                                <?php endif; ?>
                                <span><i class="fa-solid fa-calendar" style="width:16px;"></i> Registered: <?= date('M d, Y', strtotime($spotlightUser['created_at'])) ?></span>
                            </div>
                        </div>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:0.75rem;min-width:200px;">
                        <?php if (!empty($spotlightUser['professional_doc_path'])): ?>
                        <?php
                        $viewerUrl = '/ParentPal%20Maternal%20System/admin/view_document.php?file=' . urlencode($spotlightUser['professional_doc_path']) . '&title=' . urlencode('PRC Document — ' . $spotlightUser['first_name'] . ' ' . $spotlightUser['last_name']);
                        ?>
                        <a href="<?= $viewerUrl ?>" target="_blank" class="btn btn-ghost btn-sm">
                            <i class="fa-solid fa-file-magnifying-glass"></i> View PRC Document
                        </a>
                        <?php endif; ?>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                            <input type="hidden" name="action" value="accept">
                            <input type="hidden" name="id" value="<?= $spotlightUser['id'] ?>">
                            <button type="submit" class="btn btn-accent btn-sm" style="width:100%;">
                                <i class="fa-solid fa-check"></i> Accept
                            </button>
                        </form>
                        <button class="btn btn-sm" style="background:rgba(255,77,77,0.15);color:#ff4d4d;border:1px solid rgba(255,77,77,0.3);width:100%;"
                            onclick="openRejectModal(<?= $spotlightUser['id'] ?>)">
                            <i class="fa-solid fa-xmark"></i> Reject
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Pending Professionals Table -->
            <div class="card animate-slideUp">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                    <h3 style="font-size:1rem;display:flex;align-items:center;gap:0.5rem;">
                        <i class="fa-solid fa-user-check" style="color:var(--warning);"></i>
                        Pending Professional Verifications
                        <span class="badge badge-pending" style="margin-left:0.5rem;"><?= count($pendingUsers) ?></span>
                    </h3>
                </div>

                <?php if (empty($pendingUsers)): ?>
                <div style="text-align:center;padding:3rem;color:var(--text-muted);">
                    <div style="font-size:3rem;margin-bottom:0.75rem;">✅</div>
                    <p style="font-size:0.95rem;font-weight:600;">All caught up!</p>
                    <p style="font-size:0.85rem;">No pending professional verifications at this time.</p>
                </div>
                <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Role</th>
                                <th>Email</th>
                                <th>PRC ID</th>
                                <th>Document</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pendingUsers as $pu): ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:0.75rem;">
                                        <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.78rem;color:#fff;flex-shrink:0;">
                                            <?= strtoupper(substr($pu['first_name'],0,1).substr($pu['last_name'],0,1)) ?>
                                        </div>
                                        <div>
                                            <div style="font-weight:600;font-size:0.88rem;"><?= htmlspecialchars($pu['first_name'].' '.$pu['last_name']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge badge-pending"><?= htmlspecialchars($pu['role']) ?></span></td>
                                <td style="font-size:0.85rem;color:var(--text-muted);"><?= htmlspecialchars($pu['email']) ?></td>
                                <td style="font-size:0.85rem;"><?= htmlspecialchars($pu['prc_id'] ?? '—') ?></td>
                                <td>
                                    <?php if (!empty($pu['professional_doc_path'])): ?>
                                    <?php
                                    $viewerUrl = '/ParentPal%20Maternal%20System/admin/view_document.php?file=' . urlencode($pu['professional_doc_path']) . '&title=' . urlencode('PRC Document — ' . $pu['first_name'] . ' ' . $pu['last_name']);
                                    ?>
                                    <a href="<?= $viewerUrl ?>" target="_blank" class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-file-magnifying-glass"></i> View Document
                                    </a>
                                    <?php else: ?>
                                    <span style="font-size:0.82rem;color:var(--text-muted);">No document</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:0.82rem;color:var(--text-muted);"><?= date('M d, Y', strtotime($pu['created_at'])) ?></td>
                                <td>
                                    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                                        <a href="?id=<?= $pu['id'] ?>" class="btn btn-ghost btn-sm">
                                            <i class="fa-solid fa-eye"></i> Review
                                        </a>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                            <input type="hidden" name="action" value="accept">
                                            <input type="hidden" name="id" value="<?= $pu['id'] ?>">
                                            <button type="submit" class="btn btn-accent btn-sm">
                                                <i class="fa-solid fa-check"></i> Accept
                                            </button>
                                        </form>
                                        <button class="btn btn-sm" style="background:rgba(255,77,77,0.15);color:#ff4d4d;border:1px solid rgba(255,77,77,0.3);"
                                            onclick="openRejectModal(<?= $pu['id'] ?>)">
                                            <i class="fa-solid fa-xmark"></i> Reject
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>

<!-- Reject Modal -->
<div id="rejectModal" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,0.6);backdrop-filter:blur(4px);align-items:center;justify-content:center;">
    <div class="glass-card" style="width:100%;max-width:480px;margin:1rem;padding:2rem;">
        <h3 style="font-size:1.1rem;margin-bottom:0.5rem;display:flex;align-items:center;gap:0.5rem;">
            <i class="fa-solid fa-circle-xmark" style="color:var(--danger);"></i> Reject Professional
        </h3>
        <p style="font-size:0.85rem;color:var(--text-muted);margin-bottom:1.25rem;">
            Please provide a reason for rejection. This will be stored and may be communicated to the applicant.
        </p>
        <form method="POST" id="rejectForm">
            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
            <input type="hidden" name="action" value="reject">
            <input type="hidden" name="id" id="rejectUserId" value="">
            <div style="margin-bottom:1rem;">
                <label style="font-size:0.85rem;font-weight:600;display:block;margin-bottom:0.5rem;">Rejection Reason</label>
                <textarea name="reason" rows="4" required
                    style="width:100%;background:rgba(255,255,255,0.05);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:0.75rem;color:var(--text-primary);font-size:0.88rem;resize:vertical;outline:none;"
                    placeholder="e.g. PRC document is expired, incomplete information..."></textarea>
            </div>
            <div style="display:flex;gap:0.75rem;justify-content:flex-end;">
                <button type="button" class="btn btn-ghost" onclick="closeRejectModal()">Cancel</button>
                <button type="submit" class="btn" style="background:rgba(255,77,77,0.2);color:#ff4d4d;border:1px solid rgba(255,77,77,0.4);">
                    <i class="fa-solid fa-xmark"></i> Confirm Rejection
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openRejectModal(userId) {
    document.getElementById('rejectUserId').value = userId;
    const modal = document.getElementById('rejectModal');
    modal.style.display = 'flex';
}
function closeRejectModal() {
    document.getElementById('rejectModal').style.display = 'none';
}
document.getElementById('rejectModal').addEventListener('click', function(e) {
    if (e.target === this) closeRejectModal();
});
</script>
<?php renderFooterScripts(); ?>
