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

$message = '';
$messageType = '';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validateCSRF($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token. Please try again.';
        $messageType = 'error';
    } else {
        $action   = $_POST['action'] ?? '';
        $targetId = (int)($_POST['id'] ?? 0);

        if ($targetId > 0 && $targetId !== $adminId) {
            if ($action === 'suspend') {
                $stmt = $db->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
                $stmt->execute([$targetId]);
                logAdminActivity($adminId, 'Suspended User', 'user', $targetId, 'User account suspended.');
                $message = 'User account has been suspended.';
                $messageType = 'error';
            } elseif ($action === 'activate') {
                $stmt = $db->prepare("UPDATE users SET status = 'active' WHERE id = ?");
                $stmt->execute([$targetId]);
                logAdminActivity($adminId, 'Activated User', 'user', $targetId, 'User account activated.');
                $message = 'User account has been activated.';
                $messageType = 'success';
            }
        } else {
            $message = 'Cannot modify your own account or invalid user.';
            $messageType = 'error';
        }
    }
}

// Pagination
$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

// Filters
$filterSearch = trim($_GET['search'] ?? '');
$filterRole   = $_GET['role'] ?? '';
$filterStatus = $_GET['status'] ?? '';

$where = ['u.role != ?'];
$params = ['ASW-THCBH'];

