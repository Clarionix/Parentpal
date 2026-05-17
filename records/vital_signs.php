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

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

// If a specific patient is selected
$patientId = (int)($_GET['patient_id'] ?? 0);

if ($patientId > 0) {
    // Access control — must be assigned client
    $check = $db->prepare("SELECT id FROM professional_assignments WHERE professional_id=? AND mother_id=? AND status='accepted'");
    $check->execute([$userId, $patientId]);
    if (!$check->fetch()) {
        header('Location: /ParentPal%20Maternal%20System/records/vital_signs.php');
        exit;
    }

    $pStmt = $db->prepare("SELECT * FROM users WHERE id=?");
    $pStmt->execute([$patientId]);
    $patient = $pStmt->fetch();

    // Fetch mother vital signs
    $vsM = $db->prepare("SELECT * FROM vital_signs_records WHERE mother_id=? AND record_type='mother' ORDER BY date_recorded DESC, time_recorded DESC LIMIT 30");
    $vsM->execute([$patientId]);
    $motherVitals = $vsM->fetchAll();

    // Fetch newborn vital signs
    $vsN = $db->prepare("SELECT * FROM vital_signs_records WHERE mother_id=? AND record_type='newborn' ORDER BY date_recorded DESC, time_recorded DESC LIMIT 30");
    $vsN->execute([$patientId]);
    $newbornVitals = $vsN->fetchAll();

    renderHead('Vital Signs — ' . $patient['first_name'] . ' ' . $patient['last_name']);
?>
<div class="dashboard-layout">
    <?php renderSidebar($role, 'vital_signs'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Patient Vital Signs', $user); ?>
        <div class="page-content">

            <div style="margin-bottom:1.25rem">
                <a href="/ParentPal%20Maternal%20System/records/vital_signs.php" class="btn btn-ghost btn-sm">
                    <i class="fa-solid fa-arrow-left"></i> Back to Patients
                </a>
            </div>

            <!-- Patient Banner -->
            <div class="glass-card p-3 mb-3 animate-slideUp" style="background:linear-gradient(135deg,rgba(108,99,255,.15),rgba(0,212,170,.1));border-color:rgba(108,99,255,.3)">
                <div style="display:flex;align-items:center;gap:1rem">
                    <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.1rem;color:#fff;flex-shrink:0">
                        <?= strtoupper(substr($patient['first_name'],0,1).substr($patient['last_name'],0,1)) ?>
                    </div>
                    <div>
                        <div style="font-weight:700;font-size:1.1rem"><?= htmlspecialchars($patient['first_name'].' '.$patient['last_name']) ?></div>
                        <div style="font-size:.85rem;color:var(--text-muted)"><?= htmlspecialchars($patient['email']) ?></div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs mb-3" id="vsTabs">
                <button class="tab-btn active" data-tab="vs-mother-hist" onclick="switchTab('vs-mother-hist','vsTabs')">🤰 Mother Vital Signs (<?= count($motherVitals) ?>)</button>
                <button class="tab-btn" data-tab="vs-newborn-hist" onclick="switchTab('vs-newborn-hist','vsTabs')">👶 Newborn Vital Signs (<?= count($newbornVitals) ?>)</button>
            </div>

            <!-- Mother Vitals -->
            <div id="vs-mother-hist" class="tab-content active">
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-heart-pulse" style="color:var(--secondary)"></i> Mother Vital Signs History</h3>
                    <?php if (empty($motherVitals)): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted)">No mother vital signs recorded yet.</div>
                    <?php else: ?>
                    <div style="overflow-x:auto">
                        <table class="data-table">
                            <thead><tr><th>Date</th><th>Time</th><th>BP</th><th>Pulse</th><th>Resp.</th><th>Temp</th><th>Urine</th><th>Bleeding</th><th>Uterus</th></tr></thead>
                            <tbody>
                                <?php foreach ($motherVitals as $vs): ?>
                                <tr>
                                    <td style="font-size:.82rem"><?= date('M d, Y', strtotime($vs['date_recorded'])) ?></td>
                                    <td style="font-size:.82rem"><?= $vs['time_recorded'] ? date('h:i A', strtotime($vs['time_recorded'])) : '—' ?></td>
                                    <td style="font-weight:600"><?= htmlspecialchars($vs['blood_pressure'] ?: '—') ?></td>
                                    <td><?= htmlspecialchars($vs['pulse_rate'] ?: '—') ?> <span style="font-size:.75rem;color:var(--text-muted)">bpm</span></td>
                                    <td><?= htmlspecialchars($vs['respiratory_rate'] ?: '—') ?></td>
                                    <td><?= htmlspecialchars($vs['temperature'] ?: '—') ?> <span style="font-size:.75rem;color:var(--text-muted)">°C</span></td>
                                    <td style="font-size:.82rem"><?= htmlspecialchars($vs['urine'] ?: '—') ?></td>
                                    <td style="font-size:.82rem"><?= htmlspecialchars($vs['vaginal_bleeding'] ?: '—') ?></td>
                                    <td style="font-size:.82rem"><?= htmlspecialchars($vs['uterus_status'] ?: '—') ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Newborn Vitals -->
            <div id="vs-newborn-hist" class="tab-content">
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-baby" style="color:var(--accent)"></i> Newborn Vital Signs History</h3>
                    <?php if (empty($newbornVitals)): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted)">No newborn vital signs recorded yet.</div>
                    <?php else: ?>
                    <div style="overflow-x:auto">
                        <table class="data-table">
                            <thead><tr><th>Date</th><th>Time</th><th>Pulse</th><th>Resp.</th><th>Temp</th><th>Urine</th><th>Stool</th></tr></thead>
                            <tbody>
                                <?php foreach ($newbornVitals as $vs): ?>
                                <tr>
                                    <td style="font-size:.82rem"><?= date('M d, Y', strtotime($vs['date_recorded'])) ?></td>
                                    <td style="font-size:.82rem"><?= $vs['time_recorded'] ? date('h:i A', strtotime($vs['time_recorded'])) : '—' ?></td>
                                    <td><?= htmlspecialchars($vs['pulse_rate'] ?: '—') ?> <span style="font-size:.75rem;color:var(--text-muted)">bpm</span></td>
                                    <td><?= htmlspecialchars($vs['respiratory_rate'] ?: '—') ?></td>
                                    <td><?= htmlspecialchars($vs['temperature'] ?: '—') ?> <span style="font-size:.75rem;color:var(--text-muted)">°C</span></td>
                                    <td style="font-size:.82rem"><?= htmlspecialchars($vs['urine'] ?: '—') ?></td>
                                    <td style="font-size:.82rem"><?= htmlspecialchars($vs['stool'] ?: '—') ?></td>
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
</div>
<?php renderFooterScripts(); return; }

