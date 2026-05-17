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

$recordId  = (int)($_GET['id'] ?? 0);
$patientId = (int)($_GET['patient'] ?? 0);

if (!$recordId || !$patientId) {
    header('Location: /ParentPal%20Maternal%20System/records/clinical_care.php');
    exit;
}

// Access control: professional must be assigned to this patient
$check = $db->prepare("SELECT id FROM professional_assignments WHERE professional_id=? AND mother_id=? AND status='accepted'");
$check->execute([$userId, $patientId]);
if (!$check->fetch()) {
    http_response_code(403);
    echo '<div style="font-family:Arial;padding:3rem;text-align:center;color:#fff;background:#1A1A2E;min-height:100vh"><h2 style="color:#FF5C7A">Access Denied</h2><p>You are not assigned to this patient.</p><a href="/ParentPal%20Maternal%20System/records/clinical_care.php" style="color:#6C63FF">&#x2190; Back</a></div>';
    exit;
}

// Fetch record
$stmt = $db->prepare("SELECT ccr.*, u.first_name, u.last_name, u.email FROM clinical_care_records ccr JOIN users u ON ccr.mother_id=u.id WHERE ccr.id=? AND ccr.mother_id=?");
$stmt->execute([$recordId, $patientId]);
$record = $stmt->fetch();

if (!$record) {
    header('Location: /ParentPal%20Maternal%20System/records/clinical_care.php');
    exit;
}

// Fetch history
$stmt = $db->prepare("SELECT * FROM history_physical_examination WHERE clinical_care_record_id=? LIMIT 1");
$stmt->execute([$recordId]);
$history = $stmt->fetch();

// Fetch newborn
$stmt = $db->prepare("SELECT * FROM newborns WHERE mother_id=? LIMIT 1");
$stmt->execute([$patientId]);
$newborn = $stmt->fetch();

// Fetch documents
$stmt = $db->prepare("SELECT * FROM clinical_care_documents WHERE clinical_care_record_id=? AND doc_status='accepted' ORDER BY document_type");
$stmt->execute([$recordId]);
$docs = $stmt->fetchAll();