if ($filterSearch) {
    $where[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $like = '%' . $filterSearch . '%';
    $params = array_merge($params, [$like, $like, $like]);
}
if ($filterRole) {
    $where[] = 'u.role = ?';
    $params[] = $filterRole;
}
if ($filterStatus) {
    $where[] = 'u.status = ?';
    $params[] = $filterStatus;
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

// Total count
$countStmt = $db->prepare("SELECT COUNT(*) FROM users u $whereSQL");
$countStmt->execute($params);
$totalRecords = $countStmt->fetchColumn();
$totalPages = max(1, ceil($totalRecords / $perPage));

// Fetch users
$stmt = $db->prepare("
    SELECT u.*
    FROM users u
    $whereSQL
    ORDER BY u.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$users = $stmt->fetchAll();

// Summary stats
$totalUsers    = $db->query("SELECT COUNT(*) FROM users WHERE role != 'ASW-THCBH'")->fetchColumn();
$activeUsers   = $db->query("SELECT COUNT(*) FROM users WHERE status = 'active' AND role != 'ASW-THCBH'")->fetchColumn();
$pendingUsers  = $db->query("SELECT COUNT(*) FROM users WHERE status = 'pending'")->fetchColumn();
$suspendedUsers = $db->query("SELECT COUNT(*) FROM users WHERE status = 'suspended'")->fetchColumn();

$csrf = generateCSRF();

// Role badge colors
function roleBadgeStyle($role) {
    return match($role) {
        'Mother'               => 'background:rgba(255,107,157,0.15);color:#FF6B9D;border:1px solid rgba(255,107,157,0.3);',
        'Midwife II'           => 'background:rgba(108,99,255,0.15);color:#8B85FF;border:1px solid rgba(108,99,255,0.3);',
        'Midwife III'          => 'background:rgba(108,99,255,0.2);color:#6C63FF;border:1px solid rgba(108,99,255,0.4);',
        'Midwife'              => 'background:rgba(108,99,255,0.1);color:#9B94FF;border:1px solid rgba(108,99,255,0.25);',
        'Medical Technologist' => 'background:rgba(0,212,170,0.15);color:#00D4AA;border:1px solid rgba(0,212,170,0.3);',
        'Newborn'              => 'background:rgba(255,179,71,0.15);color:#FFB347;border:1px solid rgba(255,179,71,0.3);',
        default                => 'background:rgba(255,255,255,0.08);color:var(--text-muted);border:1px solid var(--glass-border);',
    };
}

function statusBadgeClass($status) {
    return match($status) {
        'active'    => 'badge-active',
        'pending'   => 'badge-pending',
        'rejected'  => 'badge-rejected',
        'suspended' => 'badge-rejected',
        default     => 'badge-pending',
    };
}

renderHead('User Management');
?>
<div class="dashboard-layout">
    <?php renderSidebar('ASW-THCBH', 'users'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('User Management', $admin); ?>
        <div class="page-content">

            <?php if ($message): ?>
            <div class="glass-card mb-3" style="padding:1rem 1.25rem;border-color:<?= $messageType === 'success' ? 'rgba(0,212,170,0.4)' : 'rgba(255,77,77,0.4)' ?>;background:<?= $messageType === 'success' ? 'rgba(0,212,170,0.1)' : 'rgba(255,77,77,0.1)' ?>;">
                <div style="display:flex;align-items:center;gap:0.75rem;">
                    <i class="fa-solid <?= $messageType === 'success' ? 'fa-circle-check' : 'fa-circle-xmark' ?>" style="color:<?= $messageType === 'success' ? 'var(--accent)' : 'var(--danger)' ?>;font-size:1.1rem;"></i>
                    <span style="font-size:0.9rem;"><?= htmlspecialchars($message) ?></span>
                </div>
            </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="stats-grid">
                <div class="stat-card animate-slideUp delay-1">
                    <div class="stat-icon">👥</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= number_format($totalUsers) ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-2">
                    <div class="stat-icon teal">✅</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= number_format($activeUsers) ?></div>
                        <div class="stat-label">Active Users</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-3">
                    <div class="stat-icon amber">⏳</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= number_format($pendingUsers) ?></div>
                        <div class="stat-label">Pending Verification</div>
                    </div>
                </div>
                <div class="stat-card animate-slideUp delay-4">
                    <div class="stat-icon pink">🚫</div>
                    <div class="stat-body">
                        <div class="stat-value"><?= number_format($suspendedUsers) ?></div>
                        <div class="stat-label">Suspended</div>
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
                                placeholder="Search by name or email..."
                                style="width:100%;background:rgba(255,255,255,0.05);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:0.6rem 0.875rem 0.6rem 2.25rem;color:var(--text-primary);font-size:0.88rem;outline:none;">
                        </div>
                    </div>
                    <div style="flex:1;min-width:160px;">
                        <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:0.4rem;color:var(--text-muted);">Role</label>
                        <select name="role" style="width:100%;background:rgba(255,255,255,0.05);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:0.6rem 0.875rem;color:var(--text-primary);font-size:0.88rem;outline:none;">
                            <option value="" <?= $filterRole === '' ? 'selected' : '' ?>>All Roles</option>
                            <?php foreach (ROLES as $r): if ($r === 'ASW-THCBH') continue; ?>
                            <option value="<?= htmlspecialchars($r) ?>" <?= $filterRole === $r ? 'selected' : '' ?>><?= htmlspecialchars($r) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="flex:1;min-width:140px;">
                        <label style="font-size:0.8rem;font-weight:600;display:block;margin-bottom:0.4rem;color:var(--text-muted);">Status</label>
                        <select name="status" style="width:100%;background:rgba(255,255,255,0.05);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:0.6rem 0.875rem;color:var(--text-primary);font-size:0.88rem;outline:none;">
                            <option value="" <?= $filterStatus === '' ? 'selected' : '' ?>>All Statuses</option>
                            <option value="active"    <?= $filterStatus === 'active'    ? 'selected' : '' ?>>Active</option>
                            <option value="pending"   <?= $filterStatus === 'pending'   ? 'selected' : '' ?>>Pending</option>
                            <option value="rejected"  <?= $filterStatus === 'rejected'  ? 'selected' : '' ?>>Rejected</option>
                            <option value="suspended" <?= $filterStatus === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                        </select>
                    </div>
                    <div style="display:flex;gap:0.5rem;">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-filter"></i> Filter
                        </button>
                        <a href="users.php" class="btn btn-ghost btn-sm">
                            <i class="fa-solid fa-rotate-left"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Users Table -->
            <div class="card animate-slideUp">
                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;">
                    <h3 style="font-size:1rem;display:flex;align-items:center;gap:0.5rem;">
                        <i class="fa-solid fa-users" style="color:var(--primary-light);"></i> All Users
                    </h3>
                    <span style="font-size:0.82rem;color:var(--text-muted);">
                        Showing <?= number_format(min($offset + 1, $totalRecords)) ?>–<?= number_format(min($offset + $perPage, $totalRecords)) ?> of <?= number_format($totalRecords) ?>
                    </span>
                </div>

                <?php if (empty($users)): ?>
                <div style="text-align:center;padding:2.5rem;color:var(--text-muted);">
                    <div style="font-size:2.5rem;margin-bottom:0.75rem;">🔍</div>
                    <p style="font-size:0.88rem;">No users match your search criteria.</p>
                </div>
                <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:0.75rem;">
                                        <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:0.8rem;color:#fff;flex-shrink:0;">
                                            <?= strtoupper(substr($u['first_name'],0,1).substr($u['last_name'],0,1)) ?>
                                        </div>
                                        <div>
                                            <div style="font-weight:600;font-size:0.88rem;"><?= htmlspecialchars($u['first_name'].' '.$u['last_name']) ?></div>
                                            <?php if (!empty($u['prc_id'])): ?>
                                            <div style="font-size:0.75rem;color:var(--text-muted);">PRC: <?= htmlspecialchars($u['prc_id']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td style="font-size:0.85rem;color:var(--text-muted);"><?= htmlspecialchars($u['email']) ?></td>
                                <td>
                                    <span style="display:inline-block;padding:0.25rem 0.6rem;border-radius:999px;font-size:0.75rem;font-weight:600;<?= roleBadgeStyle($u['role']) ?>">
                                        <?= htmlspecialchars($u['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= statusBadgeClass($u['status']) ?>">
                                        <?= htmlspecialchars(ucfirst($u['status'])) ?>
                                    </span>
                                </td>
                                <td style="font-size:0.82rem;color:var(--text-muted);"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                                <td>
                                    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                                        <a href="/ParentPal%20Maternal%20System/admin/view_user.php?id=<?= $u['id'] ?>" class="btn btn-ghost btn-sm">
                                            <i class="fa-solid fa-eye"></i> View
                                        </a>
                                        <?php if ($u['status'] !== 'suspended'): ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Suspend this user?')">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                            <input type="hidden" name="action" value="suspend">
                                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="btn btn-sm" style="background:rgba(255,179,71,0.15);color:#FFB347;border:1px solid rgba(255,179,71,0.3);">
                                                <i class="fa-solid fa-ban"></i> Suspend
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Activate this user?')">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                            <input type="hidden" name="action" value="activate">
                                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                            <button type="submit" class="btn btn-accent btn-sm">
                                                <i class="fa-solid fa-circle-check"></i> Activate
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <?php if ($totalPages > 1): ?>
                <div style="display:flex;align-items:center;justify-content:center;gap:0.5rem;margin-top:1.5rem;flex-wrap:wrap;">
                    <?php
                    $queryBase = http_build_query(array_filter(['search' => $filterSearch, 'role' => $filterRole, 'status' => $filterStatus]));
                    $queryBase = $queryBase ? '&' . $queryBase : '';
                    ?>
                    <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 . $queryBase ?>" class="btn btn-ghost btn-sm">
                        <i class="fa-solid fa-chevron-left"></i> Prev
                    </a>
                    <?php endif; ?>
                    <?php for ($p = max(1, $page - 2); $p <= min($totalPages, $page + 2); $p++): ?>
                    <a href="?page=<?= $p . $queryBase ?>" class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-ghost' ?>"><?= $p ?></a>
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
