<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['Midwife III']);

$db = getDB();
$userId = $_SESSION['user_id'];

// Fetch current user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Stats
$examsCompleted = $db->prepare("SELECT COUNT(*) FROM maternal_examination_records WHERE recorded_by = ?");
$examsCompleted->execute([$userId]);
$examsCompleted = $examsCompleted->fetchColumn();

$pendingExams = 0;

// Pending client requests count
$pendingReqStmt = $db->prepare("SELECT COUNT(*) FROM professional_assignments WHERE professional_id = ? AND status = 'pending'");
$pendingReqStmt->execute([$userId]);
$pendingRequests = $pendingReqStmt->fetchColumn();

$todayExams = $db->prepare("SELECT COUNT(*) FROM maternal_examination_records WHERE recorded_by = ? AND DATE(created_at) = CURDATE()");
$todayExams->execute([$userId]);
$todayExams = $todayExams->fetchColumn();

// Recent maternal examination records
$stmt = $db->prepare("
    SELECT mer.*, u.first_name, u.last_name
    FROM maternal_examination_records mer
    LEFT JOIN users u ON mer.mother_id = u.id
    WHERE mer.recorded_by = ?
    ORDER BY mer.created_at DESC
    LIMIT 10
");
$stmt->execute([$userId]);
$recentRecords = $stmt->fetchAll();

renderHead('Midwife III Dashboard');
?>
<div class="dashboard-layout">
    <?php renderSidebar('Midwife III', 'dashboard'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Maternal Clinical Examination Dashboard', $user); ?>
        <div class="page-content">

            <!-- Welcome Banner -->
            <div class="glass-card p-3 mb-3" style="background:linear-gradient(135deg,rgba(255,107,157,0.2),rgba(108,99,255,0.1));border-color:rgba(255,107,157,0.3);">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
                    <div>
                        <h2 style="font-size:1.4rem;margin-bottom:0.3rem;">
                            Welcome, <?= htmlspecialchars($user['first_name']) ?>! 👋
                        </h2>
                        <p style="color:var(--text-muted);font-size:0.9rem;">
                            Midwife III — Maternal Clinical Examination. Conduct and document maternal assessments.
                        </p>
                    </div>
                    <div style="font-size:3rem;">🩺</div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card animate-slideUp delay-1">
                    <div class="stat-icon pink">📋</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $examsCompleted ?></div>
                        <div class="stat-label">Maternal Exams Completed</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-2">
                    <div class="stat-icon amber">⏳</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $pendingExams ?></div>
                        <div class="stat-label">Pending Examinations</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-3">
                    <div class="stat-icon teal">📅</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $todayExams ?></div>
                        <div class="stat-label">Exams Done Today</div>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;align-items:start;">

                <!-- Recent Maternal Examination Records -->
                <div class="card animate-slideUp">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                        <h3 style="font-size:1rem;display:flex;align-items:center;gap:0.5rem;">
                            <i class="fa-solid fa-stethoscope" style="color:var(--secondary);"></i> Recent Maternal Examination Records
                        </h3>
                        <span style="font-size:0.78rem;color:var(--text-muted);">Last 10 entries</span>
                    </div>
                    <?php if (empty($recentRecords)): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted);">
                        <div style="font-size:2.5rem;margin-bottom:0.75rem;">🩺</div>
                        <p style="font-size:0.88rem;">No examination records found.</p>
                    </div>
                    <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>AOG</th>
                                    <th>Obstetric History</th>
                                    <th>Midwife</th>
                                    <th>Bed No.</th>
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
                                    <td style="font-size:0.85rem;"><?= htmlspecialchars($rec['aog'] ?? '—') ?></td>
                                    <td style="font-size:0.85rem;"><?= htmlspecialchars($rec['obstetric_history'] ?? '—') ?></td>
                                    <td style="font-size:0.85rem;"><?= htmlspecialchars($rec['admitting_midwife'] ?? '—') ?></td>
                                    <td style="font-size:0.85rem;"><?= htmlspecialchars($rec['bed_no'] ?? '—') ?></td>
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
                        <a href="/ParentPal%20Maternal%20System/processes/process3.php" class="btn btn-primary">
                            <i class="fa-solid fa-stethoscope"></i> Start Maternal Exam
                        </a>
                        <a href="/ParentPal%20Maternal%20System/records/vital_signs.php" class="btn btn-ghost">
                            <i class="fa-solid fa-heart-pulse"></i> Patient Vital Signs
                        </a>
                        <a href="/ParentPal%20Maternal%20System/profile/index.php" class="btn btn-ghost">
                            <i class="fa-solid fa-user-circle"></i> My Profile
                        </a>
                    </div>

                    <div style="margin-top:1.5rem;padding:1rem;background:rgba(255,107,157,0.08);border-radius:var(--radius-md);border:1px solid rgba(255,107,157,0.2);">
                        <div style="font-size:0.8rem;font-weight:600;color:var(--secondary);margin-bottom:0.4rem;">
                            <i class="fa-solid fa-circle-info"></i> Clinical Note
                        </div>
                        <p style="font-size:0.78rem;color:var(--text-muted);line-height:1.6;">
                            Document fundal height, fetal heart rate, presentation, and age of gestation for each maternal examination. Accurate records support safe delivery planning.
                        </p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
<?php renderFooterScripts(); ?>
