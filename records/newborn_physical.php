<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['Medical Technologist', 'Midwife', 'Midwife II', 'Midwife III']);

$db     = getDB();
$userId = $_SESSION['user_id'];
$role   = $_SESSION['role'];

$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$patientId = (int)($_GET['patient_id'] ?? 0);

// ── View specific patient's newborn physical records ──────────────────────────
if ($patientId > 0) {
    // Access control — must be assigned client
    $check = $db->prepare("SELECT id FROM professional_assignments WHERE professional_id=? AND mother_id=? AND status='accepted'");
    $check->execute([$userId, $patientId]);
    if (!$check->fetch()) {
        header('Location: /ParentPal%20Maternal%20System/records/newborn_physical.php');
        exit;
    }

    $pStmt = $db->prepare("SELECT * FROM users WHERE id=?");
    $pStmt->execute([$patientId]);
    $patient = $pStmt->fetch();

    // Fetch newborn info
    $nbStmt = $db->prepare("SELECT * FROM newborns WHERE mother_id=? LIMIT 1");
    $nbStmt->execute([$patientId]);
    $newborn = $nbStmt->fetch();

    // Fetch newborn physical examination records
    $npeStmt = $db->prepare("
        SELECT npe.*, u.first_name AS recorded_by_name, u.last_name AS recorded_by_last
        FROM newborn_physical_examination npe
        LEFT JOIN users u ON npe.recorded_by = u.id
        WHERE npe.mother_id = ?
        ORDER BY npe.created_at DESC
    ");
    $npeStmt->execute([$patientId]);
    $npeRecords = $npeStmt->fetchAll();

    renderHead('Newborn Physical Records — ' . $patient['first_name'] . ' ' . $patient['last_name']);
?>
<div class="dashboard-layout">
    <?php renderSidebar($role, 'newborn_physical'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Newborn Physical Records', $user); ?>
        <div class="page-content">

            <div style="margin-bottom:1.25rem">
                <a href="/ParentPal%20Maternal%20System/records/newborn_physical.php" class="btn btn-ghost btn-sm">
                    <i class="fa-solid fa-arrow-left"></i> Back to Patients
                </a>
            </div>

            <!-- Patient + Newborn Banner -->
            <div class="glass-card p-3 mb-3 animate-slideUp" style="background:linear-gradient(135deg,rgba(0,212,170,.15),rgba(108,99,255,.1));border-color:rgba(0,212,170,.3)">
                <div style="display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap">
                    <div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--primary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.1rem;color:#fff;flex-shrink:0">
                        <?= strtoupper(substr($patient['first_name'],0,1).substr($patient['last_name'],0,1)) ?>
                    </div>
                    <div style="flex:1">
                        <div style="font-weight:700;font-size:1.1rem"><?= htmlspecialchars($patient['first_name'].' '.$patient['last_name']) ?></div>
                        <div style="font-size:.85rem;color:var(--text-muted)"><?= htmlspecialchars($patient['email']) ?></div>
                    </div>
                    <?php if ($newborn): ?>
                    <div style="background:rgba(0,212,170,.1);border:1px solid rgba(0,212,170,.25);border-radius:var(--radius-md);padding:.75rem 1.25rem;text-align:center">
                        <div style="font-size:1.5rem;margin-bottom:.2rem">👶</div>
                        <div style="font-weight:700;font-size:.9rem"><?= htmlspecialchars($newborn['first_name'].' '.$newborn['last_name']) ?></div>
                        <div style="font-size:.75rem;color:var(--accent)"><?= htmlspecialchars($newborn['sex'] ?? '') ?></div>
                        <?php if ($newborn['birth_weight']): ?>
                        <div style="font-size:.75rem;color:var(--text-muted)"><?= $newborn['birth_weight'] ?> kg at birth</div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Newborn Physical Examination Records -->
            <div class="card animate-slideUp">
                <h3 style="font-size:1rem;margin-bottom:1.25rem">
                    <i class="fa-solid fa-baby" style="color:var(--accent)"></i>
                    Newborn Physical Examination Records
                    <span class="badge badge-info" style="margin-left:.5rem"><?= count($npeRecords) ?> record(s)</span>
                </h3>

                <?php if (empty($npeRecords)): ?>
                <div style="text-align:center;padding:2.5rem;color:var(--text-muted)">
                    <div style="font-size:2.5rem;margin-bottom:.75rem">👶</div>
                    <p style="font-size:.95rem;font-weight:600">No newborn physical examination records yet</p>
                    <p style="font-size:.85rem">Records will appear here after the Midwife completes Process 4.</p>
                </div>
                <?php else: ?>

                <?php foreach ($npeRecords as $i => $npe):
                    $enc = json_decode($npe['essential_newborn_care'] ?? '{}', true);
                    $encDone = array_filter($enc ?? []);
                ?>
                <div style="background:rgba(255,255,255,.03);border:1px solid var(--glass-border);border-radius:var(--radius-lg);padding:1.25rem;margin-bottom:1rem">
                    <!-- Record header -->
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1rem;flex-wrap:wrap;gap:.5rem">
                        <div>
                            <div style="font-weight:700;font-size:.95rem">
                                Examination #<?= count($npeRecords) - $i ?>
                                <?php if ($npe['delivery_date']): ?>
                                — <?= date('M d, Y', strtotime($npe['delivery_date'])) ?>
                                <?php endif; ?>
                            </div>
                            <div style="font-size:.78rem;color:var(--text-muted)">
                                Recorded by: <?= htmlspecialchars(($npe['recorded_by_name'] ?? '').' '.($npe['recorded_by_last'] ?? '')) ?>
                                &nbsp;·&nbsp; <?= date('M d, Y h:i A', strtotime($npe['created_at'])) ?>
                            </div>
                        </div>
                        <?php if ($npe['bed_no']): ?>
                        <span class="badge badge-info">Bed <?= htmlspecialchars($npe['bed_no']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- APGAR Scores -->
                    <?php if ($npe['apgar_1min'] !== null || $npe['apgar_5min'] !== null): ?>
                    <div style="display:flex;gap:1rem;margin-bottom:1rem;flex-wrap:wrap">
                        <?php if ($npe['apgar_1min'] !== null):
                            $s = $npe['apgar_1min'];
                            $c = $s >= 7 ? 'var(--accent)' : ($s >= 4 ? 'var(--warning)' : 'var(--danger)');
                            $l = $s >= 7 ? 'Normal' : ($s >= 4 ? 'Moderate concern' : 'Immediate attention');
                        ?>
                        <div style="background:rgba(255,255,255,.04);border-radius:var(--radius-md);padding:.75rem 1.25rem;text-align:center;min-width:120px">
                            <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;margin-bottom:.25rem">APGAR 1 min</div>
                            <div style="font-size:1.75rem;font-weight:900;color:<?= $c ?>"><?= $s ?></div>
                            <div style="font-size:.72rem;color:<?= $c ?>"><?= $l ?></div>
                        </div>
                        <?php endif; ?>
                        <?php if ($npe['apgar_5min'] !== null):
                            $s = $npe['apgar_5min'];
                            $c = $s >= 7 ? 'var(--accent)' : ($s >= 4 ? 'var(--warning)' : 'var(--danger)');
                            $l = $s >= 7 ? 'Normal' : ($s >= 4 ? 'Moderate concern' : 'Immediate attention');
                        ?>
                        <div style="background:rgba(255,255,255,.04);border-radius:var(--radius-md);padding:.75rem 1.25rem;text-align:center;min-width:120px">
                            <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;margin-bottom:.25rem">APGAR 5 min</div>
                            <div style="font-size:1.75rem;font-weight:900;color:<?= $c ?>"><?= $s ?></div>
                            <div style="font-size:.72rem;color:<?= $c ?>"><?= $l ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Measurements grid -->
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:.75rem;margin-bottom:1rem">
                        <?php
                        $measurements = [
                            'Weight'        => $npe['weight'] ? $npe['weight'].' kg' : null,
                            'Length'        => $npe['length'] ? $npe['length'].' cm' : null,
                            'Head Circ.'    => $npe['head_circumference'] ? $npe['head_circumference'].' cm' : null,
                            'Chest Circ.'   => $npe['chest_circumference'] ? $npe['chest_circumference'].' cm' : null,
                            'Abdomen Circ.' => $npe['abdomen_circumference'] ? $npe['abdomen_circumference'].' cm' : null,
                            'Sex'           => $npe['sex'],
                            'Placenta'      => $npe['placenta_type'],
                            'Blood Loss'    => $npe['estimated_blood_loss'] ? $npe['estimated_blood_loss'].' mL' : null,
                            'Midwife'       => $npe['attending_midwife'],
                        ];
                        foreach ($measurements as $label => $value): if (!$value) continue; ?>
                        <div style="background:rgba(255,255,255,.03);border-radius:var(--radius-md);padding:.75rem">
                            <div style="font-size:.7rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.2rem"><?= htmlspecialchars($label) ?></div>
                            <div style="font-size:.9rem;font-weight:600;color:var(--text-light)"><?= htmlspecialchars($value) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Essential Newborn Care checklist -->
                    <?php if (!empty($encDone)): ?>
                    <div style="margin-top:.75rem">
                        <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:.5rem;font-weight:600">Essential Newborn Care Completed:</div>
                        <div style="display:flex;flex-wrap:wrap;gap:.4rem">
                            <?php
                            $encLabels = [
                                'immediate_drying' => 'Immediate Drying',
                                'cord_clamping'    => 'Cord Clamping',
                                'weighing'         => 'Weighing',
                                'skin_to_skin'     => 'Skin to Skin',
                                'eye_prophylaxis'  => 'Eye Prophylaxis',
                                'vitamin_k'        => 'Vitamin K',
                                'hepatitis_b'      => 'Hepatitis B',
                                'bcg'              => 'BCG',
                                'screening'        => 'Newborn Screening',
                            ];
                            foreach ($enc as $key => $val):
                                if (!$val) continue;
                                $label = $encLabels[$key] ?? ucwords(str_replace('_',' ',$key));
                            ?>
                            <span class="badge badge-active" style="font-size:.72rem">✓ <?= htmlspecialchars($label) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>

        </div>
    </div>
</div>
<?php renderFooterScripts(); return; }

// ── No patient selected — show list of assigned clients ───────────────────────
$stmt = $db->prepare("
    SELECT u.*,
           (SELECT COUNT(*) FROM newborn_physical_examination npe WHERE npe.mother_id = u.id) AS exam_count
    FROM users u
    JOIN professional_assignments pa ON u.id = pa.mother_id
    WHERE pa.professional_id = ? AND pa.status = 'accepted' AND u.role = 'Mother'
    ORDER BY u.first_name
");
$stmt->execute([$userId]);
$clients = $stmt->fetchAll();

renderHead('Newborn Physical Records');
?>
<div class="dashboard-layout">
    <?php renderSidebar($role, 'newborn_physical'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Newborn Physical Records', $user); ?>
        <div class="page-content">

            <div class="page-header">
                <div>
                    <h1>👶 Newborn Physical Records</h1>
                    <p style="color:var(--text-muted);font-size:.88rem;margin-top:.3rem">Showing only your assigned clients.</p>
                </div>
            </div>

            <div class="card animate-slideUp">
                <?php if (empty($clients)): ?>
                <div style="text-align:center;padding:3rem;color:var(--text-muted)">
                    <div style="font-size:2.5rem;margin-bottom:.75rem">👶</div>
                    <p style="font-size:.95rem;font-weight:600">No assigned clients yet</p>
                    <p style="font-size:.85rem">Ask a mother to assign you from their Healthcare Professionals page.</p>
                </div>
                <?php else: ?>
                <div style="overflow-x:auto">
                    <table class="data-table">
                        <thead>
                            <tr><th>Patient</th><th>Email</th><th>Exam Records</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clients as $c): ?>
                            <tr>
                                <td>
                                    <div style="display:flex;align-items:center;gap:.75rem">
                                        <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--primary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;color:#fff;flex-shrink:0">
                                            <?= strtoupper(substr($c['first_name'],0,1).substr($c['last_name'],0,1)) ?>
                                        </div>
                                        <div style="font-weight:600;font-size:.9rem"><?= htmlspecialchars($c['first_name'].' '.$c['last_name']) ?></div>
                                    </div>
                                </td>
                                <td style="font-size:.85rem;color:var(--text-muted)"><?= htmlspecialchars($c['email']) ?></td>
                                <td>
                                    <span class="badge <?= $c['exam_count'] > 0 ? 'badge-active' : 'badge-pending' ?>">
                                        <i class="fa-solid fa-baby"></i> <?= (int)$c['exam_count'] ?> exam(s)
                                    </span>
                                </td>
                                <td>
                                    <a href="?patient_id=<?= $c['id'] ?>" class="btn btn-primary btn-sm">
                                        <i class="fa-solid fa-eye"></i> View Records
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
