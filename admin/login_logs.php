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

// Pagination
$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

// Filters
$filterStatus = $_GET['status'] ?? '';
$filterDateFrom = $_GET['date_from'] ?? '';
$filterDateTo = $_GET['date_to'] ?? '';

$where = [];
$params = [];

if ($filterStatus === 'success') {
    $where[] = 'la.success = 1';
} elseif ($filterStatus === 'failed') {
    $where[] = 'la.success = 0';
}
if ($filterDateFrom) {
    $where[] = 'DATE(la.attempted_at) >= ?';
    $params[] = $filterDateFrom;
}
if ($filterDateTo) {
    $where[] = 'DATE(la.attempted_at) <= ?';
    $params[] = $filterDateTo;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Total count
$countStmt = $db->prepare("SELECT COUNT(*) FROM login_attempts la $whereSQL");
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = max(1, ceil($totalRecords / $perPage));

// Fetch records
$stmt = $db->prepare("
    SELECT la.*, u.first_name, u.last_name, u.role
    FROM login_attempts la
    LEFT JOIN users u ON la.user_id = u.id
    $whereSQL
    ORDER BY la.attempted_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Summary stats
$totalSuccess = $db->query("SELECT COUNT(*) FROM login_attempts WHERE success = 1")->fetchColumn();
$totalFailed  = $db->query("SELECT COUNT(*) FROM login_attempts WHERE success = 0")->fetchColumn();
$todayAttempts = $db->query("SELECT COUNT(*) FROM login_attempts WHERE DATE(attempted_at) = CURDATE()")->fetchColumn();

renderHead('Login Attempt Logs');
?>
<div class="dashboard-layout">
    <?php renderSidebar('ASW-THCBH', 'login_logs'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Login Attempt Logs', $admin); ?>
        <div class="page-content">

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card animate-slideUp delay-1">
                    <div class="stat-icon">📋</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= number_format($totalRecords) ?></div>
                        <div class="stat-label">Total Login Attempts</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-2">
                    <div class="stat-icon teal">✅</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= number_format($totalSuccess) ?></div>
                        <div class="stat-label">Successful Logins</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-3">
                    <div class="stat-icon pink">❌</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= number_format($totalFailed) ?></div>
                        <div class="stat-label">Failed Attempts</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-4">
                    <div class="stat-icon amber">📅</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= number_format($todayAttempts) ?></div>
                        <div class="stat-label">Attempts Today</div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card animate-slideUp mb-3">
                <form method="GET" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
                    <div style="flex:1;min-width:160px;">
                        <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:0.4rem;color:var(--text-muted);">Status</label>
                        <select name="status" style="width:100%;background:rgba(255,255,255,0.05);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:0.6rem 0.875rem;color:var(--text-primary);font-size:0.88rem;outline:none;">
                            <option value="" <?= $filterStatus === '' ? 'selected' : '' ?>>All</option>
                            <option value="success" <?= $filterStatus === 'success' ? 'selected' : '' ?>>Success</option>
                            <option value="failed" <?= $filterStatus === 'failed' ? 'selected' : '' ?>>Failed</option>
                        </select>
                    </div>
                    <div style="flex:1;min-width:160px;">
                        <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:0.4rem;color:var(--text-muted);">Date From</label>
                        <input type="date" name="date_from" value="<?= htmlspecialchars($filterDateFrom) ?>"
                            style="width:100%;background:rgba(255,255,255,0.05);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:0.6rem 0.875rem;color:var(--text-primary);font-size:0.88rem;outline:none;">
                    </div>
                    <div style="flex:1;min-width:160px;">
                        <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:0.4rem;color:var(--text-muted);">Date To</label>
                        <input type="date" name="date_to" value="<?= htmlspecialchars($filterDateTo) ?>"
                            style="width:100%;background:rgba(255,255,255,0.05);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:0.6rem 0.875rem;color:var(--text-primary);font-size:0.88rem;outline:none;">
                    </div>
                    <div style="display:flex;gap:0.5rem;">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-filter"></i> Filter
                        </button>
                        <a href="login_logs.php" class="btn btn-ghost btn-sm">
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Logs Table -->
            <div class="card animate-slideUp">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                    <h3 style="font-size:1rem;display:flex;align-items:center;gap:0.5rem;">
                        <i class="fa-solid fa-shield-halved" style="color:var(--danger);"></i> Login Attempts
                    </h3>
                    <span style="font-size:0.82rem;color:var(--text-muted);">
                        Showing <?= number_format(min($offset + 1, $totalRecords)) ?>–<?= number_format(min($offset + $perPage, $totalRecords)) ?> of <?= number_format($totalRecords) ?>
                    </span>
                </div>

                <?php if (empty($logs)): ?>
                <div style="text-align:center;padding:2.5rem;color:var(--text-muted);">
                    <div style="font-size:2.5rem;margin-bottom:0.75rem;">🔍</div>
                    <p style="font-size:0.88rem;">No login attempts match your filters.</p>
                </div>
                <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Email / User</th>
                                <th>Role</th>
                                <th>IP Address</th>
                                <th>Status</th>
                                <th>Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $i => $log): ?>
                            <tr>
                                <td style="font-size:0.8rem;color:var(--text-muted);"><?= $offset + $i + 1 ?></td>
                                <td>
                                    <?php if ($log['first_name']): ?>
                                    <div style="font-weight:600;font-size:0.88rem;"><?= htmlspecialchars($log['first_name'].' '.$log['last_name']) ?></div>
                                    <div style="font-size:0.78rem;color:var(--text-muted);"><?= htmlspecialchars($log['email_attempted']) ?></div>
                                    <?php else: ?>
                                    <div style="font-size:0.88rem;"><?= htmlspecialchars($log['email_attempted']) ?></div>
                                    <div style="font-size:0.78rem;color:var(--text-muted);">Unknown user</div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:0.82rem;">
                                    <?php if ($log['role']): ?>
                                    <span class="badge badge-active" style="font-size:0.72rem;"><?= htmlspecialchars($log['role']) ?></span>
                                    <?php else: ?>
                                    <span style="color:var(--text-muted);">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:0.85rem;font-family:monospace;"><?= htmlspecialchars($log['ip_address']) ?></td>
                                <td>
                                    <?php if ($log['success']): ?>
                                    <span class="badge badge-active"><i class="fa-solid fa-check" style="font-size:0.7rem;"></i> Success</span>
                                    <?php else: ?>
                                    <span class="badge badge-rejected"><i class="fa-solid fa-xmark" style="font-size:0.7rem;"></i> Failed</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:0.82rem;color:var(--text-muted);"><?= date('M d, Y h:i:s A', strtotime($log['attempted_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div style="display:flex;align-items:center;justify-content:center;gap:0.5rem;margin-top:1.5rem;flex-wrap:wrap;">
                    <?php
                    $queryBase = http_build_query(array_filter(['status' => $filterStatus, 'date_from' => $filterDateFrom, 'date_to' => $filterDateTo]));
                    $queryBase = $queryBase ? '&' . $queryBase : '';
                    ?>
                    <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 . $queryBase ?>" class="btn btn-ghost btn-sm">
                        <i class="fa-solid fa-chevron-left"></i> Prev
                    </a>
                    <?php endif; ?>
                    <?php
                    $start = max(1, $page - 2);
                    $end = min($totalPages, $page + 2);
                    for ($p = $start; $p <= $end; $p++):
                    ?>
                    <a href="?page=<?= $p . $queryBase ?>" class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-ghost' ?>">
                        <?= $p ?>
                    </a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 . $queryBase ?>" class="btn btn-ghost btn-sm">
                        Next <i class="fa-solid fa-chevron-right"></i>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>
<?php renderFooterScripts(); ?>
