<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['Midwife II']);

$db = getDB();
$userId = $_SESSION['user_id'];

// Fetch current user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Stats
$totalAssigned = $db->prepare("SELECT COUNT(DISTINCT mother_id) FROM vital_signs_records WHERE recorded_by = ?");
$totalAssigned->execute([$userId]);
$totalAssigned = $totalAssigned->fetchColumn();

$recordedToday = $db->prepare("SELECT COUNT(*) FROM vital_signs_records WHERE recorded_by = ? AND DATE(created_at) = CURDATE()");
$recordedToday->execute([$userId]);
$recordedToday = $recordedToday->fetchColumn();

$pendingAssessments = 0;

// Recent vital signs records
$stmt = $db->prepare("
    SELECT vsr.*, u.first_name, u.last_name
    FROM vital_signs_records vsr
    LEFT JOIN users u ON vsr.mother_id = u.id
    WHERE vsr.recorded_by = ?
    ORDER BY vsr.created_at DESC
    LIMIT 10
");
$stmt->execute([$userId]);
$recentRecords = $stmt->fetchAll();

renderHead('Midwife II Dashboard');
?>
<div class="dashboard-layout">
    <?php renderSidebar('Midwife II', 'dashboard'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Vital Signs Assessment Dashboard', $user); ?>
        <div class="page-content">

            <!-- Welcome Banner -->
            <div class="glass-card p-3 mb-3" style="background:linear-gradient(135deg,rgba(108,99,255,0.2),rgba(0,212,170,0.1));border-color:rgba(108,99,255,0.3);">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
                    <div>
                        <h2 style="font-size:1.4rem;margin-bottom:0.3rem;">
                            Welcome, <?= htmlspecialchars($user['first_name']) ?>! 👋
                        </h2>
                        <p style="color:var(--text-muted);font-size:0.9rem;">
                            Midwife II — Vital Signs Assessment. Monitor and record patient vitals efficiently.
                        </p>
                    </div>
                    <div style="font-size:3rem;">💓</div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card animate-slideUp delay-1">
                    <div class="stat-icon">👥</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $totalAssigned ?></div>
                        <div class="stat-label">Total Patients Assigned</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-2">
                    <div class="stat-icon teal">📊</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $recordedToday ?></div>
                        <div class="stat-label">Vital Signs Recorded Today</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-3">
                    <div class="stat-icon amber">⏳</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $pendingAssessments ?></div>
                        <div class="stat-label">Pending Assessments</div>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;align-items:start;">

                <!-- Recent Vital Signs Records -->
                <div class="card animate-slideUp">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                        <h3 style="font-size:1rem;display:flex;align-items:center;gap:0.5rem;">
                            <i class="fa-solid fa-heart-pulse" style="color:var(--secondary);"></i> Recent Vital Signs Records
                        </h3>
                        <span style="font-size:0.78rem;color:var(--text-muted);">Last 10 entries</span>
                    </div>
                    <?php if (empty($recentRecords)): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted);">
                        <div style="font-size:2.5rem;margin-bottom:0.75rem;">📋</div>
                        <p style="font-size:0.88rem;">No vital signs recorded yet.</p>
                    </div>
                    <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Blood Pressure</th>
                                    <th>Pulse Rate</th>
                                    <th>Temperature</th>
                                    <th>Resp. Rate</th>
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
                                    <td style="font-size:0.85rem;"><?= htmlspecialchars($rec['blood_pressure'] ?? '—') ?></td>
                                    <td style="font-size:0.85rem;"><?= htmlspecialchars($rec['pulse_rate'] ?? '—') ?> bpm</td>
                                    <td style="font-size:0.85rem;"><?= htmlspecialchars($rec['temperature'] ?? '—') ?> °C</td>
                                    <td style="font-size:0.85rem;"><?= htmlspecialchars($rec['respiratory_rate'] ?? '—') ?>/min</td>
                                    <td style="font-size:0.78rem;color:var(--text-muted);">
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
                        <a href="/ParentPal%20Maternal%20System/processes/process2.php" class="btn btn-primary">
                            <i class="fa-solid fa-heart-pulse"></i> Record Vital Signs
                        </a>
                        <a href="/ParentPal%20Maternal%20System/records/clinical_care.php" class="btn btn-ghost">
                            <i class="fa-solid fa-folder-open"></i> Clinical Care Records
                        </a>
                        <a href="/ParentPal%20Maternal%20System/profile/index.php" class="btn btn-ghost">
                            <i class="fa-solid fa-user-circle"></i> My Profile
                        </a>
                    </div>

                    <div style="margin-top:1.5rem;padding:1rem;background:rgba(0,212,170,0.08);border-radius:var(--radius-md);border:1px solid rgba(0,212,170,0.2);">
                        <div style="font-size:0.8rem;font-weight:600;color:var(--accent);margin-bottom:0.4rem;">
                            <i class="fa-solid fa-circle-info"></i> Reminder
                        </div>
                        <p style="font-size:0.78rem;color:var(--text-muted);line-height:1.6;">
                            Record vital signs for all assigned patients before end of shift. Ensure blood pressure, pulse, temperature, and respiratory rate are documented.
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<?php renderFooterScripts(); ?>
