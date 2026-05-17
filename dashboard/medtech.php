<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['Medical Technologist']);

$db = getDB();
$userId = $_SESSION['user_id'];

// Fetch current user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Stats
$labResultsTotal = $db->prepare("SELECT COUNT(*) FROM lab_results WHERE recorded_by = ?");
$labResultsTotal->execute([$userId]);
$labResultsTotal = $labResultsTotal->fetchColumn();

$testsToday = $db->prepare("SELECT COUNT(*) FROM lab_results WHERE recorded_by = ? AND DATE(created_at) = CURDATE()");
$testsToday->execute([$userId]);
$testsToday = $testsToday->fetchColumn();

$pendingTests = 0;

// Recent lab results — results_data is JSON, decode for display
$stmt = $db->prepare("
    SELECT lr.*, u.first_name, u.last_name
    FROM lab_results lr
    LEFT JOIN users u ON lr.mother_id = u.id
    WHERE lr.recorded_by = ?
    ORDER BY lr.created_at DESC
    LIMIT 10
");
$stmt->execute([$userId]);
$recentRecords = $stmt->fetchAll();

renderHead('Medical Technologist Dashboard');
?>
<div class="dashboard-layout">
    <?php renderSidebar('Medical Technologist', 'dashboard'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Gross Examination Dashboard', $user); ?>
        <div class="page-content">

            <!-- Welcome Banner -->
            <div class="glass-card p-3 mb-3" style="background:linear-gradient(135deg,rgba(108,99,255,0.2),rgba(255,107,157,0.1));border-color:rgba(108,99,255,0.3);">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
                    <div>
                        <h2 style="font-size:1.4rem;margin-bottom:0.3rem;">
                            Welcome, <?= htmlspecialchars($user['first_name']) ?>! 👋
                        </h2>
                        <p style="color:var(--text-muted);font-size:0.9rem;">
                            Medical Technologist — Gross Examination. Record and manage laboratory results.
                        </p>
                    </div>
                    <div style="font-size:3rem;">🔬</div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card animate-slideUp delay-1">
                    <div class="stat-icon">🧪</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $labResultsTotal ?></div>
                        <div class="stat-label">Lab Results Recorded</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-2">
                    <div class="stat-icon teal">📅</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $testsToday ?></div>
                        <div class="stat-label">Tests Recorded Today</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-3">
                    <div class="stat-icon amber">⏳</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $pendingTests ?></div>
                        <div class="stat-label">Pending Tests</div>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;align-items:start;">

                <!-- Recent Lab Results -->
                <div class="card animate-slideUp">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                        <h3 style="font-size:1rem;display:flex;align-items:center;gap:0.5rem;">
                            <i class="fa-solid fa-flask" style="color:var(--primary-light);"></i> Recent Lab Results
                        </h3>
                        <span style="font-size:0.78rem;color:var(--text-muted);">Last 10 entries</span>
                    </div>
                    <?php if (empty($recentRecords)): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted);">
                        <div style="font-size:2.5rem;margin-bottom:0.75rem;">🔬</div>
                        <p style="font-size:0.88rem;">No lab results recorded yet.</p>
                    </div>
                    <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Test Type</th>
                                    <th>Result</th>
                                    <th>Reference Range</th>
                                    <th>Status</th>
                                    <th>Recorded At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentRecords as $rec): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:600;font-size:0.88rem;">
                                            <?= htmlspecialchars(($rec['first_name'] ?? '') . ' ' . ($rec['last_name'] ?? '')) ?>
                                        </div>
                                    </td>
                                    <td style="font-size:0.85rem;"><?= htmlspecialchars($rec['test_type'] ?? '—') ?></td>
                                    <td style="font-size:0.85rem;font-weight:600;"><?php
                                        $rd = json_decode($rec['results_data'] ?? '{}', true);
                                        echo htmlspecialchars($rd['value'] ?? '—');
                                    ?></td>
                                    <td style="font-size:0.82rem;color:var(--text-muted);"><?= htmlspecialchars($rd['reference_range'] ?? '—') ?></td>
                                    <td>
                                        <?php
                                        $interp = $rec['interpretation'] ?? '';
                                        $badgeClass = match(strtolower($interp)) {
                                            'normal'       => 'badge-active',
                                            'abnormal'     => 'badge-rejected',
                                            'borderline'   => 'badge-pending',
                                            'reactive'     => 'badge-rejected',
                                            'non-reactive' => 'badge-active',
                                            default        => 'badge-pending'
                                        };
                                        ?>
                                        <?php if ($interp): ?>
                                        <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars(ucfirst($interp)) ?></span>
                                        <?php else: ?>
                                        <span style="color:var(--text-muted);">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:0.82rem;color:var(--text-muted);">
                                        <?= isset($rec['created_at']) ? date('M d, Y h:i A', strtotime($rec['created_at'])) : '—' ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions -->
                <div class="card animate-slideUp delay-2">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:0.5rem;">
                        <i class="fa-solid fa-bolt" style="color:var(--primary-light);"></i> Quick Actions
                    </h3>
                    <div style="display:flex;flex-direction:column;gap:0.75rem;">
                        <a href="/ParentPal%20Maternal%20System/processes/process5.php" class="btn btn-primary">
                            <i class="fa-solid fa-microscope"></i> Record Lab Results
                        </a>
                        <a href="/ParentPal%20Maternal%20System/records/vital_signs.php" class="btn btn-ghost">
                            <i class="fa-solid fa-heart-pulse"></i> Vital Signs Records
                        </a>
                        <a href="/ParentPal%20Maternal%20System/records/newborn_physical.php" class="btn btn-ghost">
                            <i class="fa-solid fa-baby"></i> Newborn Physical Records
                        </a>
                        <a href="/ParentPal%20Maternal%20System/profile/index.php" class="btn btn-ghost">
                            <i class="fa-solid fa-user-circle"></i> My Profile
                        </a>
                    </div>

                    <div style="margin-top:1.5rem;padding:1rem;background:rgba(108,99,255,0.08);border-radius:var(--radius-md);border:1px solid rgba(108,99,255,0.2);">
                        <div style="font-size:0.8rem;font-weight:600;color:var(--primary-light);margin-bottom:0.4rem;">
                            <i class="fa-solid fa-circle-info"></i> Lab Note
                        </div>
                        <p style="font-size:0.78rem;color:var(--text-muted);line-height:1.6;">
                            Ensure all gross examination results are recorded with reference ranges and result status. Flag abnormal results for immediate clinical review.
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<?php renderFooterScripts(); ?>
