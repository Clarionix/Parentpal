<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['Midwife II', 'Midwife III', 'Midwife', 'Medical Technologist']);

$db     = getDB();
$userId = $_SESSION['user_id'];
$role   = $_SESSION['role'];

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Fetch clinical care records of assigned clients — show ALL statuses so Midwife II can use as reference
$stmt = $db->prepare("
    SELECT ccr.*,
           u.first_name, u.last_name, u.email, u.phone,
           (SELECT COUNT(*) FROM clinical_care_documents ccd WHERE ccd.clinical_care_record_id = ccr.id) AS doc_count,
           nb.first_name AS baby_first, nb.last_name AS baby_last, nb.sex AS baby_sex
    FROM clinical_care_records ccr
    JOIN users u ON ccr.mother_id = u.id
    JOIN professional_assignments pa ON pa.mother_id = u.id
    LEFT JOIN newborns nb ON nb.mother_id = u.id
    WHERE pa.professional_id = ?
      AND pa.status = 'accepted'
    ORDER BY ccr.created_at DESC
");
$stmt->execute([$userId]);
$records = $stmt->fetchAll();

renderHead('Clinical Care Records');
?>
<div class="dashboard-layout">
    <?php renderSidebar($role, 'clinical_care'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Clinical Care Records', $user); ?>
        <div class="page-content">

            <div class="page-header">
                <div>
                    <h1>📋 Clinical Care Records</h1>
                    <p style="color:var(--text-muted);font-size:.88rem;margin-top:.3rem">
                        Showing verified records for your assigned clients only.
                    </p>
                </div>
            </div>

            <div class="card animate-slideUp">
                <?php if (empty($records)): ?>
                <div style="text-align:center;padding:3rem;color:var(--text-muted)">
                    <div style="font-size:2.5rem;margin-bottom:.75rem">📋</div>
                    <p style="font-size:.95rem;font-weight:600">No records found</p>
                    <p style="font-size:.85rem">No clinical care records for your assigned clients yet.</p>
                </div>
                <?php else: ?>
                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Baby / Child</th>
                                <th>Case No.</th>
                                <th>Record Status</th>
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
                                        <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;color:#fff;flex-shrink:0">
                                            <?= strtoupper(substr($rec['first_name'],0,1).substr($rec['last_name'],0,1)) ?>
                                        </div>
                                        <div>
                                            <div style="font-weight:600;font-size:.9rem"><?= htmlspecialchars($rec['first_name'].' '.$rec['last_name']) ?></div>
                                            <div style="font-size:.75rem;color:var(--text-muted)"><?= htmlspecialchars($rec['email']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($rec['baby_first'])): ?>
                                    <div style="font-size:.85rem;font-weight:600">👶 <?= htmlspecialchars($rec['baby_first'].' '.$rec['baby_last']) ?></div>
                                    <div style="font-size:.75rem;color:var(--text-muted)"><?= htmlspecialchars($rec['baby_sex'] ?? '') ?></div>
                                    <?php else: ?>
                                    <span style="color:var(--text-dim);font-size:.82rem">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:.85rem;font-family:monospace"><?= htmlspecialchars($rec['family_case_number'] ?? '—') ?></td>
                                <td>
                                    <?php
                                    $vs = $rec['verification_status'];
                                    $bc = $vs==='accepted'?'badge-active':($vs==='rejected'?'badge-rejected':'badge-pending');
                                    ?>
                                    <span class="badge <?= $bc ?>"><?= ucfirst($vs) ?></span>
                                </td>
                                <td>
                                    <span class="badge badge-info"><i class="fa-solid fa-file"></i> <?= $rec['doc_count'] ?></span>
                                </td>
                                <td style="font-size:.82rem;color:var(--text-muted)"><?= date('M d, Y', strtotime($rec['created_at'])) ?></td>
                                <td>
                                    <a href="/ParentPal%20Maternal%20System/records/view_clinical.php?id=<?= $rec['id'] ?>&patient=<?= $rec['mother_id'] ?>"
                                       class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-eye"></i> View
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
