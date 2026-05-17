<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['Midwife']);

$db = getDB();
$userId = $_SESSION['user_id'];

// Fetch current user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Stats
$examsCompleted = $db->prepare("SELECT COUNT(*) FROM newborn_physical_examination WHERE recorded_by = ?");
$examsCompleted->execute([$userId]);
$examsCompleted = $examsCompleted->fetchColumn();

$pendingExams = $db->prepare("
    SELECT COUNT(*) FROM newborns nb
    LEFT JOIN newborn_physical_examination npe ON nb.id = npe.newborn_id AND npe.recorded_by = ?
    WHERE npe.id IS NULL
");
$pendingExams->execute([$userId]);
$pendingExams = $pendingExams->fetchColumn();

$todayExams = $db->prepare("SELECT COUNT(*) FROM newborn_physical_examination WHERE recorded_by = ? AND DATE(created_at) = CURDATE()");
$todayExams->execute([$userId]);
$todayExams = $todayExams->fetchColumn();

// Recent newborn physical examination records
$stmt = $db->prepare("
    SELECT npe.*, nb.first_name AS nb_first, nb.last_name AS nb_last,
           u.first_name AS mother_first, u.last_name AS mother_last
    FROM newborn_physical_examination npe
    LEFT JOIN newborns nb ON npe.newborn_id = nb.id
    LEFT JOIN users u ON nb.mother_id = u.id
    WHERE npe.recorded_by = ?
    ORDER BY npe.created_at DESC
    LIMIT 10
");
$stmt->execute([$userId]);
$recentRecords = $stmt->fetchAll();

renderHead('Midwife Dashboard');
?>
<div class="dashboard-layout">
    <?php renderSidebar('Midwife', 'dashboard'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Newborn Physical Examination Dashboard', $user); ?>
        <div class="page-content">

            <!-- Welcome Banner -->
            <div class="glass-card p-3 mb-3" style="background:linear-gradient(135deg,rgba(0,212,170,0.2),rgba(108,99,255,0.1));border-color:rgba(0,212,170,0.3);">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
                    <div>
                        <h2 style="font-size:1.4rem;margin-bottom:0.3rem;">
                            Welcome, <?= htmlspecialchars($user['first_name']) ?>! 👋
                        </h2>
                        <p style="color:var(--text-muted);font-size:0.9rem;">
                            Midwife — Newborn Physical Examination. Assess and document newborn health status.
                        </p>
                    </div>
                    <div style="font-size:3rem;">👶</div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card animate-slideUp delay-1">
                    <div class="stat-icon teal">👶</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $examsCompleted ?></div>
                        <div class="stat-label">Newborn Exams Completed</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-2">
                    <div class="stat-icon amber">⏳</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $pendingExams ?></div>
                        <div class="stat-label">Pending Exams</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-3">
                    <div class="stat-icon pink">📅</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $todayExams ?></div>
                        <div class="stat-label">Exams Done Today</div>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;align-items:start;">

                <!-- Recent Newborn Physical Examination Records -->
                <div class="card animate-slideUp">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                        <h3 style="font-size:1rem;display:flex;align-items:center;gap:0.5rem;">
                            <i class="fa-solid fa-baby" style="color:var(--accent);"></i> Recent Newborn Physical Examinations
                        </h3>
                        <span style="font-size:0.78rem;color:var(--text-muted);">Last 10 entries</span>
                    </div>
                    <?php if (empty($recentRecords)): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted);">
                        <div style="font-size:2.5rem;margin-bottom:0.75rem;">👶</div>
                        <p style="font-size:0.88rem;">No newborn examination records found.</p>
                    </div>
                    <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Newborn</th>
                                    <th>Mother</th>
                                    <th>Birth Weight</th>
                                    <th>APGAR 1min</th>
                                    <th>APGAR 5min</th>
                                    <th>Recorded At</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentRecords as $rec): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:600;font-size:0.88rem;">
                                            <?= htmlspecialchars(($rec['nb_first'] ?? '') . ' ' . ($rec['nb_last'] ?? '')) ?>
                                        </div>
                                    </td>
                                    <td style="font-size:0.85rem;color:var(--text-muted);">
                                        <?= htmlspecialchars(($rec['mother_first'] ?? '') . ' ' . ($rec['mother_last'] ?? '')) ?>
                                    </td>
                                    <td style="font-size:0.85rem;"><?= $rec['weight'] ? htmlspecialchars($rec['weight']) . ' kg' : '—' ?></td>
                                    <td style="font-size:0.85rem;">
                                        <?php $apgar = $rec['apgar_1min'] ?? null; ?>
                                        <?php if ($apgar !== null): ?>
                                            <span class="badge <?= $apgar >= 7 ? 'badge-active' : ($apgar >= 4 ? 'badge-pending' : 'badge-rejected') ?>">
                                                <?= htmlspecialchars($apgar) ?>
                                            </span>
                                        <?php else: ?>
                                            <span style="color:var(--text-muted);">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:0.85rem;"><?= $rec['apgar_5min'] ?? '—' ?></td>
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
                        <a href="/ParentPal%20Maternal%20System/processes/process4.php" class="btn btn-primary">
                            <i class="fa-solid fa-baby"></i> Start Newborn Exam
                        </a>
                        <a href="/ParentPal%20Maternal%20System/records/vital_signs.php" class="btn btn-ghost">
                            <i class="fa-solid fa-heart-pulse"></i> Patient Vital Signs
                        </a>
                        <a href="/ParentPal%20Maternal%20System/profile/index.php" class="btn btn-ghost">
                            <i class="fa-solid fa-user-circle"></i> My Profile
                        </a>
                    </div>

                    <div style="margin-top:1.5rem;padding:1rem;background:rgba(0,212,170,0.08);border-radius:var(--radius-md);border:1px solid rgba(0,212,170,0.2);">
                        <div style="font-size:0.8rem;font-weight:600;color:var(--accent);margin-bottom:0.4rem;">
                            <i class="fa-solid fa-circle-info"></i> Clinical Note
                        </div>
                        <p style="font-size:0.78rem;color:var(--text-muted);line-height:1.6;">
                            Record birth weight, APGAR score, and general condition for each newborn. Early assessment is critical for identifying complications.
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<?php renderFooterScripts(); ?>
