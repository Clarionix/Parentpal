<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['ASW-THCBH']);

$db = getDB();
$adminId = $_SESSION['user_id'];
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$adminId]);
$admin = $stmt->fetch();

// Filters
$filterStatus = $_GET['status'] ?? '';
$filterSearch = trim($_GET['search'] ?? '');

$where  = ['1=1'];
$params = [];

if ($filterStatus) {
    $where[]  = 'ccr.verification_status = ?';
    $params[] = $filterStatus;
}
if ($filterSearch) {
    $where[]  = '(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR ccr.family_case_number LIKE ?)';
    $like     = '%' . $filterSearch . '%';
    $params   = array_merge($params, [$like, $like, $like, $like]);
}

$whereSQL = implode(' AND ', $where);

// Stats
$totalAll      = $db->query("SELECT COUNT(*) FROM clinical_care_records")->fetchColumn();
$totalPending  = $db->query("SELECT COUNT(*) FROM clinical_care_records WHERE verification_status='pending'")->fetchColumn();
$totalAccepted = $db->query("SELECT COUNT(*) FROM clinical_care_records WHERE verification_status='accepted'")->fetchColumn();
$totalRejected = $db->query("SELECT COUNT(*) FROM clinical_care_records WHERE verification_status='rejected'")->fetchColumn();

// Fetch records — Patient Records shows ACCEPTED only
$stmt = $db->prepare("
    SELECT ccr.*,
           u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
           (SELECT COUNT(*) FROM clinical_care_documents ccd WHERE ccd.clinical_care_record_id = ccr.id) AS doc_count,
           nb.first_name AS baby_first, nb.last_name AS baby_last,
           nb.sex AS baby_sex, nb.birth_weight AS baby_weight,
           nb.apgar_score_1min, nb.apgar_score_5min
    FROM clinical_care_records ccr
    JOIN users u ON ccr.mother_id = u.id
    LEFT JOIN newborns nb ON nb.mother_id = u.id
    WHERE ccr.verification_status = 'accepted' AND $whereSQL
    ORDER BY ccr.created_at DESC
");
$stmt->execute($params);
$records = $stmt->fetchAll();

renderHead('Patient Records');
?>
<div class="dashboard-layout">
    <?php renderSidebar('ASW-THCBH', 'patient_records'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Patient Records', $admin); ?>
        <div class="page-content">

            <div class="page-header">
                <div>
                    <h1>📋 Patient Records</h1>
                    <p style="color:var(--text-muted);font-size:.88rem;margin-top:.3rem">
                        Verified and accepted mother records. Only accepted submissions appear here.
                    </p>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid mb-3">
                <div class="stat-card animate-slideUp delay-1">
                    <div class="stat-icon">📋</div>
                    <div class="stat-body"><div class="stat-value"><?= $totalAll ?></div><div class="stat-label">Total Records</div></div>
                </div>
                <div class="stat-card animate-slideUp delay-2">
                    <div class="stat-icon amber">⏳</div>
                    <div class="stat-body"><div class="stat-value"><?= $totalPending ?></div><div class="stat-label">Pending</div></div>
                </div>
                <div class="stat-card animate-slideUp delay-3">
                    <div class="stat-icon teal">✅</div>
                    <div class="stat-body"><div class="stat-value"><?= $totalAccepted ?></div><div class="stat-label">Accepted</div></div>
                </div>
                <div class="stat-card animate-slideUp delay-4">
                    <div class="stat-icon pink">❌</div>
                    <div class="stat-body"><div class="stat-value"><?= $totalRejected ?></div><div class="stat-label">Rejected</div></div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card mb-3 animate-slideUp">
                <form method="GET" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end">
                    <div style="flex:2;min-width:200px">
                        <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:.4rem;color:var(--text-muted)">Search</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($filterSearch) ?>"
                            placeholder="Name, email, case number..."
                            style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:.6rem .875rem;color:var(--text-light);font-size:.88rem;outline:none">
                    </div>
                    <div style="flex:1;min-width:150px">
                        <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:.4rem;color:var(--text-muted)">Status</label>
                        <select name="status" style="width:100%;background:rgba(255,255,255,.05);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:.6rem .875rem;color:var(--text-light);font-size:.88rem;outline:none">
                            <option value="" <?= !$filterStatus?'selected':'' ?>>All</option>
                            <option value="pending"  <?= $filterStatus==='pending'?'selected':'' ?>>Pending</option>
                            <option value="accepted" <?= $filterStatus==='accepted'?'selected':'' ?>>Accepted</option>
                            <option value="rejected" <?= $filterStatus==='rejected'?'selected':'' ?>>Rejected</option>
                        </select>
                    </div>
                    <div style="display:flex;gap:.5rem">
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filter</button>
                        <a href="patient_records.php" class="btn btn-ghost btn-sm"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                    </div>
                </form>
            </div>

            <!-- Records Table -->
            <div class="card animate-slideUp">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem">
                    <h3 style="font-size:1rem">All Patient Records</h3>
                    <span style="font-size:.82rem;color:var(--text-muted)"><?= count($records) ?> record(s)</span>
                </div>

                <?php if (empty($records)): ?>
                <div style="text-align:center;padding:3rem;color:var(--text-muted)">
                    <div style="font-size:2.5rem;margin-bottom:.75rem">📋</div>
                    <p>No records found.</p>
                </div>
                <?php else: ?>
                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Baby / Child</th>
                                <th>Case No.</th>
                                <th>Documents</th>
                                <th>Overall Status</th>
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
                                    <div style="display:flex;align-items:center;gap:.5rem">
                                        <span style="font-size:1rem">👶</span>
                                        <div>
                                            <div style="font-weight:600;font-size:.85rem"><?= htmlspecialchars($rec['baby_first'].' '.$rec['baby_last']) ?></div>
                                            <div style="font-size:.75rem;color:var(--text-muted)">
                                                <?= htmlspecialchars($rec['baby_sex'] ?? '') ?>
                                                <?php if ($rec['baby_weight']): ?> · <?= $rec['baby_weight'] ?> kg<?php endif; ?>
                                            </div>
                                            <?php if ($rec['apgar_score_1min'] !== null):
                                                $s = $rec['apgar_score_1min'];
                                                $c = $s >= 7 ? 'var(--accent)' : ($s >= 4 ? 'var(--warning)' : 'var(--danger)');
                                            ?>
                                            <div style="font-size:.72rem;color:<?= $c ?>">APGAR: <?= $s ?>/10</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                    <span style="font-size:.82rem;color:var(--text-dim)">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:.85rem;font-family:monospace"><?= htmlspecialchars($rec['family_case_number'] ?? '—') ?></td>
                                <td>
                                    <span class="badge badge-info"><i class="fa-solid fa-file"></i> <?= $rec['doc_count'] ?> file(s)</span>
                                </td>
                                <td>
                                    <?php
                                    $vs = $rec['verification_status'];
                                    $bc = $vs==='accepted'?'badge-active':($vs==='rejected'?'badge-rejected':'badge-pending');
                                    ?>
                                    <span class="badge <?= $bc ?>"><?= ucfirst($vs) ?></span>
                                </td>
                                <td style="font-size:.82rem;color:var(--text-muted)"><?= date('M d, Y', strtotime($rec['created_at'])) ?></td>
                                <td>
                                    <a href="/ParentPal%20Maternal%20System/admin/view_record.php?id=<?= $rec['id'] ?>"
                                       class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-eye"></i> View & Verify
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
