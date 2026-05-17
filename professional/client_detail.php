<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['Midwife II', 'Midwife III', 'Midwife', 'Medical Technologist']);

$db           = getDB();
$professionalId = $_SESSION['user_id'];
$role         = $_SESSION['role'];
$clientId     = (int)($_GET['id'] ?? 0);

if (!$clientId) {
    header('Location: /ParentPal%20Maternal%20System/professional/client_requests.php');
    exit;
}

// ── ACCESS CONTROL: verify this professional is assigned to this client ───────
$stmt = $db->prepare("
    SELECT id FROM professional_assignments
    WHERE professional_id = ? AND mother_id = ? AND status = 'accepted'
    LIMIT 1
");
$stmt->execute([$professionalId, $clientId]);
if (!$stmt->fetch()) {
    http_response_code(403);
    echo '<div style="font-family:Arial;padding:3rem;text-align:center;color:#fff;background:#1A1A2E;min-height:100vh">
        <h2 style="color:#FF5C7A">Access Denied</h2>
        <p>You are not assigned to this client.</p>
        <a href="/ParentPal%20Maternal%20System/professional/client_requests.php" style="color:#6C63FF">← Back to My Clients</a>
    </div>';
    exit;
}

// Fetch professional user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$professionalId]);
$user = $stmt->fetch();

// Fetch client (mother)
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$clientId]);
$client = $stmt->fetch();

// Fetch newborn
$stmt = $db->prepare("SELECT * FROM newborns WHERE mother_id = ? LIMIT 1");
$stmt->execute([$clientId]);
$newborn = $stmt->fetch();

