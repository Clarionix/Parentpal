<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['Midwife II', 'Midwife III', 'Midwife', 'Medical Technologist']);

$db     = getDB();
$userId = $_SESSION['user_id'];
$role   = $_SESSION['role'];
$csrf   = generateCSRF();

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// Fetch pending requests
$stmt = $db->prepare("
    SELECT pa.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
           u.birthday, u.location
    FROM professional_assignments pa
    JOIN users u ON pa.mother_id = u.id
    WHERE pa.professional_id = ? AND pa.status = 'pending'
    ORDER BY pa.requested_at DESC
");
$stmt->execute([$userId]);
$pendingRequests = $stmt->fetchAll();

// Fetch accepted clients
$stmt = $db->prepare("
    SELECT pa.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture,
           u.birthday, u.location, u.gender
    FROM professional_assignments pa
    JOIN users u ON pa.mother_id = u.id
    WHERE pa.professional_id = ? AND pa.status = 'accepted'
    ORDER BY pa.responded_at DESC
");
$stmt->execute([$userId]);
$acceptedClients = $stmt->fetchAll();

renderHead('Client Requests');
?>
<div class="dashboard-layout">
    <?php renderSidebar($role, 'client_requests'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Client Requests & My Clients', $user); ?>
        <div class="page-content">

            <!-- Availability Toggle -->
            <div class="glass-card p-3 mb-3 animate-slideUp" style="background:linear-gradient(135deg,rgba(108,99,255,.15),rgba(0,212,170,.1));border-color:rgba(108,99,255,.3)">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem">
                    <div>
                        <div style="font-weight:700;font-size:1rem;margin-bottom:.3rem">Availability for New Clients</div>
                        <div style="font-size:.85rem;color:var(--text-muted)">
                            When ON, mothers can find and request you as their healthcare professional.
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:1rem">
                        <span id="availLabel" style="font-size:.88rem;font-weight:600;color:<?=$user['is_available']?'var(--accent)':'var(--danger)'?>">
                            <?=$user['is_available']?'Available for New Clients':'Not Accepting New Clients'?>
                        </span>
                        <!-- Toggle switch -->
                        <div id="availToggle" onclick="toggleAvailability()"
                             style="width:52px;height:28px;border-radius:14px;background:<?=$user['is_available']?'var(--accent)':'rgba(255,255,255,.15)'?>;cursor:pointer;position:relative;transition:background .3s;flex-shrink:0">
                            <div id="availKnob" style="position:absolute;top:3px;left:<?=$user['is_available']?'27px':'3px'?>;width:22px;height:22px;border-radius:50%;background:#fff;transition:left .3s;box-shadow:0 2px 4px rgba(0,0,0,.3)"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pending Requests -->
            <div class="card animate-slideUp mb-3">
                <h3 style="font-size:1rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:.5rem">
                    <i class="fa-solid fa-bell" style="color:var(--warning)"></i>
                    Incoming Client Requests
                    <?php if (count($pendingRequests) > 0): ?>
                    <span class="badge badge-pending" style="margin-left:.5rem"><?=count($pendingRequests)?></span>
                    <?php endif; ?>
                </h3>

                <?php if (empty($pendingRequests)): ?>
                <div style="text-align:center;padding:2rem;color:var(--text-muted)">
                    <div style="font-size:2.5rem;margin-bottom:.75rem">📭</div>
                    <p style="font-size:.9rem">No pending client requests at this time.</p>
                </div>
                <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:1rem">
                    <?php foreach ($pendingRequests as $req): ?>
                    <div style="background:rgba(255,179,71,.06);border:1px solid rgba(255,179,71,.25);border-radius:var(--radius-lg);padding:1.25rem">
                        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem">
                            <div style="display:flex;align-items:center;gap:.875rem">
                                <?php if ($req['profile_picture']): ?>
                                <img src="/ParentPal%20Maternal%20System/uploads/<?=htmlspecialchars($req['profile_picture'])?>"
                                     style="width:52px;height:52px;border-radius:50%;object-fit:cover;flex-shrink:0">
                                <?php else: ?>
                                <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--secondary),var(--primary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.1rem;color:#fff;flex-shrink:0">
                                    <?=strtoupper(substr($req['first_name'],0,1).substr($req['last_name'],0,1))?>
                                </div>
                                <?php endif; ?>
                                <div>
                                    <div style="font-weight:700;font-size:.95rem"><?=htmlspecialchars($req['first_name'].' '.$req['last_name'])?></div>
                                    <div style="font-size:.78rem;color:var(--text-muted)">
                                        <?=$req['email']?htmlspecialchars($req['email']):'No email'?>
                                        <?=$req['phone']?' · '.htmlspecialchars($req['phone']):''?>
                                    </div>
                                    <div style="font-size:.75rem;color:var(--text-dim);margin-top:.2rem">
                                        Requested <?=date('M d, Y h:i A',strtotime($req['requested_at']))?>
                                    </div>
                                </div>
                            </div>
                            <div style="display:flex;gap:.75rem;flex-wrap:wrap">
                                <button class="btn btn-accent btn-sm"
                                    onclick="respondRequest(<?=$req['id']?>,'accept','<?=htmlspecialchars($req['first_name'].' '.$req['last_name'])?>')">
                                    <i class="fa-solid fa-check"></i> Accept
                                </button>
                                <button class="btn btn-sm" style="background:rgba(255,92,122,.15);color:var(--danger);border:1px solid rgba(255,92,122,.3)"
                                    onclick="openRejectModal(<?=$req['id']?>,'<?=htmlspecialchars($req['first_name'].' '.$req['last_name'])?>')">
                                    <i class="fa-solid fa-xmark"></i> Reject
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- Accepted Clients -->
            <div class="card animate-slideUp">
                <h3 style="font-size:1rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:.5rem">
                    <i class="fa-solid fa-users" style="color:var(--accent)"></i>
                    My Clients
                    <span class="badge badge-active" style="margin-left:.5rem"><?=count($acceptedClients)?></span>
                </h3>

                <?php if (empty($acceptedClients)): ?>
                <div style="text-align:center;padding:2rem;color:var(--text-muted)">
                    <div style="font-size:2.5rem;margin-bottom:.75rem">👥</div>
                    <p style="font-size:.9rem">No accepted clients yet.</p>
                </div>
                <?php else: ?>
                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Contact</th>
                                <th>Location</th>
                                <th>Assigned Since</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($acceptedClients as $client): ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:.75rem">
                                        <?php if ($client['profile_picture']): ?>
                                        <img src="/ParentPal%20Maternal%20System/uploads/<?=htmlspecialchars($client['profile_picture'])?>"
                                             style="width:38px;height:38px;border-radius:50%;object-fit:cover;flex-shrink:0">
                                        <?php else: ?>
                                        <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;color:#fff;flex-shrink:0">
                                            <?=strtoupper(substr($client['first_name'],0,1).substr($client['last_name'],0,1))?>
                                        </div>
                                        <?php endif; ?>
                                        <div>
                                            <div style="font-weight:600;font-size:.9rem"><?=htmlspecialchars($client['first_name'].' '.$client['last_name'])?></div>
                                            <div style="font-size:.75rem;color:var(--text-muted)"><?=htmlspecialchars($client['email'])?></div>
                                        </div>
                                    </div>
                                </td>
                                <td style="font-size:.85rem"><?=htmlspecialchars($client['phone']??'—')?></td>
                                <td style="font-size:.85rem;color:var(--text-muted)"><?=htmlspecialchars($client['location']??'—')?></td>
                                <td style="font-size:.82rem;color:var(--text-muted)"><?=date('M d, Y',strtotime($client['responded_at']))?></td>
                                <td>
                                    <a href="/ParentPal%20Maternal%20System/professional/client_detail.php?id=<?=$client['mother_id']?>"
                                       class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-folder-open"></i> View Records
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

<!-- Reject Modal -->
<div id="rejectModalOverlay" style="display:none;position:fixed;inset:0;z-index:9999;background:rgba(0,0,0,.7);backdrop-filter:blur(6px);align-items:center;justify-content:center;padding:1rem">
    <div style="width:100%;max-width:460px;background:var(--surface);border:1px solid var(--glass-border);border-radius:var(--radius-xl);box-shadow:var(--shadow-lg);animation:slideIn .3s ease">
        <div style="padding:1.5rem 1.75rem 1rem;border-bottom:1px solid var(--glass-border)">
            <div style="font-family:'Poppins',sans-serif;font-size:1.05rem;font-weight:700;color:var(--danger)">
                <i class="fa-solid fa-circle-xmark"></i> Reject Client Request
            </div>
        </div>
        <div style="padding:1.5rem 1.75rem">
            <p style="font-size:.88rem;color:var(--text-muted);margin-bottom:1rem" id="rejectClientName"></p>
            <div class="form-group">
                <label class="form-label">Rejection Reason <span style="color:var(--danger)">*</span></label>
                <textarea id="rejectionReason" class="form-textarea" rows="4" required
                    placeholder="Please explain why you are rejecting this client request..."></textarea>
                <div id="rejectError" style="display:none;color:var(--danger);font-size:.8rem;margin-top:.3rem">
                    Rejection reason is required.
                </div>
            </div>
        </div>
        <div style="padding:1rem 1.75rem 1.5rem;display:flex;gap:.75rem;justify-content:flex-end">
            <button onclick="closeRejectModal()" class="btn btn-ghost">Cancel</button>
            <button onclick="submitReject()" class="btn" style="background:rgba(255,92,122,.2);color:var(--danger);border:1px solid rgba(255,92,122,.4)" id="rejectSubmitBtn">
                <i class="fa-solid fa-xmark"></i> Confirm Rejection
            </button>
        </div>
    </div>
</div>

<input type="hidden" id="csrfToken" value="<?=$csrf?>">
<input type="hidden" id="pendingAssignmentId" value="">

<script src="/ParentPal%20Maternal%20System/assets/js/main.js"></script>
<script>
// ── Availability Toggle ───────────────────────────────────────────────────────
function toggleAvailability() {
    fetch('/ParentPal%20Maternal%20System/api/toggle_availability.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'csrf_token=' + encodeURIComponent(document.getElementById('csrfToken').value)
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const toggle = document.getElementById('availToggle');
            const knob   = document.getElementById('availKnob');
            const label  = document.getElementById('availLabel');
            if (data.is_available) {
                toggle.style.background = 'var(--accent)';
                knob.style.left = '27px';
                label.style.color = 'var(--accent)';
            } else {
                toggle.style.background = 'rgba(255,255,255,.15)';
                knob.style.left = '3px';
                label.style.color = 'var(--danger)';
            }
            label.textContent = data.label;
            showToast('Availability Updated', data.message, data.is_available ? 'success' : 'warning');
        }
    });
}

// ── Accept Request ────────────────────────────────────────────────────────────
function respondRequest(assignmentId, action, name) {
    if (!confirm(`Accept ${name} as your client?`)) return;

    fetch('/ParentPal%20Maternal%20System/api/respond_assignment.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({
            csrf_token:    document.getElementById('csrfToken').value,
            assignment_id: assignmentId,
            action:        action
        })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            showToast('Success', data.message, 'success');
            setTimeout(() => location.reload(), 1200);
        } else {
            showToast('Error', data.message, 'error');
        }
    });
}

