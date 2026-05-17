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
$filterSearch = trim($_GET['search'] ?? '');
$filterDateFrom = $_GET['date_from'] ?? '';
$filterDateTo = $_GET['date_to'] ?? '';

$where = [];
$params = [];

if ($filterSearch) {
    $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR al.action LIKE ? OR al.details LIKE ?)";
    $like = '%' . $filterSearch . '%';
    $params = array_merge($params, [$like, $like, $like, $like]);
}
if ($filterDateFrom) {
    $where[] = 'DATE(al.created_at) >= ?';
    $params[] = $filterDateFrom;
}
if ($filterDateTo) {
    $where[] = 'DATE(al.created_at) <= ?';
    $params[] = $filterDateTo;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Total count
$countStmt = $db->prepare("SELECT COUNT(*) FROM admin_activity_logs al JOIN users u ON al.admin_id = u.id $whereSQL");
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = max(1, ceil($totalRecords / $perPage));

// Fetch records
$stmt = $db->prepare("
    SELECT al.*, u.first_name, u.last_name, u.role
    FROM admin_activity_logs al
    JOIN users u ON al.admin_id = u.id
    $whereSQL
    ORDER BY al.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

// Summary stats
$totalActions = $db->query("SELECT COUNT(*) FROM admin_activity_logs")->fetchColumn();
$todayActions = $db->query("SELECT COUNT(*) FROM admin_activity_logs WHERE DATE(created_at) = CURDATE()")->fetchColumn();
$uniqueAdmins = $db->query("SELECT COUNT(DISTINCT admin_id) FROM admin_activity_logs")->fetchColumn();

renderHead('Admin Activity Logs');
?>
<div class="dashboard-layout">
    <?php renderSidebar('ASW-THCBH', 'activity_logs'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Admin Activity Logs', $admin); ?>
        <div class="page-content">

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card animate-slideUp delay-1">
                    <div class="stat-icon">📋</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= number_format($totalActions) ?></div>
                        <div class="stat-label">Total Actions Logged</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-2">
                    <div class="stat-icon teal">📅</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= number_format($todayActions) ?></div>
                        <div class="stat-label">Actions Today</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-3">
                    <div class="stat-icon pink">👤</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= number_format($uniqueAdmins) ?></div>
                        <div class="stat-label">Active Admins</div>
                    </div>
                </div>
            </div>

            <!-- Filters -->
            <div class="card animate-slideUp mb-3">
                <form method="GET" style="display:flex;gap:1rem;flex-wrap:wrap;align-items:flex-end;">
                    <div style="flex:2;min-width:200px;">
                        <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:0.4rem;color:var(--text-muted);">Search</label>
                        <div style="position:relative;">
                            <i class="fa-solid fa-magnifying-glass" style="position:absolute;left:0.75rem;top:50%;transform:translateY(-50%);color:var(--text-dim);font-size:0.82rem;"></i>
                            <input type="text" name="search" value="<?= htmlspecialchars($filterSearch) ?>"
                                placeholder="Search admin, action, details..."
                                style="width:100%;background:rgba(255,255,255,0.05);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:0.6rem 0.875rem 0.6rem 2.25rem;color:var(--text-primary);font-size:0.88rem;outline:none;">
                        </div>
                    </div>
                    <div style="flex:1;min-width:150px;">
                        <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:0.4rem;color:var(--text-muted);">Date From</label>
                        <input type="date" name="date_from" value="<?= htmlspecialchars($filterDateFrom) ?>"
                            style="width:100%;background:rgba(255,255,255,0.05);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:0.6rem 0.875rem;color:var(--text-primary);font-size:0.88rem;outline:none;">
                    </div>
                    <div style="flex:1;min-width:150px;">
                        <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:0.4rem;color:var(--text-muted);">Date To</label>
                        <input type="date" name="date_to" value="<?= htmlspecialchars($filterDateTo) ?>"
                            style="width:100%;background:rgba(255,255,255,0.05);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:0.6rem 0.875rem;color:var(--text-primary);font-size:0.88rem;outline:none;">
                    </div>
                    <div style="display:flex;gap:0.5rem;">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-filter"></i> Filter
                        </button>
                        <a href="activity_logs.php" class="btn btn-ghost btn-sm">
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Logs Table -->
            <div class="card animate-slideUp">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                    <h3 style="font-size:1rem;display:flex;align-items:center;gap:0.5rem;">
                        <i class="fa-solid fa-clipboard-list" style="color:var(--primary-light);"></i> Activity Log
                    </h3>
                    <span style="font-size:0.82rem;color:var(--text-muted);">
                        Showing <?= number_format(min($offset + 1, $totalRecords)) ?>–<?= number_format(min($offset + $perPage, $totalRecords)) ?> of <?= number_format($totalRecords) ?>
                    </span>
                </div>

                <?php if (empty($logs)): ?>
                <div style="text-align:center;padding:2.5rem;color:var(--text-muted);">
                    <div style="font-size:2.5rem;margin-bottom:0.75rem;">🔍</div>
                    <p style="font-size:0.88rem;">No activity logs match your filters.</p>
                </div>
                <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Admin</th>
                                <th>Action</th>
                                <th>Target</th>
                                <th>Details</th>
                                <th>IP Address</th>
                                <th>Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($logs as $i => $log): ?>
                            <tr>
                                <td style="font-size:0.8rem;color:var(--text-muted);"><?= $offset + $i + 1 ?></td>
                                <td>
                                    <div style="font-weight:600;font-size:0.88rem;"><?= htmlspecialchars($log['first_name'].' '.$log['last_name']) ?></div>
                                    <div style="font-size:0.75rem;color:var(--text-muted);"><?= htmlspecialchars($log['role']) ?></div>
                                </td>
                                <td>
                                    <span class="badge badge-active" style="font-size:0.75rem;"><?= htmlspecialchars($log['action']) ?></span>
                                </td>
                                <td style="font-size:0.82rem;">
                                    <?php if ($log['target_type']): ?>
                                    <span style="color:var(--text-muted);"><?= htmlspecialchars(ucfirst($log['target_type'])) ?></span>
                                    <?php if ($log['target_id']): ?>
                                    <span style="color:var(--text-dim);"> #<?= htmlspecialchars($log['target_id']) ?></span>
                                    <?php endif; ?>
                                    <?php else: ?>
                                    <span style="color:var(--text-muted);">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:0.82rem;color:var(--text-muted);max-width:220px;">
                                    <?php if ($log['details']): ?>
                                    <span title="<?= htmlspecialchars($log['details']) ?>">
                                        <?= htmlspecialchars(mb_strimwidth($log['details'], 0, 60, '…')) ?>
                                    </span>
                                    <?php else: ?>
                                    —
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:0.82rem;font-family:monospace;"><?= htmlspecialchars($log['ip_address'] ?? '—') ?></td>
                                <td style="font-size:0.82rem;color:var(--text-muted);"><?= date('M d, Y h:i A', strtotime($log['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div style="display:flex;align-items:center;justify-content:center;gap:0.5rem;margin-top:1.5rem;flex-wrap:wrap;">
                    <?php
                    $queryBase = http_build_query(array_filter(['search' => $filterSearch, 'date_from' => $filterDateFrom, 'date_to' => $filterDateTo]));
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
