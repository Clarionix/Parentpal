<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

requireRole(['ASW-THCBH']);

$db      = getDB();
$adminId = $_SESSION['user_id'];
$csrf    = generateCSRF();
$stmt    = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$adminId]);
$admin   = $stmt->fetch();

$recordId = (int)($_GET['id'] ?? 0);
if (!$recordId) {
    header('Location: /ParentPal%20Maternal%20System/admin/patient_records.php');
    exit;
}

$msg = ''; $msgType = '';

// ── Handle POST actions ───────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && validateCSRF($_POST['csrf_token'] ?? '')) {
    $action  = sanitize($_POST['action'] ?? '');
    $section = sanitize($_POST['section'] ?? '');
    $reason  = sanitize($_POST['reason'] ?? '');
    $docId   = (int)($_POST['doc_id'] ?? 0);

    if ($action === 'accept_admission') {
        $db->prepare("UPDATE clinical_care_records SET admission_status='accepted', admission_rejection=NULL WHERE id=?")->execute([$recordId]);
        logAdminActivity($adminId,'Accepted Admission Form','clinical_care_records',$recordId,'Admission form accepted.');
        $msg = 'Admission Form accepted.'; $msgType = 'success';

    } elseif ($action === 'reject_admission') {
        if (empty(trim($reason))) { $msg = 'Rejection reason required.'; $msgType = 'error'; }
        else {
            $db->prepare("UPDATE clinical_care_records SET admission_status='rejected', admission_rejection=? WHERE id=?")->execute([$reason,$recordId]);
            logAdminActivity($adminId,'Rejected Admission Form','clinical_care_records',$recordId,'Reason: '.$reason);
            $msg = 'Admission Form rejected.'; $msgType = 'error';
        }

    } elseif ($action === 'accept_history') {
        $db->prepare("UPDATE clinical_care_records SET history_status='accepted', history_rejection=NULL WHERE id=?")->execute([$recordId]);
        logAdminActivity($adminId,'Accepted History/PE','clinical_care_records',$recordId,'History & Physical Exam accepted.');
        $msg = 'History & Physical Exam accepted.'; $msgType = 'success';

    } elseif ($action === 'reject_history') {
        if (empty(trim($reason))) { $msg = 'Rejection reason required.'; $msgType = 'error'; }
        else {
            $db->prepare("UPDATE clinical_care_records SET history_status='rejected', history_rejection=? WHERE id=?")->execute([$reason,$recordId]);
            logAdminActivity($adminId,'Rejected History/PE','clinical_care_records',$recordId,'Reason: '.$reason);
            $msg = 'History & Physical Exam rejected.'; $msgType = 'error';
        }

    } elseif ($action === 'accept_doc' && $docId) {
        $db->prepare("UPDATE clinical_care_documents SET doc_status='accepted', doc_rejection=NULL WHERE id=? AND clinical_care_record_id=?")->execute([$docId,$recordId]);
        logAdminActivity($adminId,'Accepted Document','clinical_care_documents',$docId,'Document accepted.');
        $msg = 'Document accepted.'; $msgType = 'success';

    } elseif ($action === 'reject_doc' && $docId) {
        if (empty(trim($reason))) { $msg = 'Rejection reason required.'; $msgType = 'error'; }
        else {
            $db->prepare("UPDATE clinical_care_documents SET doc_status='rejected', doc_rejection=? WHERE id=? AND clinical_care_record_id=?")->execute([$reason,$docId,$recordId]);
            logAdminActivity($adminId,'Rejected Document','clinical_care_documents',$docId,'Reason: '.$reason);
            $msg = 'Document rejected.'; $msgType = 'error';
        }
    }

    // Auto-update overall verification_status based on all sections
    if (empty($msg) || $msgType === 'success') {
        $rec = $db->prepare("SELECT admission_status, history_status FROM clinical_care_records WHERE id=?");
        $rec->execute([$recordId]);
        $statuses = $rec->fetch();
        $docs = $db->prepare("SELECT doc_status FROM clinical_care_documents WHERE clinical_care_record_id=?");
        $docs->execute([$recordId]);
        $docStatuses = $docs->fetchAll(PDO::FETCH_COLUMN);

        $allStatuses = [$statuses['admission_status'], $statuses['history_status']];
        foreach ($docStatuses as $ds) $allStatuses[] = $ds;

        if (in_array('rejected', $allStatuses)) {
            $overall = 'rejected';
        } elseif (count(array_filter($allStatuses, fn($s) => $s === 'accepted')) === count($allStatuses) && count($allStatuses) > 0) {
            $overall = 'accepted';
        } else {
            $overall = 'pending';
        }
        $db->prepare("UPDATE clinical_care_records SET verification_status=?, verified_by=? WHERE id=?")->execute([$overall,$adminId,$recordId]);
    }
}