renderHead('Clinical Record — ' . $record['first_name'] . ' ' . $record['last_name']);
?>
<div class="dashboard-layout">
    <?php renderSidebar($role, 'clinical_care'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('Clinical Care Record', $user); ?>
        <div class="page-content">

            <div style="margin-bottom:1.25rem">
                <a href="/ParentPal%20Maternal%20System/records/clinical_care.php" class="btn btn-ghost btn-sm">
                    <i class="fa-solid fa-arrow-left"></i> Back to Records
                </a>
            </div>

            <!-- Patient Banner -->
            <div class="glass-card p-3 mb-3 animate-slideUp" style="background:linear-gradient(135deg,rgba(255,107,157,.15),rgba(108,99,255,.1));border-color:rgba(255,107,157,.3)">
                <div style="display:flex;align-items:center;gap:1rem">
                    <div style="width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,var(--secondary),var(--primary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.2rem;color:#fff;flex-shrink:0">
                        <?= strtoupper(substr($record['first_name'],0,1).substr($record['last_name'],0,1)) ?>
                    </div>
                    <div>
                        <div style="font-weight:700;font-size:1.1rem"><?= htmlspecialchars($record['first_name'].' '.$record['last_name']) ?></div>
                        <div style="font-size:.82rem;color:var(--text-muted)"><?= htmlspecialchars($record['email']) ?></div>
                        <div style="margin-top:.3rem">
                            <span class="badge badge-active">Verified Record</span>
                            <?php if ($record['family_case_number']): ?>
                            <span style="font-size:.78rem;color:var(--text-muted);margin-left:.5rem">Case #<?= htmlspecialchars($record['family_case_number']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs mb-3" id="clinTabs">
                <button class="tab-btn active" data-tab="clin-admission" onclick="switchTab('clin-admission','clinTabs')">📋 Admission Form</button>
                <button class="tab-btn" data-tab="clin-baby" onclick="switchTab('clin-baby','clinTabs')">👶 Baby / Child Info</button>
                <button class="tab-btn" data-tab="clin-history" onclick="switchTab('clin-history','clinTabs')">🩺 History & Physical Exam</button>
                <button class="tab-btn" data-tab="clin-docs" onclick="switchTab('clin-docs','clinTabs')">📎 Documents (<?= count($docs) ?>)</button>
            </div>

            <!-- Admission Tab -->
            <div id="clin-admission" class="tab-content active">
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem">Patient Information</h3>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                        <?php
                        $fields = [
                            'Family Case No.'       => $record['family_case_number'],
                            'PhilHealth'            => $record['philhealth_member'],
                            'Patient Name'          => $record['patient_name'],
                            'Sex'                   => $record['sex'],
                            'Age'                   => $record['age'],
                            'Birthday'              => $record['birthday'] ? date('M d, Y',strtotime($record['birthday'])) : null,
                            'Civil Status'          => $record['status'],
                            'Blood Type'            => $record['blood_type'],
                            'Place of Birth'        => $record['place_of_birth'],
                            'Occupation'            => $record['occupation'],
                            'Religion'              => $record['religion'],
                            'Address'               => $record['complete_address'],
                            'Phone'                 => $record['cellphone'],
                            'Father Name'           => $record['father_name'],
                            'Mother Maiden Name'    => $record['mother_maiden_name'],
                            'Spouse Name'           => $record['spouse_name'],
                            'Chief Complaints'      => $record['chief_complaints'],
                            'Admitting Dx (Mother)' => $record['admitting_diagnosis_mother'],
                            'Admitting Dx (Newborn)'=> $record['admitting_diagnosis_newborn'],
                            'Attendant Midwife'     => $record['attendant_midwife'],
                        ];
                        foreach ($fields as $label => $value): if (!$value) continue; ?>
                        <div style="background:rgba(255,255,255,.03);border-radius:var(--radius-md);padding:.875rem">
                            <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.25rem"><?= htmlspecialchars($label) ?></div>
                            <div style="font-size:.9rem;font-weight:500"><?= htmlspecialchars($value) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Baby / Child Info Tab -->
            <div id="clin-baby" class="tab-content">
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem">👶 Baby / Child Information</h3>
                    <?php if (!$newborn): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted)">
                        <div style="font-size:2rem;margin-bottom:.5rem">👶</div>
                        <p>No baby information submitted yet.</p>
                    </div>
                    <?php else: ?>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                        <?php
                        $bf = [
                            'Full Name'           => trim(($newborn['first_name']??'').' '.($newborn['last_name']??'')),
                            'Sex'                 => $newborn['sex'],
                            'Date of Birth'       => $newborn['birthday'] ? date('M d, Y',strtotime($newborn['birthday'])) : null,
                            'Blood Type'          => $newborn['blood_type'],
                            'Birth Weight'        => $newborn['birth_weight'] ? $newborn['birth_weight'].' kg' : null,
                            'APGAR Score (1 min)' => $newborn['apgar_score_1min'] !== null ? $newborn['apgar_score_1min'].'/10' : null,
                            'APGAR Score (5 min)' => $newborn['apgar_score_5min'] !== null ? $newborn['apgar_score_5min'].'/10' : null,
                            'Unique Key'          => $newborn['unique_key'],
                        ];
                        foreach ($bf as $label => $value): if (!$value && $value !== '0') continue; ?>
                        <div style="background:rgba(0,212,170,.05);border:1px solid rgba(0,212,170,.15);border-radius:var(--radius-md);padding:.875rem">
                            <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.25rem"><?= htmlspecialchars($label) ?></div>
                            <div style="font-size:.9rem;font-weight:600;color:var(--text-light)"><?= htmlspecialchars($value) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ($newborn['apgar_score_1min'] !== null || $newborn['apgar_score_5min'] !== null): ?>
                    <div style="margin-top:1rem;background:rgba(108,99,255,.06);border:1px solid rgba(108,99,255,.2);border-radius:var(--radius-md);padding:1rem">
                        <div style="font-size:.82rem;font-weight:600;color:var(--primary-light);margin-bottom:.5rem">APGAR Interpretation</div>
                        <div style="display:flex;gap:1.5rem;flex-wrap:wrap;font-size:.82rem">
                            <?php if ($newborn['apgar_score_1min'] !== null):
                                $s=$newborn['apgar_score_1min'];
                                $c=$s>=7?'var(--accent)':($s>=4?'var(--warning)':'var(--danger)');
                                $l=$s>=7?'Normal':($s>=4?'Moderate concern':'Immediate attention');
                            ?><span>1 min: <strong style="color:<?=$c?>"><?=$s?>/10 — <?=$l?></strong></span><?php endif; ?>
                            <?php if ($newborn['apgar_score_5min'] !== null):
                                $s=$newborn['apgar_score_5min'];
                                $c=$s>=7?'var(--accent)':($s>=4?'var(--warning)':'var(--danger)');
                                $l=$s>=7?'Normal':($s>=4?'Moderate concern':'Immediate attention');
                            ?><span>5 min: <strong style="color:<?=$c?>"><?=$s?>/10 — <?=$l?></strong></span><?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- History Tab -->
            <div id="clin-history" class="tab-content">                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem">History & Physical Examination</h3>
                    <?php if (!$history): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted)">No history/physical exam data available.</div>
                    <?php else: ?>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem">
                        <?php
                        $hFields = [
                            'LMP'                 => $history['lmp'] ? date('M d, Y',strtotime($history['lmp'])) : null,
                            'EDC'                 => $history['edc'] ? date('M d, Y',strtotime($history['edc'])) : null,
                            'AOG'                 => $history['aog'],
                            'G/P/A'               => ($history['gravida']??'').'/'.(($history['para']??'')).'/'.(($history['abortus']??'')),
                            'Weight (kg)'         => $history['weight'],
                            'Blood Pressure'      => $history['blood_pressure'],
                            'Fundal Height'       => $history['fundal_height'],
                            'Fetal Heart Tone'    => $history['fetal_heart_tone'],
                            'Temperature'         => $history['temperature'],
                            'Presentation'        => $history['presentation'],
                            'BOW'                 => $history['bow'],
                            'Skin'                => $history['skin_exam'],
                            'Conjunctiva'         => $history['conjunctiva_exam'],
                            'Neck'                => $history['neck_exam'],
                            'Breast'              => $history['breast_exam'],
                            'Abdomen'             => $history['abdomen_exam'],
                            'Extremities'         => $history['extremities_exam'],
                            'Attending Physician' => $history['attending_physician'],
                        ];
                        foreach ($hFields as $label => $value): if (!$value && $value !== '0') continue; ?>
                        <div style="background:rgba(255,255,255,.03);border-radius:var(--radius-md);padding:.875rem">
                            <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.25rem"><?= htmlspecialchars($label) ?></div>
                            <div style="font-size:.9rem;font-weight:500"><?= htmlspecialchars($value) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Documents Tab -->
            <div id="clin-docs" class="tab-content">
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem">Accepted Documents</h3>
                    <?php if (empty($docs)): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted)">No accepted documents available.</div>
                    <?php else: ?>
                    <div style="display:flex;flex-direction:column;gap:.75rem">
                        <?php foreach ($docs as $doc):
                            $ext = strtolower(pathinfo($doc['document_path'], PATHINFO_EXTENSION));
                            $docUrl = '/ParentPal%20Maternal%20System/uploads/' . htmlspecialchars($doc['document_path']);
                        ?>
                        <div style="display:flex;align-items:center;gap:.875rem;padding:.875rem;background:rgba(255,255,255,.03);border:1px solid var(--glass-border);border-radius:var(--radius-md)">
                            <div style="font-size:1.5rem;flex-shrink:0"><?= in_array($ext,['jpg','jpeg','png']) ? '🖼️' : '📄' ?></div>
                            <div style="flex:1;min-width:0">
                                <div style="font-size:.85rem;font-weight:600"><?= htmlspecialchars(basename($doc['document_path'])) ?></div>
                                <div style="font-size:.75rem;color:var(--text-muted)"><?= htmlspecialchars(ucwords(str_replace('_',' ',$doc['document_type']))) ?></div>
                            </div>
                            <a href="<?= $docUrl ?>" target="_blank" class="btn btn-primary btn-sm">
                                <i class="fa-solid fa-eye"></i> View
                            </a>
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