// ── No patient selected — show list of assigned clients ───────────────────────
$stmt = $db->prepare("
    SELECT u.*, vsr_count.total_vitals
    FROM users u
    JOIN professional_assignments pa ON u.id = pa.mother_id
    LEFT JOIN (
        SELECT mother_id, COUNT(*) as total_vitals
        FROM vital_signs_records
        GROUP BY mother_id
    ) vsr_count ON vsr_count.mother_id = u.id
    WHERE pa.professional_id = ? AND pa.status = 'accepted' AND u.role = 'Mother'
    ORDER BY u.first_name
");
$stmt->execute([$userId]);
$clients = $stmt->fetchAll();

renderHead('Patient Vital Signs');
?>
<div class="dashboard-layout">
    <?php renderSidebar($role, 'vital_signs'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Patient Vital Signs', $user); ?>
        <div class="page-content">

            <div class="page-header">
                <div>
                    <h1>💓 Patient Vital Signs</h1>
                    <p style="color:var(--text-muted);font-size:.88rem;margin-top:.3rem">Showing only your assigned clients.</p>
                </div>
            </div>

            <div class="card animate-slideUp">
                <?php if (empty($clients)): ?>
                <div style="text-align:center;padding:3rem;color:var(--text-muted)">
                    <div style="font-size:2.5rem;margin-bottom:.75rem">💓</div>
                    <p style="font-size:.95rem;font-weight:600">No assigned clients yet</p>
                    <p style="font-size:.85rem">Ask a mother to assign you from their Healthcare Professionals page.</p>
                </div>
                <?php else: ?>
                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr><th>Patient</th><th>Email</th><th>Vital Signs Recorded</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clients as $c): ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:.75rem">
                                        <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;color:#fff;flex-shrink:0">
                                            <?= strtoupper(substr($c['first_name'],0,1).substr($c['last_name'],0,1)) ?>
                                        </div>
                                        <div style="font-weight:600;font-size:.9rem"><?= htmlspecialchars($c['first_name'].' '.$c['last_name']) ?></div>
                                    </div>
                                </td>
                                <td style="font-size:.85rem;color:var(--text-muted)"><?= htmlspecialchars($c['email']) ?></td>
                                <td>
                                    <span class="badge badge-info">
                                        <i class="fa-solid fa-chart-line"></i> <?= (int)($c['total_vitals'] ?? 0) ?> record(s)
                                    </span>
                                </td>
                                <td>
                                    <a href="?patient_id=<?= $c['id'] ?>" class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-heart-pulse"></i> View Vitals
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
<?php renderFooterScripts(); ?>