// ── Fetch data ────────────────────────────────────────────────────────────────
$stmt = $db->prepare("
    SELECT ccr.*, u.first_name, u.last_name, u.email, u.phone, u.profile_picture
    FROM clinical_care_records ccr
    JOIN users u ON ccr.mother_id = u.id
    WHERE ccr.id = ?
");
$stmt->execute([$recordId]);
$record = $stmt->fetch();

if (!$record) {
    header('Location: /ParentPal%20Maternal%20System/admin/patient_records.php');
    exit;
}

$stmt = $db->prepare("SELECT * FROM history_physical_examination WHERE clinical_care_record_id = ? LIMIT 1");
$stmt->execute([$recordId]);
$history = $stmt->fetch();

// Fetch maternal examination records for this mother (if any exist)
$stmt = $db->prepare("SELECT * FROM maternal_examination_records WHERE mother_id = ? ORDER BY created_at DESC LIMIT 5");
$stmt->execute([$record['mother_id']]);
$maternalExams = $stmt->fetchAll();

$stmt = $db->prepare("SELECT * FROM clinical_care_documents WHERE clinical_care_record_id = ? ORDER BY document_type, uploaded_at ASC");
$stmt->execute([$recordId]);
$docs = $stmt->fetchAll();

// Fetch baby/newborn record linked to this mother
$stmt = $db->prepare("SELECT * FROM newborns WHERE mother_id = ? LIMIT 1");
$stmt->execute([$record['mother_id']]);
$newborn = $stmt->fetch();

$docTypeLabels = [
    'mother_baby_booklet' => 'Mother and Baby Booklet / Prenatal Record',
    'hospital_discharge'  => 'Hospital Discharge Papers / Medical Records',
    'valid_id'            => 'Valid ID',
    'philhealth_id'       => 'PhilHealth ID / MDR',
    'barangay_clearance'  => 'Barangay Clearance / Proof of Residence',
    'birth_record'        => "Baby's Birth Record / Immunization Card",
    'lab_results'         => 'Previous Laboratory Results',
    'prescription'        => 'Prescription / Medication Records',
];
$docIcons = ['mother_baby_booklet'=>'📗','hospital_discharge'=>'🏥','valid_id'=>'🪪',
             'philhealth_id'=>'💳','barangay_clearance'=>'📜','birth_record'=>'👶',
             'lab_results'=>'🧪','prescription'=>'💊'];

$docsByType = [];
foreach ($docs as $doc) $docsByType[$doc['document_type']][] = $doc;

// Helper: status badge HTML
function statusBadge($status, $rejection = null) {
    $map = ['accepted'=>['badge-active','✅','Accepted'],
            'rejected'=>['badge-rejected','❌','Rejected'],
            'pending' =>['badge-pending','⏳','Pending']];
    [$cls,$icon,$label] = $map[$status] ?? $map['pending'];
    $html = "<span class='badge $cls'>$icon $label</span>";
    if ($status === 'rejected' && $rejection) {
        $html .= "<div style='font-size:.75rem;color:var(--danger);margin-top:.3rem'>Reason: " . htmlspecialchars($rejection) . "</div>";
    }
    return $html;
}

// Helper: inline accept/reject form
function verifyForm($csrf, $acceptAction, $rejectAction, $extraFields = '') {
    return "
    <div class='verify-actions' style='display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.75rem'>
        <form method='POST' style='display:inline'>
            <input type='hidden' name='csrf_token' value='$csrf'>
            <input type='hidden' name='action' value='$acceptAction'>
            $extraFields
            <button type='submit' class='btn btn-accent btn-sm'>
                <i class='fa-solid fa-check'></i> Accept
            </button>
        </form>
        <button type='button' class='btn btn-sm' style='background:rgba(255,92,122,.15);color:var(--danger);border:1px solid rgba(255,92,122,.3)'
            onclick=\"toggleRejectForm(this)\">
            <i class='fa-solid fa-xmark'></i> Reject
        </button>
    </div>
    <div class='reject-form' style='display:none;margin-top:.75rem;padding:.875rem;background:rgba(255,92,122,.06);border:1px solid rgba(255,92,122,.2);border-radius:var(--radius-md)'>
        <form method='POST'>
            <input type='hidden' name='csrf_token' value='$csrf'>
            <input type='hidden' name='action' value='$rejectAction'>
            $extraFields
            <div class='form-group' style='margin-bottom:.75rem'>
                <label class='form-label' style='color:var(--danger);font-size:.82rem'>Rejection Reason *</label>
                <textarea name='reason' class='form-textarea' rows='2' required placeholder='Explain why this is being rejected...' style='font-size:.85rem'></textarea>
            </div>
            <div style='display:flex;gap:.5rem'>
                <button type='submit' class='btn btn-sm' style='background:rgba(255,92,122,.2);color:var(--danger);border:1px solid rgba(255,92,122,.4)'>
                    <i class='fa-solid fa-xmark'></i> Confirm Rejection
                </button>
                <button type='button' class='btn btn-ghost btn-sm' onclick=\"toggleRejectForm(this.closest('.reject-form').previousElementSibling.querySelector('button:last-child'))\">Cancel</button>
            </div>
        </form>
    </div>";
}

$vs = $record['verification_status'];
renderHead('View & Verify Record');
?>
<div class="dashboard-layout">
    <?php renderSidebar('ASW-THCBH', 'patient_records'); ?>
    <div class="main-content" id="mainContent">
        <?php renderTopBar('View & Verify Record', $admin); ?>
        <div class="page-content">

            <div style="margin-bottom:1.25rem">
                <a href="/ParentPal%20Maternal%20System/admin/patient_records.php" class="btn btn-ghost btn-sm">
                    <i class="fa-solid fa-arrow-left"></i> Back to Patient Records
                </a>
            </div>

            <?php if ($msg): ?>
            <div class="alert alert-<?= $msgType==='success'?'success':'error' ?> mb-3 animate-slideUp">
                <span class="alert-icon"><?= $msgType==='success'?'✅':'❌' ?></span>
                <div class="alert-body"><div class="alert-text"><?= htmlspecialchars($msg) ?></div></div>
            </div>
            <?php endif; ?>

            <!-- Patient Banner -->
            <div class="glass-card p-3 mb-3 animate-slideUp" style="background:linear-gradient(135deg,rgba(108,99,255,.15),rgba(255,107,157,.1));border-color:rgba(108,99,255,.3)">
                <div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
                    <div style="width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.2rem;color:#fff;flex-shrink:0">
                        <?= strtoupper(substr($record['first_name'],0,1).substr($record['last_name'],0,1)) ?>
                    </div>
                    <div style="flex:1">
                        <div style="font-weight:700;font-size:1.1rem"><?= htmlspecialchars($record['first_name'].' '.$record['last_name']) ?></div>
                        <div style="font-size:.82rem;color:var(--text-muted)"><?= htmlspecialchars($record['email']) ?></div>
                        <div style="margin-top:.4rem;display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
                            <?php
                            $bc = $vs==='accepted'?'badge-active':($vs==='rejected'?'badge-rejected':'badge-pending');
                            ?>
                            <span class="badge <?= $bc ?>">Overall: <?= ucfirst($vs) ?></span>
                            <?php if ($record['family_case_number']): ?>
                            <span style="font-size:.78rem;color:var(--text-muted)">Case #<?= htmlspecialchars($record['family_case_number']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="font-size:.8rem;color:var(--text-muted);text-align:right">
                        <div>Submitted: <?= date('M d, Y', strtotime($record['created_at'])) ?></div>
                        <div style="margin-top:.25rem;font-size:.75rem;color:var(--text-dim)">
                            Admission: <?= ucfirst($record['admission_status'] ?? 'pending') ?> &nbsp;|&nbsp;
                            History: <?= ucfirst($record['history_status'] ?? 'pending') ?> &nbsp;|&nbsp;
                            Docs: <?= count($docs) ?> file(s)
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs mb-3" id="verifyTabs">
                <button class="tab-btn active" data-tab="vtab-admission" onclick="switchTab('vtab-admission','verifyTabs')">
                    📋 Admission Form
                    <span class="badge <?= ($record['admission_status']??'pending')==='accepted'?'badge-active':(($record['admission_status']??'pending')==='rejected'?'badge-rejected':'badge-pending') ?>" style="margin-left:.4rem;font-size:.65rem">
                        <?= ucfirst($record['admission_status']??'pending') ?>
                    </span>
                </button>
                <button class="tab-btn" data-tab="vtab-baby" onclick="switchTab('vtab-baby','verifyTabs')">
                    👶 Baby / Child Info
                    <?php if ($newborn): ?>
                    <span class="badge badge-active" style="margin-left:.4rem;font-size:.65rem">Registered</span>
                    <?php else: ?>
                    <span class="badge badge-pending" style="margin-left:.4rem;font-size:.65rem">Not yet</span>
                    <?php endif; ?>
                </button>
                <button class="tab-btn" data-tab="vtab-history" onclick="switchTab('vtab-history','verifyTabs')">
                    🩺 History & Physical Exam
                    <span class="badge <?= ($record['history_status']??'pending')==='accepted'?'badge-active':(($record['history_status']??'pending')==='rejected'?'badge-rejected':'badge-pending') ?>" style="margin-left:.4rem;font-size:.65rem">
                        <?= ucfirst($record['history_status']??'pending') ?>
                    </span>
                </button>
                <button class="tab-btn" data-tab="vtab-docs" onclick="switchTab('vtab-docs','verifyTabs')">
                    📎 Documents (<?= count($docs) ?>)
                </button>
                <?php if (!empty($maternalExams)): ?>
                <button class="tab-btn" data-tab="vtab-maternal" onclick="switchTab('vtab-maternal','verifyTabs')">
                    🩺 Maternal Exam (<?= count($maternalExams) ?>)
                </button>
                <?php endif; ?>
            </div>

            <!-- ── ADMISSION FORM TAB ─────────────────────────────────────────── -->
            <div id="vtab-admission" class="tab-content active">
                <div class="card animate-slideUp">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem">
                        <h3 style="font-size:1rem">📋 Admission Form</h3>
                        <?= statusBadge($record['admission_status']??'pending', $record['admission_rejection']) ?>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:1.5rem">
                        <?php
                        $fields = [
                            'Family Case Number'     => $record['family_case_number'],
                            'PhilHealth Member'      => $record['philhealth_member'],
                            'Patient Full Name'      => $record['patient_name'],
                            'Sex'                    => $record['sex'],
                            'Age'                    => $record['age'],
                            'Birthday'               => $record['birthday'] ? date('M d, Y',strtotime($record['birthday'])) : null,
                            'Civil Status'           => $record['status'],
                            'Blood Type'             => $record['blood_type'],
                            'Place of Birth'         => $record['place_of_birth'],
                            'Occupation'             => $record['occupation'],
                            'Religion'               => $record['religion'],
                            'Complete Address'       => $record['complete_address'],
                            'Cell Phone'             => $record['cellphone'],
                            "Father's Name"          => $record['father_name'],
                            "Mother's Maiden Name"   => $record['mother_maiden_name'],
                            'Spouse Name'            => $record['spouse_name'],
                            'Spouse Age'             => $record['spouse_age'],
                            'Spouse Education'       => $record['spouse_education'],
                            'Spouse Occupation'      => $record['spouse_occupation'],
                            'Chief Complaints'       => $record['chief_complaints'],
                            'Admitting Dx (Mother)'  => $record['admitting_diagnosis_mother'],
                            'Admitting Dx (Newborn)' => $record['admitting_diagnosis_newborn'],
                            'Attendant Midwife'      => $record['attendant_midwife'],
                            'Final Dx (Mother)'      => $record['final_diagnosis_mother'],
                            'Final Dx (Newborn)'     => $record['final_diagnosis_newborn'],
                            'Result'                 => $record['result'],
                            'Reason for Referral'    => $record['reason_for_referral'],
                            'Transport Method'       => $record['transport_method'],
                            'Discharged By'          => $record['discharged_by'],
                        ];
                        foreach ($fields as $label => $value): if (!$value && $value !== '0') continue; ?>
                        <div style="background:rgba(255,255,255,.03);border-radius:var(--radius-md);padding:.875rem">
                            <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.25rem"><?= htmlspecialchars($label) ?></div>
                            <div style="font-size:.9rem;font-weight:500;color:var(--text-light)"><?= htmlspecialchars($value) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (($record['admission_status']??'pending') === 'pending'): ?>
                    <?= verifyForm($csrf, 'accept_admission', 'reject_admission') ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ── BABY / CHILD INFORMATION TAB ─────────────────────────────── -->
            <div id="vtab-baby" class="tab-content">
                <div class="card animate-slideUp">
                    <h3 style="font-size:1rem;margin-bottom:1.25rem">👶 Baby / Child Information</h3>
                    <?php if (!$newborn): ?>
                    <div style="text-align:center;padding:2.5rem;color:var(--text-muted)">
                        <div style="font-size:2.5rem;margin-bottom:.75rem">👶</div>
                        <p style="font-size:.95rem;font-weight:600">No baby information submitted yet</p>
                        <p style="font-size:.85rem">The mother has not filled in the Child / Newborn Information section of the Admission Form.</p>
                    </div>
                    <?php else: ?>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:1.5rem">
                        <?php
                        $babyFields = [
                            'Baby\'s Full Name'   => trim(($newborn['first_name'] ?? '') . ' ' . ($newborn['last_name'] ?? '')),
                            'Sex'                 => $newborn['sex'],
                            'Date of Birth'       => $newborn['birthday'] ? date('M d, Y', strtotime($newborn['birthday'])) : null,
                            'Blood Type'          => $newborn['blood_type'],
                            'Birth Weight'        => $newborn['birth_weight'] ? $newborn['birth_weight'] . ' kg' : null,
                            'APGAR Score (1 min)' => $newborn['apgar_score_1min'] !== null ? $newborn['apgar_score_1min'] . '/10' : null,
                            'APGAR Score (5 min)' => $newborn['apgar_score_5min'] !== null ? $newborn['apgar_score_5min'] . '/10' : null,
                            'Unique Key'          => $newborn['unique_key'],
                            'Registered'          => date('M d, Y', strtotime($newborn['created_at'])),
                        ];
                        foreach ($babyFields as $label => $value): if (!$value && $value !== '0') continue; ?>
                        <div style="background:rgba(0,212,170,.05);border:1px solid rgba(0,212,170,.15);border-radius:var(--radius-md);padding:.875rem">
                            <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.25rem"><?= htmlspecialchars($label) ?></div>
                            <div style="font-size:.9rem;font-weight:600;color:var(--text-light)"><?= htmlspecialchars($value) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- APGAR interpretation -->
                    <?php if ($newborn['apgar_score_1min'] !== null || $newborn['apgar_score_5min'] !== null): ?>
                    <div style="background:rgba(108,99,255,.06);border:1px solid rgba(108,99,255,.2);border-radius:var(--radius-md);padding:1rem;margin-bottom:1rem">
                        <div style="font-size:.82rem;font-weight:600;color:var(--primary-light);margin-bottom:.5rem">APGAR Score Interpretation</div>
                        <div style="display:flex;gap:1.5rem;flex-wrap:wrap;font-size:.82rem">
                            <?php if ($newborn['apgar_score_1min'] !== null):
                                $s1 = $newborn['apgar_score_1min'];
                                $c1 = $s1 >= 7 ? 'var(--accent)' : ($s1 >= 4 ? 'var(--warning)' : 'var(--danger)');
                                $l1 = $s1 >= 7 ? 'Normal' : ($s1 >= 4 ? 'Moderate concern' : 'Immediate attention needed');
                            ?>
                            <span>1 min: <strong style="color:<?= $c1 ?>"><?= $s1 ?>/10 — <?= $l1 ?></strong></span>
                            <?php endif; ?>
                            <?php if ($newborn['apgar_score_5min'] !== null):
                                $s5 = $newborn['apgar_score_5min'];
                                $c5 = $s5 >= 7 ? 'var(--accent)' : ($s5 >= 4 ? 'var(--warning)' : 'var(--danger)');
                                $l5 = $s5 >= 7 ? 'Normal' : ($s5 >= 4 ? 'Moderate concern' : 'Immediate attention needed');
                            ?>
                            <span>5 min: <strong style="color:<?= $c5 ?>"><?= $s5 ?>/10 — <?= $l5 ?></strong></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="alert alert-info" style="margin-bottom:0">
                        <span class="alert-icon">ℹ️</span>
                        <div class="alert-body">
                            <div class="alert-text">Baby information is automatically included when the mother's record is accepted. All assigned healthcare professionals will have access to this child's data.</div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ── HISTORY & PHYSICAL EXAM TAB ──────────────────────────────── -->
            <div id="vtab-history" class="tab-content">
                <div class="card animate-slideUp">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:.75rem">
                        <h3 style="font-size:1rem">🩺 History & Physical Examination</h3>
                        <?= statusBadge($record['history_status']??'pending', $record['history_rejection']) ?>
                    </div>

                    <?php if (!$history): ?>
                    <div style="text-align:center;padding:2rem;color:var(--text-muted)">No history/physical exam data submitted yet.</div>
                    <?php else: ?>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;margin-bottom:1.5rem">
                        <?php
                        $hFields = [
                            'History Narrative'   => $history['history_narrative'],
                            'LMP'                 => $history['lmp'] ? date('M d, Y',strtotime($history['lmp'])) : null,
                            'EDC'                 => $history['edc'] ? date('M d, Y',strtotime($history['edc'])) : null,
                            'AOG'                 => $history['aog'],
                            'Gravida (G)'         => $history['gravida'],
                            'Para (P)'            => $history['para'],
                            'Abortus (A)'         => $history['abortus'],
                            'Weight (kg)'         => $history['weight'],
                            'Blood Pressure'      => $history['blood_pressure'],
                            'Fundal Height (cm)'  => $history['fundal_height'],
                            'Fetal Heart Tone'    => $history['fetal_heart_tone'],
                            'Waist Circumference' => $history['waist_circumference'],
                            'Temperature (°C)'    => $history['temperature'],
                            'Presentation'        => $history['presentation'],
                            'Discharges'          => $history['discharges'],
                            'BOW'                 => $history['bow'],
                            'Internal Examination'=> $history['internal_examination'],
                            'Skin Exam'           => $history['skin_exam'],
                            'Conjunctiva Exam'    => $history['conjunctiva_exam'],
                            'Neck Exam'           => $history['neck_exam'],
                            'Breast Exam'         => $history['breast_exam'],
                            'Abdomen Exam'        => $history['abdomen_exam'],
                            'Extremities Exam'    => $history['extremities_exam'],
                            'Perineum'            => $history['perineum'],
                            'Vagina'              => $history['vagina'],
                            'Cervix Details'      => $history['cervix_details'],
                            'Admitting Diagnosis' => $history['admitting_diagnosis'],
                            'Attending Physician' => $history['attending_physician'],
                        ];
                        foreach ($hFields as $label => $value): if (!$value && $value !== '0') continue; ?>
                        <div style="background:rgba(255,255,255,.03);border-radius:var(--radius-md);padding:.875rem">
                            <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.25rem"><?= htmlspecialchars($label) ?></div>
                            <div style="font-size:.9rem;font-weight:500;color:var(--text-light)"><?= htmlspecialchars($value) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (($record['history_status']??'pending') === 'pending'): ?>
                    <?= verifyForm($csrf, 'accept_history', 'reject_history') ?>
                    <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ── DOCUMENTS TAB ─────────────────────────────────────────────── -->
            <div id="vtab-docs" class="tab-content">
                <?php if (empty($docs)): ?>
                <div class="card animate-slideUp" style="text-align:center;padding:3rem;color:var(--text-muted)">
                    <div style="font-size:2.5rem;margin-bottom:.75rem">📎</div>
                    <p>No documents uploaded yet.</p>
                </div>
                <?php else: ?>
                <div style="display:flex;flex-direction:column;gap:1rem">
                    <?php foreach ($docs as $doc):
                        $ext    = strtolower(pathinfo($doc['document_path'], PATHINFO_EXTENSION));
                        $isImg  = in_array($ext, ['jpg','jpeg','png']);
                        $docUrl  = '/ParentPal%20Maternal%20System/uploads/' . htmlspecialchars($doc['document_path']);
                        $typeLabel = $docTypeLabels[$doc['document_type']] ?? ucfirst(str_replace('_',' ',$doc['document_type']));
                        $icon  = $docIcons[$doc['document_type']] ?? '📄';
                        $dStatus = $doc['doc_status'] ?? 'pending';
                        $viewerUrl = '/ParentPal%20Maternal%20System/admin/view_document.php?file=' . urlencode($doc['document_path']) . '&title=' . urlencode($typeLabel);
                    ?>
                    <div class="card animate-slideUp" style="border-left:3px solid <?= $dStatus==='accepted'?'var(--accent)':($dStatus==='rejected'?'var(--danger)':'var(--warning)') ?>">
                        <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:1rem">
                            <div style="display:flex;align-items:center;gap:.875rem;flex:1">
                                <span style="font-size:1.75rem;flex-shrink:0"><?= $icon ?></span>
                                <div style="flex:1;min-width:0">
                                    <div style="font-weight:600;font-size:.9rem;margin-bottom:.2rem"><?= htmlspecialchars($typeLabel) ?></div>
                                    <div style="font-size:.78rem;color:var(--text-muted);margin-bottom:.4rem">
                                        <?= htmlspecialchars(basename($doc['document_path'])) ?> &nbsp;·&nbsp;
                                        Uploaded <?= date('M d, Y h:i A', strtotime($doc['uploaded_at'])) ?>
                                    </div>
                                    <?= statusBadge($dStatus, $doc['doc_rejection'] ?? null) ?>
                                </div>
                            </div>
                            <div style="display:flex;gap:.5rem;flex-shrink:0">
                                <a href="<?= $viewerUrl ?>" target="_blank" class="btn btn-primary btn-sm">
                                    <i class="fa-solid fa-eye"></i> View
                                </a>
                                <a href="<?= $docUrl ?>" download class="btn btn-ghost btn-sm">
                                    <i class="fa-solid fa-download"></i>
                                </a>
                            </div>
                        </div>

                        <?php if ($dStatus === 'pending'): ?>
                        <?= verifyForm($csrf, 'accept_doc', 'reject_doc', "<input type='hidden' name='doc_id' value='{$doc['id']}'>") ?>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($maternalExams)): ?>
            <!-- ── MATERNAL CLINICAL EXAMINATION TAB ─────────────────────── -->
            <div id="vtab-maternal" class="tab-content">
                <?php foreach ($maternalExams as $i => $ex): ?>
                <div class="card animate-slideUp mb-3">
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:.5rem">
                        <h3 style="font-size:1rem">🩺 Examination #<?= count($maternalExams) - $i ?> — <?= date('M d, Y h:i A', strtotime($ex['created_at'])) ?></h3>
                        <?php if ($ex['attending_physician']): ?>
                        <span style="font-size:.8rem;color:var(--text-muted)">By: <?= htmlspecialchars($ex['attending_physician']) ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($ex['history_narrative']): ?>
                    <div style="background:rgba(255,255,255,.03);border-radius:var(--radius-md);padding:1rem;margin-bottom:1rem;border-left:3px solid var(--primary)">
                        <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.4rem">History of Present Condition</div>
                        <div style="font-size:.9rem;line-height:1.6"><?= nl2br(htmlspecialchars($ex['history_narrative'])) ?></div>
                    </div>
                    <?php endif; ?>

                    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:.75rem;margin-bottom:1rem">
                        <?php
                        $vitals = ['LMP'=>$ex['lmp']?date('M d, Y',strtotime($ex['lmp'])):null,'EDC'=>$ex['edc']?date('M d, Y',strtotime($ex['edc'])):null,'AOG'=>$ex['aog'],'G/P/A'=>($ex['gravida']??'').'/'.($ex['para']??'').'/'.($ex['abortus']??''),'Weight'=>$ex['weight']?$ex['weight'].' kg':null,'BP'=>$ex['blood_pressure'],'FH'=>$ex['fundal_height']?$ex['fundal_height'].' cm':null,'FHT'=>$ex['fetal_heart_tone'],'WC'=>$ex['waist_circumference']?$ex['waist_circumference'].' cm':null,'IE'=>$ex['internal_examination'],'Presentation'=>$ex['presentation'],'Temp'=>$ex['temperature']?$ex['temperature'].'°C':null,'Discharges'=>$ex['discharges'],'BOW'=>$ex['bow']];
                        foreach ($vitals as $label => $value): if (!$value && $value !== '0') continue; ?>
                        <div style="background:rgba(255,255,255,.04);border-radius:var(--radius-md);padding:.75rem;text-align:center">
                            <div style="font-size:.68rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.2rem"><?= $label ?></div>
                            <div style="font-size:.9rem;font-weight:700"><?= htmlspecialchars($value) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <?php
                    $assessments = ['SKIN'=>['Normal'=>$ex['skin_normal']??0,'Pale'=>$ex['skin_pale']??0,'Yellowish'=>$ex['skin_yellowish']??0,'Hematoma'=>$ex['skin_hematoma']??0],'CONJUNCTIVA'=>['Normal'=>$ex['conjunctiva_normal']??0,'Pale'=>$ex['conjunctiva_pale']??0,'Yellowish'=>$ex['conjunctiva_yellowish']??0],'NECK'=>['Normal'=>$ex['neck_normal']??0,'Neck Mass'=>$ex['neck_mass']??0,'Enlarged Lymph Nodes'=>$ex['neck_enlarged_lymph']??0],'BREAST'=>['Normal'=>$ex['breast_normal']??0,'Mass'=>$ex['breast_mass']??0,'Nipple Enlarged'=>$ex['breast_nipple_enlarged']??0],'ABDOMEN'=>['Normal'=>$ex['abdomen_normal']??0,'Abdominal Mass'=>$ex['abdomen_mass']??0,'Varicosities'=>$ex['abdomen_varicosities']??0],'EXTREMITIES'=>['Normal'=>$ex['extremities_normal']??0,'Edema'=>$ex['extremities_edema']??0,'Varicosities'=>$ex['extremities_varicosities']??0]];
                    $hasAny = false; foreach($assessments as $f){foreach($f as $v){if($v){$hasAny=true;break 2;}}}
                    if($hasAny): ?>
                    <div style="overflow-x:auto;margin-bottom:1rem">
                        <table style="width:100%;border-collapse:collapse;font-size:.82rem">
                            <tbody>
                            <?php foreach($assessments as $area=>$findings): ?>
                            <tr style="border-bottom:1px solid var(--glass-border)">
                                <td style="padding:.5rem .75rem;font-weight:700;font-style:italic;width:110px;color:var(--text-light)"><?=$area?></td>
                                <td style="padding:.5rem .75rem"><?php $found=array_keys(array_filter($findings)); if(empty($found)): ?><span style="color:var(--text-dim)">—</span><?php else: foreach($found as $f): ?><span class="badge <?=$f==='Normal'?'badge-active':'badge-pending'?>" style="margin-right:.3rem"><?=htmlspecialchars($f)?></span><?php endforeach; endif; ?></td>
                            </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>

                    <?php
                    $perineum=array_filter(['Scars'=>$ex['perineum_scars']??0,'Severe Varicosities'=>$ex['perineum_severe_varicosities']??0,'Lacerations'=>$ex['perineum_lacerations']??0,'Warts/Mass'=>$ex['perineum_warts_mass']??0]);
                    $vagina=array_filter(["Bartholin's Cyst"=>$ex['vagina_bartholin_cyst']??0,"Warts/Skene's"=>$ex['vagina_warts_skene']??0,'Cystocele/Rectocoele'=>$ex['vagina_cystocele_rectocoele']??0,'Purulent Discharge/Bleeding'=>$ex['vagina_purulent_bleeding']??0,'Erosion/Polyp'=>$ex['vagina_erosion_polyp']??0]);
                    if(!empty($perineum)||!empty($vagina)||$ex['cervix_consistency']||$ex['cervix_dilatation']): ?>
                    <div style="background:rgba(255,255,255,.03);border:1px solid var(--glass-border);border-radius:var(--radius-md);padding:1rem;margin-bottom:1rem">
                        <div style="font-size:.78rem;font-weight:700;text-transform:uppercase;color:var(--text-muted);margin-bottom:.75rem">Pelvic Examination</div>
                        <?php if(!empty($perineum)): ?><div style="margin-bottom:.4rem"><span style="font-size:.8rem;font-weight:600;color:var(--primary-light)">Perineum: </span><?php foreach(array_keys($perineum) as $p): ?><span class="badge badge-pending" style="margin-right:.3rem;font-size:.72rem"><?=htmlspecialchars($p)?></span><?php endforeach; ?></div><?php endif; ?>
                        <?php if(!empty($vagina)): ?><div style="margin-bottom:.4rem"><span style="font-size:.8rem;font-weight:600;color:var(--primary-light)">Vagina: </span><?php foreach(array_keys($vagina) as $v): ?><span class="badge badge-pending" style="margin-right:.3rem;font-size:.72rem"><?=htmlspecialchars($v)?></span><?php endforeach; ?></div><?php endif; ?>
                        <?php if($ex['cervix_consistency']||$ex['cervix_dilatation']||$ex['cervix_bag_of_water']): ?><div><span style="font-size:.8rem;font-weight:600;color:var(--primary-light)">Cervix: </span><?php if($ex['cervix_consistency']): ?><span class="badge badge-info" style="margin-right:.3rem;font-size:.72rem">Consistency: <?=htmlspecialchars($ex['cervix_consistency'])?></span><?php endif; ?><?php if($ex['cervix_dilatation']): ?><span class="badge badge-info" style="margin-right:.3rem;font-size:.72rem">Dilatation: <?=htmlspecialchars($ex['cervix_dilatation'])?></span><?php endif; ?><?php if($ex['cervix_bag_of_water']): ?><span class="badge badge-info" style="margin-right:.3rem;font-size:.72rem">BOW: <?=htmlspecialchars($ex['cervix_bag_of_water'])?></span><?php endif; ?></div><?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if($ex['admitting_diagnosis']): ?>
                    <div style="background:rgba(108,99,255,.06);border:1px solid rgba(108,99,255,.2);border-radius:var(--radius-md);padding:1rem">
                        <div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.3rem">Admitting Diagnosis</div>
                        <div style="font-size:.9rem;font-weight:500"><?=nl2br(htmlspecialchars($ex['admitting_diagnosis']))?></div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script>
function toggleRejectForm(btn) {
    const actions = btn.closest('.verify-actions');
    const rejectForm = actions.nextElementSibling;
    if (rejectForm && rejectForm.classList.contains('reject-form')) {
        const isHidden = rejectForm.style.display === 'none';
        rejectForm.style.display = isHidden ? 'block' : 'none';
    }
}
</script>

<?php renderFooterScripts(); ?>
