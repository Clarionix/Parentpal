<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['ASW-THCBH']);

$db = getDB();
$userId = $_SESSION['user_id'];

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Stats
$totalUsers   = $db->query("SELECT COUNT(*) FROM users WHERE role != 'ASW-THCBH'")->fetchColumn();
$pendingPros  = $db->query("SELECT COUNT(*) FROM users WHERE status = 'pending' AND role IN ('Midwife II','Midwife III','Midwife','Medical Technologist')")->fetchColumn();
$pendingDocs  = $db->query("SELECT COUNT(*) FROM clinical_care_records WHERE verification_status = 'pending'")->fetchColumn();
$todayLogins  = $db->query("SELECT COUNT(*) FROM login_attempts WHERE DATE(attempted_at) = CURDATE() AND success = 1")->fetchColumn();

// Recent login attempts
$stmt = $db->prepare("SELECT la.*, u.first_name, u.last_name FROM login_attempts la LEFT JOIN users u ON la.user_id = u.id ORDER BY la.attempted_at DESC LIMIT 10");
$stmt->execute();
$loginAttempts = $stmt->fetchAll();

// Pending professionals
$stmt = $db->prepare("SELECT * FROM users WHERE status = 'pending' AND role IN ('Midwife II','Midwife III','Midwife','Medical Technologist') ORDER BY created_at DESC LIMIT 5");
$stmt->execute();
$pendingUsers = $stmt->fetchAll();

// Recent activity logs
$stmt = $db->prepare("SELECT al.*, u.first_name, u.last_name FROM admin_activity_logs al JOIN users u ON al.admin_id = u.id ORDER BY al.created_at DESC LIMIT 8");
$stmt->execute();
$activityLogs = $stmt->fetchAll();

renderHead('ASW-THCBH Dashboard');
?>
<div class="dashboard-layout">
    <?php renderSidebar('ASW-THCBH', 'dashboard'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Admin Dashboard', $user); ?>
        <div class="page-content">

            <!-- Welcome -->
            <div class="glass-card p-3 mb-3" style="background:linear-gradient(135deg,rgba(108,99,255,0.2),rgba(0,212,170,0.1));border-color:rgba(108,99,255,0.3);">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
                    <div>
                        <h2 style="font-size:1.4rem;margin-bottom:0.3rem;">
                            ASW-THCBH Admin Panel 🏥
                        </h2>
                        <p style="color:var(--text-muted);font-size:0.9rem;">
                            Manage verifications, monitor system activity, and oversee patient records.
                        </p>
                    </div>
                    <div style="font-size:3rem;">🛡️</div>
                </div>
            </div>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card animate-slideUp delay-1">
                    <div class="stat-icon">👥</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $totalUsers ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-2">
                    <div class="stat-icon amber">⏳</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $pendingPros ?></div>
                        <div class="stat-label">Pending Professionals</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-3">
                    <div class="stat-icon pink">📋</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $pendingDocs ?></div>
                        <div class="stat-label">Pending Document Verifications</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-4">
                    <div class="stat-icon teal">🔐</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= $todayLogins ?></div>
                        <div class="stat-label">Logins Today</div>
                    </div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">

                <!-- Pending Professional Verifications -->
                <div class="card animate-slideUp">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                        <h3 style="font-size:1rem;display:flex;align-items:center;gap:0.5rem;">
                            <i class="fa-solid fa-user-check" style="color:var(--warning);"></i> Pending Verifications
                        </h3>
                        <a href="/ParentPal%20Maternal%20System/admin/verify_professionals.php" class="btn btn-ghost btn-sm">View All</a>
                    </div>
                    <?php if (empty($pendingUsers)): ?>
                    <div style="text-align:center;padding:1.5rem;color:var(--text-muted);">
                        <div style="font-size:2rem;margin-bottom:0.5rem;">✅</div>
                        <p style="font-size:0.88rem;">No pending verifications</p>
                    </div>
                    <?php else: ?>
                    <?php foreach ($pendingUsers as $pu): ?>
                    <div style="display:flex;align-items:center;gap:0.875rem;padding:0.875rem 0;border-bottom:1px solid var(--glass-border);">
                        <div class="avatar" style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.85rem;color:#fff;flex-shrink:0;">
                            <?= strtoupper(substr($pu['first_name'],0,1).substr($pu['last_name'],0,1)) ?>
                        </div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-weight:600;font-size:0.9rem;"><?= htmlspecialchars($pu['first_name'].' '.$pu['last_name']) ?></div>
                            <div style="font-size:0.78rem;color:var(--text-muted);"><?= htmlspecialchars($pu['role']) ?></div>
                        </div>
                        <a href="/ParentPal%20Maternal%20System/admin/verify_professionals.php?id=<?= $pu['id'] ?>" class="btn btn-accent btn-sm">Review</a>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Recent Login Attempts -->
                <div class="card animate-slideUp delay-2">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                        <h3 style="font-size:1rem;display:flex;align-items:center;gap:0.5rem;">
                            <i class="fa-solid fa-shield-halved" style="color:var(--danger);"></i> Login Attempts
                        </h3>
                        <a href="/ParentPal%20Maternal%20System/admin/login_logs.php" class="btn btn-ghost btn-sm">View All</a>
                    </div>
                    <div style="overflow-x:auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>IP</th>
                                    <th>Status</th>
                                    <th>Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($loginAttempts as $la): ?>
                                <tr>
                                    <td style="font-size:0.82rem;"><?= $la['first_name'] ? htmlspecialchars($la['first_name'].' '.$la['last_name']) : htmlspecialchars($la['email_attempted']) ?></td>
                                    <td style="font-size:0.78rem;color:var(--text-muted);"><?= htmlspecialchars($la['ip_address']) ?></td>
                                    <td>
                                        <?php if ($la['success']): ?>
                                        <span class="badge badge-active">Success</span>
                                        <?php else: ?>
                                        <span class="badge badge-rejected">Failed</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size:0.78rem;color:var(--text-muted);"><?= date('M d, h:i A', strtotime($la['attempted_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Activity Logs -->
            <div class="card mt-3 animate-slideUp">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                    <h3 style="font-size:1rem;display:flex;align-items:center;gap:0.5rem;">
                        <i class="fa-solid fa-clipboard-list" style="color:var(--primary-light);"></i> Recent Admin Activity
                    </h3>
                    <a href="/ParentPal%20Maternal%20System/admin/activity_logs.php" class="btn btn-ghost btn-sm">View All</a>
                </div>
                <?php if (empty($activityLogs)): ?>
                <div style="text-align:center;padding:1.5rem;color:var(--text-muted);">
                    <p style="font-size:0.88rem;">No activity logged yet</p>
                </div>
                <?php else: ?>
                <div class="timeline">
                    <?php foreach ($activityLogs as $log): ?>
                    <div class="timeline-item">
                        <div class="timeline-dot"></div>
                        <div class="timeline-time"><?= date('M d, Y h:i A', strtotime($log['created_at'])) ?></div>
                        <div class="timeline-title"><?= htmlspecialchars($log['first_name'].' '.$log['last_name']) ?> — <?= htmlspecialchars($log['action']) ?></div>
                        <?php if ($log['details']): ?>
                        <div class="timeline-desc"><?= htmlspecialchars($log['details']) ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>
<?php renderFooterScripts(); ?>
