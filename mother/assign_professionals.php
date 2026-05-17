<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['Mother', 'Newborn']);

$db     = getDB();
$userId = $_SESSION['user_id'];
$csrf   = generateCSRF();

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Fetch all current assignments for this mother
$stmt = $db->prepare("
    SELECT pa.*, u.first_name, u.last_name, u.email, u.phone, u.bio, u.profile_picture
    FROM professional_assignments pa
    JOIN users u ON pa.professional_id = u.id
    WHERE pa.mother_id = ?
    ORDER BY pa.requested_at DESC
");
$stmt->execute([$userId]);
$myAssignments = $stmt->fetchAll();

// Group by role for easy lookup
$assignedByRole = [];
foreach ($myAssignments as $a) {
    $assignedByRole[$a['role']] = $a;
}

$roles = [
    'Midwife'              => ['icon' => '👶', 'desc' => 'Newborn Physical Examination'],
    'Midwife II'           => ['icon' => '💓', 'desc' => 'Vital Signs Assessment'],
    'Midwife III'          => ['icon' => '🩺', 'desc' => 'Maternal Clinical Examination'],
    'Medical Technologist' => ['icon' => '🔬', 'desc' => 'Gross Examination / Lab Results'],
];

renderHead('Search & Assign Healthcare Professionals');
?>
<div class="dashboard-layout">
    <?php renderSidebar('Mother', 'assign'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Search & Assign Healthcare Professionals', $user); ?>
        <div class="page-content">

            <!-- Page Header -->
            <div class="page-header">
                <div>
                    <h1>🔍 Search & Assign Healthcare Professionals</h1>
                    <p style="color:var(--text-muted);font-size:.9rem;margin-top:.3rem">
                        Find and assign healthcare professionals to manage your care. One professional per role.
                    </p>
                </div>
            </div>

            <!-- My Assigned Professionals -->
            <div class="card animate-slideUp mb-3">
                <h3 style="font-size:1rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:.5rem">
                    <i class="fa-solid fa-user-nurse" style="color:var(--accent)"></i>
                    My Assigned Healthcare Professionals
                </h3>

                <?php if (empty($myAssignments)): ?>
                <div style="text-align:center;padding:2rem;color:var(--text-muted)">
                    <div style="font-size:2.5rem;margin-bottom:.75rem">👩‍⚕️</div>
                    <p style="font-size:.9rem">No professionals assigned yet. Use the search below to find and assign professionals.</p>
                </div>
                <?php else: ?>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:1rem">
                    <?php foreach ($myAssignments as $a): ?>
                    <div style="background:rgba(255,255,255,.04);border:1px solid var(--glass-border);border-radius:var(--radius-lg);padding:1.25rem;position:relative;overflow:hidden">
                        <!-- Status stripe -->
                        <div style="position:absolute;top:0;left:0;right:0;height:3px;background:<?=
                            $a['status']==='accepted' ? 'var(--accent)' :
                            ($a['status']==='rejected' ? 'var(--danger)' : 'var(--warning)')
                        ?>"></div>

                        <div style="display:flex;align-items:center;gap:.875rem;margin-bottom:1rem">
                            <?php if ($a['profile_picture']): ?>
                            <img src="/ParentPal%20Maternal%20System/uploads/<?=htmlspecialchars($a['profile_picture'])?>"
                                 style="width:48px;height:48px;border-radius:50%;object-fit:cover;flex-shrink:0">
                            <?php else: ?>
                            <div style="width:48px;height:48px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:700;color:#fff;flex-shrink:0">
                                <?=strtoupper(substr($a['first_name'],0,1).substr($a['last_name'],0,1))?>
                            </div>
                            <?php endif; ?>
                            <div>
                                <div style="font-weight:700;font-size:.95rem"><?=htmlspecialchars($a['first_name'].' '.$a['last_name'])?></div>
                                <div style="font-size:.78rem;color:var(--primary-light)"><?=htmlspecialchars($a['role'])?></div>
                            </div>
                        </div>

                        <?php if ($a['email']): ?>
                        <div style="font-size:.8rem;color:var(--text-muted);margin-bottom:.3rem">
                            <i class="fa-solid fa-envelope" style="width:14px"></i> <?=htmlspecialchars($a['email'])?>
                        </div>
                        <?php endif; ?>
                        <?php if ($a['phone']): ?>
                        <div style="font-size:.8rem;color:var(--text-muted);margin-bottom:.75rem">
                            <i class="fa-solid fa-phone" style="width:14px"></i> <?=htmlspecialchars($a['phone'])?>
                        </div>
                        <?php endif; ?>

                        <!-- Status badge -->
                        <div style="margin-bottom:.75rem">
                            <?php if ($a['status'] === 'accepted'): ?>
                            <span class="badge badge-active"><i class="fa-solid fa-circle-check"></i> Assigned Professional</span>
                            <?php elseif ($a['status'] === 'pending'): ?>
                            <span class="badge badge-pending"><i class="fa-solid fa-clock"></i> Waiting for Approval</span>
                            <?php else: ?>
                            <span class="badge badge-rejected"><i class="fa-solid fa-circle-xmark"></i> Request Rejected</span>
                            <?php endif; ?>
                        </div>

                        <?php if ($a['status'] === 'rejected' && $a['rejection_reason']): ?>
                        <div style="background:rgba(255,92,122,.08);border:1px solid rgba(255,92,122,.2);border-radius:var(--radius-md);padding:.75rem;font-size:.8rem;color:var(--danger);margin-bottom:.75rem">
                            <strong>Rejection reason:</strong> <?=htmlspecialchars($a['rejection_reason'])?>
                        </div>
                        <?php endif; ?>

                        <!-- Actions -->
                        <?php if ($a['status'] === 'pending'): ?>
                        <button class="btn btn-ghost btn-sm w-full"
                            onclick="cancelRequest(<?=$a['id']?>, '<?=htmlspecialchars($a['first_name'].' '.$a['last_name'])?>')">
                            <i class="fa-solid fa-xmark"></i> Cancel Request
                        </button>
                        <?php elseif ($a['status'] === 'rejected'): ?>
                        <button class="btn btn-primary btn-sm w-full"
                            onclick="openSearchModal('<?=htmlspecialchars($a['role'])?>')">
                            <i class="fa-solid fa-magnifying-glass"></i> Find Another
                        </button>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Role Cards — Search by Type -->
            <h3 style="font-size:1rem;margin-bottom:1rem;display:flex;align-items:center;gap:.5rem">
                <i class="fa-solid fa-magnifying-glass" style="color:var(--primary-light)"></i>
                Find a Healthcare Professional
            </h3>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:1.25rem">
                <?php foreach ($roles as $roleName => $info):
                    $existing = $assignedByRole[$roleName] ?? null;
                    $canAssign = !$existing || $existing['status'] === 'rejected';
                ?>
                <div class="card animate-slideUp" style="cursor:pointer;transition:all .2s;<?=$canAssign?'':'opacity:.6;'?>"
                     onclick="<?=$canAssign ? "openSearchModal('".htmlspecialchars($roleName)."')" : "showToast('Already Assigned','You already have a ".htmlspecialchars($roleName)." assigned or pending.','warning')"?>">
                    <div style="font-size:2.5rem;margin-bottom:.75rem;text-align:center"><?=$info['icon']?></div>
                    <div style="font-weight:700;font-size:1rem;text-align:center;margin-bottom:.3rem"><?=htmlspecialchars($roleName)?></div>
                    <div style="font-size:.8rem;color:var(--text-muted);text-align:center;margin-bottom:1rem"><?=htmlspecialchars($info['desc'])?></div>
                    <?php if ($existing): ?>
                        <?php if ($existing['status'] === 'accepted'): ?>
                        <div style="text-align:center"><span class="badge badge-active">Assigned</span></div>
                        <?php elseif ($existing['status'] === 'pending'): ?>
                        <div style="text-align:center"><span class="badge badge-pending">Pending</span></div>
                        <?php else: ?>
                        <div style="text-align:center"><span class="badge badge-rejected">Rejected — Click to reassign</span></div>
                        <?php endif; ?>
                    <?php else: ?>
                    <div style="text-align:center">
                        <span class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-plus"></i> Find & Assign
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

        </div>
    </div>
</div>

<!-- ── Search Modal ──────────────────────────────────────────────────────────── -->
<div id="searchModalOverlay" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.7);backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:1rem">
    <div style="width:100%;max-width:640px;background:var(--surface);border:1px solid var(--glass-border);border-radius:var(--radius-xl);box-shadow:var(--shadow-lg);max-height:90vh;display:flex;flex-direction:column;animation:slideIn .3s ease">

        <!-- Header -->
        <div style="padding:1.5rem 1.75rem 1rem;border-bottom:1px solid var(--glass-border);display:flex;align-items:center;justify-content:space-between;flex-shrink:0">
            <div>
                <div style="font-family:'Poppins',sans-serif;font-size:1.1rem;font-weight:700" id="modalTitle">Find a Professional</div>
                <div style="font-size:.82rem;color:var(--text-muted);margin-top:.2rem" id="modalSubtitle"></div>
            </div>
            <button onclick="closeSearchModal()" style="background:rgba(255,255,255,.06);border:1px solid var(--glass-border);border-radius:var(--radius-md);width:36px;height:36px;color:var(--text-muted);cursor:pointer;font-size:1rem;display:flex;align-items:center;justify-content:center">✕</button>
        </div>

        <!-- Body -->
        <div style="padding:1.5rem 1.75rem;overflow-y:auto;flex:1">
            <div id="searchLoading" style="text-align:center;padding:2rem;color:var(--text-muted)">
                <div class="spinner" style="margin:0 auto 1rem"></div>
                <p>Loading available professionals...</p>
            </div>
            <div id="searchResults" style="display:none"></div>
            <div id="searchEmpty" style="display:none;text-align:center;padding:2rem;color:var(--text-muted)">
                <div style="font-size:2.5rem;margin-bottom:.75rem">😔</div>
                <p style="font-size:.9rem;font-weight:600">No available professionals found</p>
                <p style="font-size:.82rem">All professionals for this role are currently unavailable. Please check back later.</p>
            </div>
        </div>

        <!-- Footer -->
        <div style="padding:1rem 1.75rem;border-top:1px solid var(--glass-border);flex-shrink:0">
            <button onclick="closeSearchModal()" class="btn btn-ghost">Close</button>
        </div>
    </div>
</div>

<!-- ── Confirm Assign Modal ──────────────────────────────────────────────────── -->
<div id="confirmModalOverlay" style="display:none;position:fixed;inset:0;z-index:10000;background:rgba(0,0,0,.75);backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:1rem">
    <div style="width:100%;max-width:420px;background:var(--surface);border:1px solid var(--glass-border);border-radius:var(--radius-xl);box-shadow:var(--shadow-lg);animation:slideIn .3s ease">
        <div style="padding:1.5rem 1.75rem 1rem;border-bottom:1px solid var(--glass-border)">
            <div style="font-family:'Poppins',sans-serif;font-size:1.05rem;font-weight:700">Confirm Assignment</div>
        </div>
        <div style="padding:1.5rem 1.75rem">
            <p style="font-size:.9rem;color:var(--text-muted);margin-bottom:1.25rem" id="confirmText"></p>
            <div class="alert alert-info" style="margin-bottom:0">
                <span class="alert-icon">ℹ️</span>
                <div class="alert-body"><div class="alert-text">The professional will receive a notification and must accept your request before being officially assigned.</div></div>
            </div>
        </div>
        <div style="padding:1rem 1.75rem 1.5rem;display:flex;gap:.75rem;justify-content:flex-end">
            <button onclick="closeConfirmModal()" class="btn btn-ghost">Cancel</button>
            <button onclick="submitAssignment()" class="btn btn-primary" id="confirmBtn">
                <i class="fa-solid fa-paper-plane"></i> Send Request
            </button>
        </div>
    </div>
</div>

<input type="hidden" id="csrfToken" value="<?=$csrf?>">
<input type="hidden" id="pendingProfessionalId" value="">

<script src="/ParentPal%20Maternal%20System/assets/js/main.js"></script>
<script>
let currentRole = '';

function openSearchModal(role) {
    currentRole = role;
    document.getElementById('modalTitle').textContent = 'Find a ' + role;
    document.getElementById('modalSubtitle').textContent = 'Showing available professionals accepting new clients';
    document.getElementById('searchModalOverlay').style.display = 'flex';
    document.body.style.overflow = 'hidden';
    loadProfessionals(role);
}

function closeSearchModal() {
    document.getElementById('searchModalOverlay').style.display = 'none';
    document.body.style.overflow = '';
}

function loadProfessionals(role) {
    document.getElementById('searchLoading').style.display = 'block';
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('searchEmpty').style.display = 'none';

    fetch('/ParentPal%20Maternal%20System/api/search_professionals.php?role=' + encodeURIComponent(role))
        .then(r => r.json())
        .then(data => {
            document.getElementById('searchLoading').style.display = 'none';
            if (!data.success || data.professionals.length === 0) {
                document.getElementById('searchEmpty').style.display = 'block';
                return;
            }
            const container = document.getElementById('searchResults');
            container.innerHTML = '';
            data.professionals.forEach(p => {
                const alreadyRequested = p.my_status === 'pending';
                const alreadyAccepted  = p.my_status === 'accepted';
                const avatar = p.profile_picture
                    ? `<img src="${p.profile_picture}" style="width:52px;height:52px;border-radius:50%;object-fit:cover;flex-shrink:0">`
                    : `<div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,#6C63FF,#FF6B9D);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.1rem;color:#fff;flex-shrink:0">${p.name.split(' ').map(n=>n[0]).join('').slice(0,2).toUpperCase()}</div>`;

                let actionBtn = '';
                if (alreadyAccepted) {
                    actionBtn = `<span class="badge badge-active">Already Assigned</span>`;
                } else if (alreadyRequested) {
                    actionBtn = `<span class="badge badge-pending">Request Pending</span>`;
                } else {
                    actionBtn = `<button class="btn btn-primary btn-sm" onclick="confirmAssign(${p.id},'${p.name.replace(/'/g,"\\'")}')">
                        <i class="fa-solid fa-user-plus"></i> Assign
                    </button>`;
                }

                container.innerHTML += `
                <div style="display:flex;align-items:center;gap:1rem;padding:1rem;background:rgba(255,255,255,.03);border:1px solid var(--glass-border);border-radius:var(--radius-md);margin-bottom:.75rem">
                    ${avatar}
                    <div style="flex:1;min-width:0">
                        <div style="font-weight:700;font-size:.95rem">${p.name}</div>
                        <div style="font-size:.78rem;color:var(--primary-light);margin-bottom:.3rem">${role}</div>
                        ${p.bio ? `<div style="font-size:.78rem;color:var(--text-muted);margin-bottom:.3rem">${p.bio}</div>` : ''}
                        <div style="font-size:.75rem;color:var(--text-dim)">
                            ${p.email ? `<i class="fa-solid fa-envelope"></i> ${p.email}` : ''}
                            ${p.phone ? ` &nbsp; <i class="fa-solid fa-phone"></i> ${p.phone}` : ''}
                        </div>
                        <div style="font-size:.75rem;color:var(--text-muted);margin-top:.25rem">
                            <i class="fa-solid fa-users"></i> ${p.client_count} active client${p.client_count !== 1 ? 's' : ''}
                        </div>
                    </div>
                    <div style="flex-shrink:0">${actionBtn}</div>
                </div>`;
            });
            container.style.display = 'block';
        })
        .catch(() => {
            document.getElementById('searchLoading').style.display = 'none';
            document.getElementById('searchEmpty').style.display = 'block';
        });
}

function confirmAssign(professionalId, name) {
    document.getElementById('pendingProfessionalId').value = professionalId;
    document.getElementById('confirmText').textContent =
        `You are about to send an assignment request to ${name} as your ${currentRole}. They will be notified and must accept before being officially assigned.`;
    document.getElementById('confirmModalOverlay').style.display = 'flex';
}

function closeConfirmModal() {
    document.getElementById('confirmModalOverlay').style.display = 'none';
}

function submitAssignment() {
    const btn = document.getElementById('confirmBtn');
    btn.innerHTML = '<span class="spinner spinner-sm"></span> Sending...';
    btn.disabled = true;

    const formData = new URLSearchParams({
        csrf_token:      document.getElementById('csrfToken').value,
        professional_id: document.getElementById('pendingProfessionalId').value
    });

    fetch('/ParentPal%20Maternal%20System/api/assign_professional.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: formData
    })
    .then(r => r.json())
    .then(data => {
        closeConfirmModal();
        closeSearchModal();
        if (data.success) {
            showToast('Request Sent!', data.message, 'success');
            setTimeout(() => location.reload(), 1500);
        } else {
            showToast('Error', data.message, 'error');
        }
    })
    .catch(() => {
        btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Send Request';
        btn.disabled = false;
        showToast('Error', 'Network error. Please try again.', 'error');
    });
}

function cancelRequest(assignmentId, name) {
    if (!confirm(`Cancel your request to ${name}?`)) return;

    fetch('/ParentPal%20Maternal%20System/api/cancel_assignment.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({
            csrf_token:    document.getElementById('csrfToken').value,
            assignment_id: assignmentId
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Cancelled', data.message, 'success');
            setTimeout(() => location.reload(), 1000);
        } else {
            showToast('Error', data.message, 'error');
        }
    });
}

// Close modals on overlay click
document.getElementById('searchModalOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeSearchModal();
});
document.getElementById('confirmModalOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeConfirmModal();
});
</script>
</body>
</html>
