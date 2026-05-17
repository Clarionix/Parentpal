<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['ASW-THCBH']);

$db      = getDB();
$adminId = $_SESSION['user_id'];
$stmt    = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$adminId]);
$admin   = $stmt->fetch();

$msg = ''; $msgType = '';

// ── Stats ─────────────────────────────────────────────────────────────────────
$totalPending  = $db->query("SELECT COUNT(*) FROM clinical_care_records WHERE verification_status='pending'")->fetchColumn();
$totalAccepted = $db->query("SELECT COUNT(*) FROM clinical_care_records WHERE verification_status='accepted'")->fetchColumn();
$totalRejected = $db->query("SELECT COUNT(*) FROM clinical_care_records WHERE verification_status='rejected'")->fetchColumn();

// ── Fetch PENDING records only (Document Verification = pending queue) ────────
$stmt = $db->prepare("
    SELECT ccr.*,
           u.first_name, u.last_name, u.email,
           (SELECT COUNT(*) FROM clinical_care_documents ccd WHERE ccd.clinical_care_record_id = ccr.id) AS doc_count,
           (SELECT COUNT(*) FROM clinical_care_documents ccd WHERE ccd.clinical_care_record_id = ccr.id AND ccd.doc_status='pending') AS docs_pending
    FROM clinical_care_records ccr
    JOIN users u ON ccr.mother_id = u.id
    WHERE ccr.verification_status = 'pending'
    ORDER BY ccr.created_at DESC
");
$stmt->execute();
$records = $stmt->fetchAll();

$csrf = generateCSRF();
renderHead('Document Verification');
?>
<div class="dashboard-layout">
    <?php renderSidebar('ASW-THCBH', 'verify_docs'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Document Verification', $admin); ?>
        <div class="page-content">

            <div class="page-header">
                <div>
                    <h1>📄 Document Verification</h1>
                    <p style="color:var(--text-muted);font-size:.88rem;margin-top:.3rem">
                        Review and verify pending submissions from mothers. Accepted records move to Patient Records.
                    </p>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid mb-3">
                <div class="stat-card animate-slideUp delay-1">
                    <div class="stat-icon amber">⏳</div>
                    <div class="stat-body"><div class="stat-value"><?= $totalPending ?></div><div class="stat-label">Pending Review</div></div>
                </div>
                <div class="stat-card animate-slideUp delay-2">
                    <div class="stat-icon teal">✅</div>
                    <div class="stat-body"><div class="stat-value"><?= $totalAccepted ?></div><div class="stat-label">Accepted → Patient Records</div></div>
                </div>
                <div class="stat-card animate-slideUp delay-3">
                    <div class="stat-icon pink">❌</div>
                    <div class="stat-body"><div class="stat-value"><?= $totalRejected ?></div><div class="stat-label">Rejected</div></div>
                </div>
            </div>

            <!-- Pending Records -->
            <div class="card animate-slideUp">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
                    <h3 style="font-size:1rem;display:flex;align-items:center;gap:.5rem">
                        <i class="fa-solid fa-clock" style="color:var(--warning)"></i>
                        Pending Submissions
                        <span class="badge badge-pending" style="margin-left:.25rem"><?= count($records) ?></span>
                    </h3>
                </div>

                <?php if (empty($records)): ?>
                <div style="text-align:center;padding:3rem;color:var(--text-muted)">
                    <div style="font-size:3rem;margin-bottom:.75rem">✅</div>
                    <p style="font-size:.95rem;font-weight:600">All caught up!</p>
                    <p style="font-size:.85rem">No pending submissions at this time.</p>
                </div>
                <?php else: ?>
                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Mother</th>
                                <th>Case No.</th>
                                <th>Admission</th>
                                <th>History/PE</th>
                                <th>Documents</th>
                                <th>Submitted</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $rec): ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:.75rem">
                                        <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.78rem;color:#fff;flex-shrink:0">
                                            <?= strtoupper(substr($rec['first_name'],0,1).substr($rec['last_name'],0,1)) ?>
                                        </div>
                                        <div>
                                            <div style="font-weight:600;font-size:.88rem"><?= htmlspecialchars($rec['first_name'].' '.$rec['last_name']) ?></div>
                                            <div style="font-size:.75rem;color:var(--text-muted)"><?= htmlspecialchars($rec['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td style="font-size:.82rem;font-family:monospace"><?= htmlspecialchars($rec['family_case_number'] ?? '—') ?></td>
                                <td>
                                    <?php $as = $rec['admission_status'] ?? 'pending';
                                    $abc = $as==='accepted'?'badge-active':($as==='rejected'?'badge-rejected':'badge-pending'); ?>
                                    <span class="badge <?= $abc ?>"><?= ucfirst($as) ?></span>
                                </td>
                                <td>
                                    <?php $hs = $rec['history_status'] ?? 'pending';
                                    $hbc = $hs==='accepted'?'badge-active':($hs==='rejected'?'badge-rejected':'badge-pending'); ?>
                                    <span class="badge <?= $hbc ?>"><?= ucfirst($hs) ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-info"><?= $rec['doc_count'] ?> total</span>
                                    <?php if ($rec['docs_pending'] > 0): ?>
                                    <span class="badge badge-pending" style="margin-left:.25rem"><?= $rec['docs_pending'] ?> pending</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:.82rem;color:var(--text-muted)"><?= date('M d, Y', strtotime($rec['created_at'])) ?></td>
                                <td>
                                    <a href="/ParentPal%20Maternal%20System/admin/view_record.php?id=<?= $rec['id'] ?>"
                                       class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-eye"></i> Review
                                    </a>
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
<?php renderFooterScripts(); ?>