// Fetch clinical care record
$stmt = $db->prepare("SELECT * FROM clinical_care_records WHERE mother_id = ? AND verification_status='accepted' ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$clientId]);
$clinicalRecord = $stmt->fetch();

// Fetch vital signs (last 10)
$stmt = $db->prepare("SELECT * FROM vital_signs_records WHERE mother_id = ? ORDER BY date_recorded DESC, time_recorded DESC LIMIT 10");
$stmt->execute([$clientId]);
$vitalSigns = $stmt->fetchAll();

// Fetch maternal exams (last 5)
$stmt = $db->prepare("SELECT * FROM maternal_examination_records WHERE mother_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$clientId]);
$maternalExams = $stmt->fetchAll();

// Fetch newborn physical exams (last 5)
$npeRecords = [];
if ($newborn) {
    $stmt = $db->prepare("SELECT * FROM newborn_physical_examination WHERE newborn_id = ? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$newborn['id']]);
    $npeRecords = $stmt->fetchAll();
}

// Fetch lab results (last 10)
$stmt = $db->prepare("SELECT * FROM lab_results WHERE mother_id = ? ORDER BY test_date DESC LIMIT 10");
$stmt->execute([$clientId]);
$labResults = $stmt->fetchAll();

// Fetch upcoming appointments
$stmt = $db->prepare("SELECT * FROM schedule_records WHERE mother_id = ? AND appointment_date >= CURDATE() ORDER BY appointment_date ASC LIMIT 5");
$stmt->execute([$clientId]);
$appointments = $stmt->fetchAll();

renderHead('Client Records — ' . $client['first_name'] . ' ' . $client['last_name']);
?>
<div class="dashboard-layout">
    <?php renderSidebar($role, 'client_requests'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Client Records', $user); ?>
        <div class="page-content">

            <!-- Back button -->
            <div style="margin-bottom:1.25rem">
                <a href="/ParentPal%20Maternal%20System/professional/client_requests.php" class="btn btn-ghost btn-sm">
                    <i class="fa-solid fa-arrow-left"></i> Back to My Clients
                </a>
            </div>

            <!-- Client Profile Banner -->
            <div class="glass-card p-3 mb-3 animate-slideUp" style="background:linear-gradient(135deg,rgba(255,107,157,.15),rgba(108,99,255,.1));border-color:rgba(255,107,157,.3)">
                <div style="display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap">
                    <?php if ($client['profile_picture']): ?>
                    <img src="/ParentPal%20Maternal%20System/uploads/<?=htmlspecialchars($client['profile_picture'])?>"
                         style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:3px solid rgba(255,107,157,.4);flex-shrink:0">
                    <?php else: ?>
                    <div style="width:72px;height:72px;border-radius:50%;background:linear-gradient(135deg,var(--secondary),var(--primary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.5rem;color:#fff;flex-shrink:0">
                        <?=strtoupper(substr($client['first_name'],0,1).substr($client['last_name'],0,1))?>
                    </div>
                    <?php endif; ?>
                    <div style="flex:1">
                        <div style="font-family:'Poppins',sans-serif;font-size:1.3rem;font-weight:700">
                            <?=htmlspecialchars($client['first_name'].' '.$client['last_name'])?>
                        </div>
                        <div style="font-size:.85rem;color:var(--secondary);margin-bottom:.5rem">Mother / Patient</div>
                        <div style="display:flex;flex-wrap:wrap;gap:1rem;font-size:.82rem;color:var(--text-muted)">
                            <?php if ($client['email']): ?>
                            <span><i class="fa-solid fa-envelope"></i> <?=htmlspecialchars($client['email'])?></span>
                            <?php endif; ?>
                            <?php if ($client['phone']): ?>
                            <span><i class="fa-solid fa-phone"></i> <?=htmlspecialchars($client['phone'])?></span>
                            <?php endif; ?>
                            <?php if ($client['location']): ?>
                            <span><i class="fa-solid fa-location-dot"></i> <?=htmlspecialchars($client['location'])?></span>
                            <?php endif; ?>
                            <?php if ($client['birthday']): ?>
                            <span><i class="fa-solid fa-cake-candles"></i> <?=date('M d, Y',strtotime($client['birthday']))?> (<?=$client['age']?> yrs)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($newborn): ?>
                    <div style="background:rgba(0,212,170,.1);border:1px solid rgba(0,212,170,.25);border-radius:var(--radius-md);padding:.875rem 1.25rem;text-align:center">
                        <div style="font-size:1.5rem;margin-bottom:.25rem">👶</div>
                        <div style="font-weight:700;font-size:.9rem"><?=htmlspecialchars($newborn['first_name'].' '.$newborn['last_name'])?></div>
                        <div style="font-size:.75rem;color:var(--accent)">Newborn</div>
                        <?php if ($newborn['birth_weight']): ?>
                        <div style="font-size:.75rem;color:var(--text-muted)"><?=$newborn['birth_weight']?> kg</div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs mb-3" id="clientTabs">
                <button class="tab-btn active" data-tab="tab-vitals" onclick="switchTab('tab-vitals','clientTabs')">💓 Vital Signs</button>
                <button class="tab-btn" data-tab="tab-baby" onclick="switchTab('tab-baby','clientTabs')">👶 Baby / Child Info</button>
                <button class="tab-btn" data-tab="tab-clinical" onclick="switchTab('tab-clinical','clientTabs')">📋 Clinical Record</button>
                <?php if (in_array($role, ['Midwife III'])): ?>
                <button class="tab-btn" data-tab="tab-maternal" onclick="switchTab('tab-maternal','clientTabs')">🩺 Maternal Exams</button>
                <?php endif; ?>
                <?php if (in_array($role, ['Midwife'])): ?>
                <button class="tab-btn" data-tab="tab-newborn" onclick="switchTab('tab-newborn','clientTabs')">👶 Newborn Exams</button>
                <?php endif; ?>
                <?php if (in_array($role, ['Medical Technologist'])): ?>
                <button class="tab-btn" data-tab="tab-labs" onclick="switchTab('tab-labs','clientTabs')">🔬 Lab Results</button>
                <?php endif; ?>
                <button class="tab-btn" data-tab="tab-appointments" onclick="switchTab('tab-appointments','clientTabs')">📅 Appointments</button>
            </div>

            <!-- Baby / Child Info Tab — visible to ALL professional roles -->
            <div id="tab-baby" class="tab-content">
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem">👶 Baby / Child Information</h3>
                    <?php if (!$newborn): ?>
                    <div style="text-align:center;padding:2.5rem;color:var(--text-muted)">
                        <div style="font-size:2.5rem;margin-bottom:.75rem">👶</div>
                        <p style="font-size:.95rem;font-weight:600">No baby information yet</p>
                        <p style="font-size:.85rem">The mother has not submitted baby/child information yet.</p>
                    </div>
                    <?php else: ?>
                    <!-- Baby summary card -->
                    <div style="display:flex;align-items:center;gap:1.25rem;padding:1.25rem;background:linear-gradient(135deg,rgba(0,212,170,.1),rgba(108,99,255,.08));border:1px solid rgba(0,212,170,.25);border-radius:var(--radius-lg);margin-bottom:1.5rem">
                        <div style="width:64px;height:64px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--primary));display:flex;align-items:center;justify-content:center;font-size:1.75rem;flex-shrink:0">👶</div>
                        <div>
                            <div style="font-weight:700;font-size:1.1rem"><?=htmlspecialchars($newborn['first_name'].' '.$newborn['last_name'])?></div>
                            <div style="font-size:.82rem;color:var(--accent);margin-bottom:.3rem"><?=htmlspecialchars($newborn['sex'] ?? 'Sex not specified')?></div>
                            <div style="font-size:.78rem;color:var(--text-muted)">
                                Unique ID: <code style="background:rgba(108,99,255,.1);padding:.1rem .4rem;border-radius:4px;color:var(--primary-light)"><?=htmlspecialchars($newborn['unique_key'])?></code>
                            </div>
                        </div>
                    </div>

                    <!-- Baby details grid -->
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:1.5rem">
                        <?php
                        $babyFields = [
                            'Full Name'           => trim(($newborn['first_name']??'').' '.($newborn['last_name']??'')),
                            'Sex'                 => $newborn['sex'],
                            'Date of Birth'       => $newborn['birthday'] ? date('M d, Y',strtotime($newborn['birthday'])) : null,
                            'Blood Type'          => $newborn['blood_type'],
                            'Birth Weight'        => $newborn['birth_weight'] ? $newborn['birth_weight'].' kg' : null,
                            'APGAR Score (1 min)' => $newborn['apgar_score_1min'] !== null ? $newborn['apgar_score_1min'].'/10' : null,
                            'APGAR Score (5 min)' => $newborn['apgar_score_5min'] !== null ? $newborn['apgar_score_5min'].'/10' : null,
                        ];
                        foreach ($babyFields as $label => $value): if (!$value && $value !== '0') continue; ?>
                        <div style="background:rgba(0,212,170,.05);border:1px solid rgba(0,212,170,.15);border-radius:var(--radius-md);padding:.875rem">
                            <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.25rem"><?=htmlspecialchars($label)?></div>
                            <div style="font-size:.95rem;font-weight:600;color:var(--text-light)"><?=htmlspecialchars($value)?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- APGAR interpretation -->
                    <?php if ($newborn['apgar_score_1min'] !== null || $newborn['apgar_score_5min'] !== null): ?>
                    <div style="background:rgba(108,99,255,.06);border:1px solid rgba(108,99,255,.2);border-radius:var(--radius-md);padding:1rem;margin-bottom:1rem">
                        <div style="font-size:.82rem;font-weight:600;color:var(--primary-light);margin-bottom:.5rem">APGAR Score Interpretation</div>
                        <div style="display:flex;gap:1.5rem;flex-wrap:wrap;font-size:.82rem">
                            <?php if ($newborn['apgar_score_1min'] !== null):
                                $s1=$newborn['apgar_score_1min'];
                                $c1=$s1>=7?'var(--accent)':($s1>=4?'var(--warning)':'var(--danger)');
                                $l1=$s1>=7?'Normal':($s1>=4?'Moderate concern':'Immediate attention needed');
                            ?>
                            <span>1 min: <strong style="color:<?=$c1?>"><?=$s1?>/10 — <?=$l1?></strong></span>
                            <?php endif; ?>
                            <?php if ($newborn['apgar_score_5min'] !== null):
                                $s5=$newborn['apgar_score_5min'];
                                $c5=$s5>=7?'var(--accent)':($s5>=4?'var(--warning)':'var(--danger)');
                                $l5=$s5>=7?'Normal':($s5>=4?'Moderate concern':'Immediate attention needed');
                            ?>
                            <span>5 min: <strong style="color:<?=$c5?>"><?=$s5?>/10 — <?=$l5?></strong></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Newborn vital signs summary if available -->
                    <?php
                    $nbVitals = $db->prepare("SELECT * FROM vital_signs_records WHERE mother_id=? AND record_type='newborn' ORDER BY date_recorded DESC, time_recorded DESC LIMIT 5");
                    $nbVitals->execute([$clientId]);
                    $nbVitalRecords = $nbVitals->fetchAll();
                    if (!empty($nbVitalRecords)):
                    ?>
                    <div style="margin-top:1rem">
                        <div style="font-size:.88rem;font-weight:600;color:var(--text-muted);margin-bottom:.75rem">Recent Newborn Vital Signs</div>
                        <div style="overflow-x:auto">
                            <table class="data-table">
                                <thead><tr><th>Date</th><th>Pulse</th><th>Resp.</th><th>Temp</th><th>Urine</th><th>Stool</th></tr></thead>
                                <tbody>
                                    <?php foreach ($nbVitalRecords as $nv): ?>
                                    <tr>
                                        <td style="font-size:.82rem"><?=date('M d, Y',strtotime($nv['date_recorded']))?></td>
                                        <td><?=htmlspecialchars($nv['pulse_rate']?:'—')?> <span style="font-size:.75rem;color:var(--text-muted)">bpm</span></td>
                                        <td><?=htmlspecialchars($nv['respiratory_rate']?:'—')?></td>
                                        <td><?=htmlspecialchars($nv['temperature']?:'—')?> <span style="font-size:.75rem;color:var(--text-muted)">°C</span></td>
                                        <td style="font-size:.82rem"><?=htmlspecialchars($nv['urine']?:'—')?></td>
                                        <td style="font-size:.82rem"><?=htmlspecialchars($nv['stool']?:'—')?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Vital Signs Tab -->
            <div id="tab-vitals" class="tab-content active">
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem">💓 Vital Signs History</h3>
                    <?php if (empty($vitalSigns)): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted)">No vital signs recorded yet.</div>
                    <?php else: ?>
                    <div style="overflow-x:auto">
                        <table class="data-table">
                            <thead><tr><th>Date</th><th>Time</th><th>BP</th><th>Pulse</th><th>Resp.</th><th>Temp</th><th>Urine</th><th>Bleeding</th></tr></thead>
                            <tbody>
                                <?php foreach ($vitalSigns as $vs): ?>
                                <tr>
                                    <td style="font-size:.82rem"><?=date('M d, Y',strtotime($vs['date_recorded']))?></td>
                                    <td style="font-size:.82rem"><?=$vs['time_recorded']?date('h:i A',strtotime($vs['time_recorded'])):'—'?></td>
                                    <td style="font-weight:600"><?=htmlspecialchars($vs['blood_pressure']?:'—')?></td>
                                    <td><?=htmlspecialchars($vs['pulse_rate']?:'—')?></td>
                                    <td><?=htmlspecialchars($vs['respiratory_rate']?:'—')?></td>
                                    <td><?=htmlspecialchars($vs['temperature']?:'—')?></td>
                                    <td style="font-size:.82rem"><?=htmlspecialchars($vs['urine']?:'—')?></td>
                                    <td style="font-size:.82rem"><?=htmlspecialchars($vs['vaginal_bleeding']?:'—')?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Clinical Record Tab -->
            <div id="tab-clinical" class="tab-content">
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem">📋 Clinical Care Record</h3>
                    <?php if (!$clinicalRecord): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted)">No verified clinical record found.</div>
                    <?php else: ?>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">
                        <?php
                        $fields = [
                            'Family Case No.' => $clinicalRecord['family_case_number'],
                            'PhilHealth'      => $clinicalRecord['philhealth_member'],
                            'Blood Type'      => $clinicalRecord['blood_type'],
                            'Civil Status'    => $clinicalRecord['status'],
                            'Occupation'      => $clinicalRecord['occupation'],
                            'Religion'        => $clinicalRecord['religion'],
                            'Address'         => $clinicalRecord['complete_address'],
                            'Phone'           => $clinicalRecord['cellphone'],
                            'Chief Complaints'=> $clinicalRecord['chief_complaints'],
                            'Admitting Dx (Mother)' => $clinicalRecord['admitting_diagnosis_mother'],
                        ];
                        foreach ($fields as $label => $value): if (!$value) continue; ?>
                        <div style="background:rgba(255,255,255,.03);border-radius:var(--radius-md);padding:.875rem">
                            <div style="font-size:.75rem;color:var(--text-dim);margin-bottom:.25rem"><?=htmlspecialchars($label)?></div>
                            <div style="font-size:.9rem;font-weight:500"><?=htmlspecialchars($value)?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Maternal Exams Tab (Midwife III only) -->
            <?php if (in_array($role, ['Midwife III'])): ?>
            <div id="tab-maternal" class="tab-content">
                <?php if (empty($maternalExams)): ?>
                <div class="card animate-slideUp" style="text-align:center;padding:2.5rem;color:var(--text-muted)">
                    <div style="font-size:2.5rem;margin-bottom:.75rem">🩺</div>
                    <p style="font-size:.95rem;font-weight:600">No maternal examination records yet</p>
                </div>
                <?php else: ?>
                <?php foreach ($maternalExams as $i => $ex): ?>
                <div class="card animate-slideUp mb-3">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:.5rem">
                        <h3 style="font-size:1rem">🩺 Examination #<?= count($maternalExams) - $i ?> — <?= date('M d, Y h:i A', strtotime($ex['created_at'])) ?></h3>
                        <?php if ($ex['attending_physician']): ?>
                        <span style="font-size:.8rem;color:var(--text-muted)">By: <?= htmlspecialchars($ex['attending_physician']) ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- History of Present Condition -->
                    <?php if ($ex['history_narrative']): ?>
                    <div style="background:rgba(255,255,255,.03);border-radius:var(--radius-md);padding:1rem;margin-bottom:1rem;border-left:3px solid var(--primary)">
                        <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.4rem">History of Present Condition</div>
                        <div style="font-size:.9rem;line-height:1.6"><?= nl2br(htmlspecialchars($ex['history_narrative'])) ?></div>
                    </div>
                    <?php endif; ?>

                    <!-- Physical Examination Vitals -->
                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:.75rem;margin-bottom:1rem">
                        <?php
                        $vitals = [
                            'LMP'           => $ex['lmp'] ? date('M d, Y', strtotime($ex['lmp'])) : null,
                            'EDC'           => $ex['edc'] ? date('M d, Y', strtotime($ex['edc'])) : null,
                            'AOG'           => $ex['aog'],
                            'G/P/A'         => ($ex['gravida']??'').'/'.($ex['para']??'').'/'.($ex['abortus']??''),
                            'Weight'        => $ex['weight'] ? $ex['weight'].' kg' : null,
                            'BP'            => $ex['blood_pressure'],
                            'FH'            => $ex['fundal_height'] ? $ex['fundal_height'].' cm' : null,
                            'FHT'           => $ex['fetal_heart_tone'],
                            'WC'            => $ex['waist_circumference'] ? $ex['waist_circumference'].' cm' : null,
                            'IE'            => $ex['internal_examination'],
                            'Presentation'  => $ex['presentation'],
                            'Temperature'   => $ex['temperature'] ? $ex['temperature'].'°C' : null,
                            'Discharges'    => $ex['discharges'],
                            'BOW'           => $ex['bow'],
                        ];
                        foreach ($vitals as $label => $value): if (!$value && $value !== '0') continue; ?>
                        <div style="background:rgba(255,255,255,.04);border-radius:var(--radius-md);padding:.75rem;text-align:center">
                            <div style="font-size:.68rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.2rem"><?= $label ?></div>
                            <div style="font-size:.9rem;font-weight:700;color:var(--text-light)"><?= htmlspecialchars($value) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Assessment Table -->
                    <?php
                    $assessments = [
                        'SKIN'        => ['Normal'=>$ex['skin_normal']??0, 'Pale'=>$ex['skin_pale']??0, 'Yellowish'=>$ex['skin_yellowish']??0, 'Hematoma'=>$ex['skin_hematoma']??0],
                        'CONJUNCTIVA' => ['Normal'=>$ex['conjunctiva_normal']??0, 'Pale'=>$ex['conjunctiva_pale']??0, 'Yellowish'=>$ex['conjunctiva_yellowish']??0],
                        'NECK'        => ['Normal'=>$ex['neck_normal']??0, 'Neck Mass'=>$ex['neck_mass']??0, 'Enlarged Lymph Nodes'=>$ex['neck_enlarged_lymph']??0],
                        'BREAST'      => ['Normal'=>$ex['breast_normal']??0, 'Mass'=>$ex['breast_mass']??0, 'Nipple Enlarged'=>$ex['breast_nipple_enlarged']??0],
                        'ABDOMEN'     => ['Normal'=>$ex['abdomen_normal']??0, 'Abdominal Mass'=>$ex['abdomen_mass']??0, 'Varicosities'=>$ex['abdomen_varicosities']??0],
                        'EXTREMITIES' => ['Normal'=>$ex['extremities_normal']??0, 'Edema'=>$ex['extremities_edema']??0, 'Varicosities'=>$ex['extremities_varicosities']??0],
                    ];
                    $hasAssessment = false;
                    foreach ($assessments as $findings) { foreach ($findings as $v) { if ($v) { $hasAssessment = true; break 2; } } }
                    if ($hasAssessment):
                    ?>
                    <div style="margin-bottom:1rem">
                        <div style="font-size:.78rem;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:.5rem">Assessment</div>
                        <div style="overflow-x:auto">
                            <table style="width:100%;border-collapse:collapse;font-size:.82rem">
                                <tbody>
                                <?php foreach ($assessments as $area => $findings): ?>
                                <tr style="border-bottom:1px solid var(--glass-border)">
                                    <td style="padding:.5rem .75rem;font-weight:700;font-style:italic;width:110px;color:var(--text-light)"><?= $area ?></td>
                                    <td style="padding:.5rem .75rem">
                                        <?php
                                        $found = [];
                                        foreach ($findings as $label => $val) { if ($val) $found[] = $label; }
                                        if (empty($found)): ?>
                                        <span style="color:var(--text-dim)">—</span>
                                        <?php else: ?>
                                        <?php foreach ($found as $f): ?>
                                        <span class="badge <?= $f==='Normal'?'badge-active':'badge-pending' ?>" style="margin-right:.3rem"><?= htmlspecialchars($f) ?></span>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Pelvic Examination -->
                    <?php
                    $perineum = array_filter(['Scars'=>$ex['perineum_scars']??0,'Severe Varicosities'=>$ex['perineum_severe_varicosities']??0,'Lacerations'=>$ex['perineum_lacerations']??0,'Warts/Mass'=>$ex['perineum_warts_mass']??0]);
                    $vagina   = array_filter(["Bartholin's Cyst"=>$ex['vagina_bartholin_cyst']??0,"Warts/Skene's Gland Discharge"=>$ex['vagina_warts_skene']??0,'Cystocele/Rectocoele'=>$ex['vagina_cystocele_rectocoele']??0,'Purulent Discharge/Bleeding'=>$ex['vagina_purulent_bleeding']??0,'Erosion/Polyp/Foreign Body'=>$ex['vagina_erosion_polyp']??0]);
                    $hasPelvic = !empty($perineum) || !empty($vagina) || $ex['cervix_consistency'] || $ex['cervix_dilatation'];
                    if ($hasPelvic):
                    ?>
                    <div style="background:rgba(255,255,255,.03);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:1rem;margin-bottom:1rem">
                        <div style="font-size:.78rem;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:.75rem">Pelvic Examination</div>
                        <?php if (!empty($perineum)): ?>
                        <div style="margin-bottom:.5rem"><span style="font-size:.8rem;font-weight:600;color:var(--primary-light)">Perineum: </span>
                        <?php foreach (array_keys($perineum) as $p): ?><span class="badge badge-pending" style="margin-right:.3rem;font-size:.72rem"><?= htmlspecialchars($p) ?></span><?php endforeach; ?></div>
                        <?php endif; ?>
                        <?php if (!empty($vagina)): ?>
                        <div style="margin-bottom:.5rem"><span style="font-size:.8rem;font-weight:600;color:var(--primary-light)">Vagina: </span>
                        <?php foreach (array_keys($vagina) as $v): ?><span class="badge badge-pending" style="margin-right:.3rem;font-size:.72rem"><?= htmlspecialchars($v) ?></span><?php endforeach; ?></div>
                        <?php endif; ?>
                        <?php if ($ex['cervix_consistency'] || $ex['cervix_dilatation'] || $ex['cervix_palpable_presenting'] || $ex['cervix_bag_of_water']): ?>
                        <div><span style="font-size:.8rem;font-weight:600;color:var(--primary-light)">Cervix: </span>
                        <?php if ($ex['cervix_consistency']): ?><span class="badge badge-info" style="margin-right:.3rem;font-size:.72rem">Consistency: <?= htmlspecialchars($ex['cervix_consistency']) ?></span><?php endif; ?>
                        <?php if ($ex['cervix_dilatation']): ?><span class="badge badge-info" style="margin-right:.3rem;font-size:.72rem">Dilatation: <?= htmlspecialchars($ex['cervix_dilatation']) ?></span><?php endif; ?>
                        <?php if ($ex['cervix_bag_of_water']): ?><span class="badge badge-info" style="margin-right:.3rem;font-size:.72rem">BOW: <?= htmlspecialchars($ex['cervix_bag_of_water']) ?></span><?php endif; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Admitting Diagnosis -->
                    <?php if ($ex['admitting_diagnosis']): ?>
                    <div style="background:rgba(108,99,255,.06);border:1px solid rgba(108,99,255,.2);border-radius:var(--radius-md);padding:1rem">
                        <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.3rem">Admitting Diagnosis</div>
                        <div style="font-size:.9rem;font-weight:500"><?= nl2br(htmlspecialchars($ex['admitting_diagnosis'])) ?></div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Newborn Exams Tab (Midwife only) -->
            <?php if (in_array($role, ['Midwife'])): ?>
            <div id="tab-newborn" class="tab-content">
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem">👶 Newborn Physical Examination Records</h3>
                    <?php if (empty($npeRecords)): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted)">No newborn examination records yet.</div>
                    <?php else: ?>
                    <div style="overflow-x:auto">
                        <table class="data-table">
                            <thead><tr><th>Date</th><th>Baby Name</th><th>Weight</th><th>APGAR 1min</th><th>APGAR 5min</th><th>Head Circ.</th></tr></thead>
                            <tbody>
                                <?php foreach ($npeRecords as $np): ?>
                                <tr>
                                    <td style="font-size:.82rem"><?=date('M d, Y',strtotime($np['created_at']))?></td>
                                    <td style="font-weight:600"><?=htmlspecialchars($np['baby_name']?:'—')?></td>
                                    <td><?=$np['weight']?htmlspecialchars($np['weight']).' kg':'—'?></td>
                                    <td><?php $a=$np['apgar_1min']; echo $a!==null?"<span class='badge ".($a>=7?'badge-active':($a>=4?'badge-pending':'badge-rejected'))."'>$a</span>":'—'; ?></td>
                                    <td><?php $a=$np['apgar_5min']; echo $a!==null?"<span class='badge ".($a>=7?'badge-active':($a>=4?'badge-pending':'badge-rejected'))."'>$a</span>":'—'; ?></td>
                                    <td><?=$np['head_circumference']?htmlspecialchars($np['head_circumference']).' cm':'—'?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Lab Results Tab (Medical Technologist only) -->
            <?php if (in_array($role, ['Medical Technologist'])): ?>
            <div id="tab-labs" class="tab-content">
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem">🔬 Lab Results</h3>
                    <?php if (empty($labResults)): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted)">No lab results recorded yet.</div>
                    <?php else: ?>
                    <div style="overflow-x:auto">
                        <table class="data-table">
                            <thead><tr><th>Date</th><th>Test Type</th><th>Result</th><th>Reference</th><th>Interpretation</th></tr></thead>
                            <tbody>
                                <?php foreach ($labResults as $lr):
                                    $rd = json_decode($lr['results_data']??'{}', true);
                                    $interp = $lr['interpretation']??'';
                                    $bc = match(strtolower($interp)){
                                        'normal'=>'badge-active','abnormal'=>'badge-rejected',
                                        'reactive'=>'badge-rejected','non-reactive'=>'badge-active',
                                        default=>'badge-pending'
                                    };
                                ?>
                                <tr>
                                    <td style="font-size:.82rem"><?=date('M d, Y',strtotime($lr['test_date']))?></td>
                                    <td style="font-weight:600"><?=htmlspecialchars($lr['test_type'])?></td>
                                    <td><?=htmlspecialchars($rd['value']??'—')?></td>
                                    <td style="font-size:.82rem;color:var(--text-muted)"><?=htmlspecialchars($rd['reference_range']??'—')?></td>
                                    <td><?=$interp?"<span class='badge $bc'>".htmlspecialchars(ucfirst($interp))."</span>":'—'?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Appointments Tab -->
            <div id="tab-appointments" class="tab-content">
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem">📅 Upcoming Appointments</h3>
                    <?php if (empty($appointments)): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted)">No upcoming appointments.</div>
                    <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($appointments as $appt): ?>
                        <div class="timeline-item">
                            <div class="timeline-dot accent"></div>
                            <div class="timeline-time"><?=date('M d, Y',strtotime($appt['appointment_date']))?> <?=$appt['appointment_time']?date('h:i A',strtotime($appt['appointment_time'])):''?></div>
                            <div class="timeline-title"><?=htmlspecialchars($appt['appointment_type'])?></div>
                            <?php if ($appt['notes']): ?>
                            <div class="timeline-desc"><?=htmlspecialchars($appt['notes'])?></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>
<?php renderFooterScripts(); ?>