// ── Reject Modal ──────────────────────────────────────────────────────────────
function openRejectModal(assignmentId, name) {
    document.getElementById('pendingAssignmentId').value = assignmentId;
    document.getElementById('rejectClientName').textContent = `You are rejecting the client request from ${name}. A reason is required.`;
    document.getElementById('rejectionReason').value = '';
    document.getElementById('rejectError').style.display = 'none';
    document.getElementById('rejectModalOverlay').style.display = 'flex';
}

function closeRejectModal() {
    document.getElementById('rejectModalOverlay').style.display = 'none';
}

function submitReject() {
    const reason = document.getElementById('rejectionReason').value.trim();
    if (!reason) {
        document.getElementById('rejectError').style.display = 'block';
        return;
    }
    const btn = document.getElementById('rejectSubmitBtn');
    btn.innerHTML = '<span class="spinner spinner-sm"></span>';
    btn.disabled = true;

    fetch('/ParentPal%20Maternal%20System/api/respond_assignment.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({
            csrf_token:       document.getElementById('csrfToken').value,
            assignment_id:    document.getElementById('pendingAssignmentId').value,
            action:           'reject',
            rejection_reason: reason
        })
    })
    .then(r => r.json())
    .then(data => {
        closeRejectModal();
        if (data.success) {
            showToast('Rejected', data.message, 'warning');
            setTimeout(() => location.reload(), 1200);
        } else {
            showToast('Error', data.message, 'error');
        }
    });
}

document.getElementById('rejectModalOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeRejectModal();
});
</script>
</body>
</html>
