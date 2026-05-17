<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
requireRole(['Mother','Newborn','Midwife II']);
$db=getDB(); $userId=$_SESSION['user_id']; $role=$_SESSION['role']; $csrf=generateCSRF(); $msg=''; $msgType='';
$stmt=$db->prepare("SELECT * FROM users WHERE id=?"); $stmt->execute([$userId]); $user=$stmt->fetch();

$patientId=(int)($_GET['patient_id']??($role==='Midwife II'?0:$userId));

// Midwife II patient list — only assigned clients
if($role==='Midwife II' && $patientId===0){
    $stmt=$db->prepare("
        SELECT u.* FROM users u
        JOIN professional_assignments pa ON u.id=pa.mother_id
        WHERE pa.professional_id=? AND pa.status='accepted' AND u.role='Mother'
        ORDER BY u.first_name
    ");
    $stmt->execute([$userId]); $patients=$stmt->fetchAll();
    renderHead('Vital Signs Assessment');
?>
<div class="dashboard-layout">
<?php renderSidebar($role,'process2'); ?>
<div class="main-content" id="mainContent"><?php renderTopBar('Vital Signs Assessment',$user); ?>
<div class="page-content">
<div class="page-header"><h1>&#x1F493; Select Patient</h1></div>
<div class="card animate-slideUp">
<p style="font-size:.85rem;color:var(--text-muted);margin-bottom:1.25rem">Showing only your assigned clients.</p>
<div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Patient</th><th>Email</th><th>Action</th></tr></thead><tbody>
<?php foreach($patients as $p): ?>
<tr><td><div style="font-weight:600"><?=htmlspecialchars($p['first_name'].' '.$p['last_name'])?></div></td>
<td style="font-size:.85rem;color:var(--text-muted)"><?=htmlspecialchars($p['email'])?></td>
<td><a href="?patient_id=<?=$p['id']?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-heart-pulse"></i> Record Vitals</a></td></tr>
<?php endforeach; ?>
<?php if(empty($patients)): ?><tr><td colspan="3" style="text-align:center;padding:2rem;color:var(--text-muted)">No assigned clients yet. Ask a mother to assign you from their Healthcare Professionals page.</td></tr><?php endif; ?>
</tbody></table></div></div></div></div></div>
<?php renderFooterScripts(); return; }

// Fetch patient
$pStmt=$db->prepare("SELECT * FROM users WHERE id=?"); $pStmt->execute([$patientId]); $patient=$pStmt->fetch();
if(!$patient){ header('Location: /ParentPal%20Maternal%20System/processes/process2.php'); exit; }

// Access control: Midwife II can only access assigned clients
if($role==='Midwife II'){
    $check=$db->prepare("SELECT id FROM professional_assignments WHERE professional_id=? AND mother_id=? AND status='accepted'");
    $check->execute([$userId,$patientId]);
    if(!$check->fetch()){ header('Location: /ParentPal%20Maternal%20System/processes/process2.php'); exit; }
}

// Fetch newborn (optional — used only if exists)
$nbStmt=$db->prepare("SELECT * FROM newborns WHERE mother_id=? LIMIT 1"); $nbStmt->execute([$patientId]); $newborn=$nbStmt->fetch();

// Fetch mother vital signs history
$vsMotherStmt=$db->prepare("SELECT * FROM vital_signs_records WHERE mother_id=? AND record_type='mother' ORDER BY date_recorded DESC,time_recorded DESC LIMIT 20");
$vsMotherStmt->execute([$patientId]); $vsMother=$vsMotherStmt->fetchAll();

// Fetch newborn vital signs history
$vsNewbornStmt=$db->prepare("SELECT * FROM vital_signs_records WHERE mother_id=? AND record_type='newborn' ORDER BY date_recorded DESC,time_recorded DESC LIMIT 20");
$vsNewbornStmt->execute([$patientId]); $vsNewborn=$vsNewbornStmt->fetchAll();

// Handle POST
if($_SERVER['REQUEST_METHOD']==='POST' && $role==='Midwife II' && validateCSRF($_POST['csrf_token']??'')){
    $recordType=sanitize($_POST['record_type']??'mother');
    $base=['mother_id'=>$patientId,'newborn_id'=>$newborn['id']??null,'recorded_by'=>$userId,
           'record_type'=>$recordType,
           'date_recorded'=>$_POST['date_recorded']??date('Y-m-d'),
           'time_recorded'=>$_POST['time_recorded']??null,
           'blood_pressure'=>sanitize($_POST['blood_pressure']??''),
           'pulse_rate'=>(int)($_POST['pulse_rate']??0)?:null,
           'respiratory_rate'=>(int)($_POST['respiratory_rate']??0)?:null,
           'temperature'=>(float)($_POST['temperature']??0)?:null,
           'urine'=>sanitize($_POST['urine']??''),
           'stool'=>sanitize($_POST['stool']??'')];
    if($recordType==='mother'){
        $base['vaginal_bleeding']=sanitize($_POST['vaginal_bleeding']??'');
        $base['uterus_status']=sanitize($_POST['uterus_status']??'');
        $base['consent_given']=isset($_POST['consent_given'])?1:0;
        $base['consent_guardian_name']=sanitize($_POST['consent_guardian_name']??'');
        $base['consent_guardian_age']=(int)($_POST['consent_guardian_age']??0)?:null;
        $base['consent_guardian_sex']=sanitize($_POST['consent_guardian_sex']??'');
        $base['consent_guardian_relation']=sanitize($_POST['consent_guardian_relation']??'');
    }
    $cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($base)));
    $vals=implode(',',array_fill(0,count($base),'?'));
    $db->prepare("INSERT INTO vital_signs_records ($cols) VALUES ($vals)")->execute(array_values($base));
    $msg=($recordType==='mother'?'Mother':'Newborn').' vital signs recorded successfully!'; $msgType='success';
    // Refresh
    $vsMotherStmt=$db->prepare("SELECT * FROM vital_signs_records WHERE mother_id=? AND record_type='mother' ORDER BY date_recorded DESC,time_recorded DESC LIMIT 20");
    $vsMotherStmt->execute([$patientId]); $vsMother=$vsMotherStmt->fetchAll();
    $vsNewbornStmt=$db->prepare("SELECT * FROM vital_signs_records WHERE mother_id=? AND record_type='newborn' ORDER BY date_recorded DESC,time_recorded DESC LIMIT 20");
    $vsNewbornStmt->execute([$patientId]); $vsNewborn=$vsNewbornStmt->fetchAll();
}
renderHead('Vital Signs Assessment');
?>
<div class="dashboard-layout">
<?php renderSidebar($role,'process2'); ?>
<div class="main-content" id="mainContent"><?php renderTopBar('Vital Signs Assessment',$user); ?>
<div class="page-content">
<?php if($msg): ?><div class="alert alert-<?=$msgType==='success'?'success':'error'?> mb-3 animate-slideUp"><span class="alert-icon"><?=$msgType==='success'?'&#x2705;':'&#x274C;'?></span><div class="alert-body"><div class="alert-text"><?=htmlspecialchars($msg)?></div></div></div><?php endif; ?>
<div class="page-header">
<h1>&#x1F493; Vital Signs Assessment</h1>
<?php if($role==='Midwife II'): ?><a href="/ParentPal%20Maternal%20System/processes/process2.php" class="btn btn-ghost btn-sm"><i class="fa-solid fa-arrow-left"></i> Back to Patients</a><?php endif; ?>
</div>

<!-- Patient Banner -->
<div class="glass-card p-3 mb-3" style="background:linear-gradient(135deg,rgba(108,99,255,.15),rgba(0,212,170,.1));border-color:rgba(108,99,255,.3)">
<div style="display:flex;align-items:center;gap:1rem;flex-wrap:wrap">
<div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.1rem;color:#fff;flex-shrink:0"><?=strtoupper(substr($patient['first_name'],0,1).substr($patient['last_name'],0,1))?></div>
<div>
<div style="font-weight:700;font-size:1.1rem"><?=htmlspecialchars($patient['first_name'].' '.$patient['last_name'])?></div>
<div style="font-size:.85rem;color:var(--text-muted)"><?=htmlspecialchars($patient['email'])?></div>
</div>
</div></div>

<?php if($role==='Midwife II'): ?>
<!-- Tabs for Mother vs Newborn recording -->
<div class="tabs mb-3" id="vsTabGroup">
<button class="tab-btn active" data-tab="vs-mother" onclick="switchTab('vs-mother','vsTabGroup')">&#x1F930; Mother Vital Signs</button>
<button class="tab-btn" data-tab="vs-newborn" onclick="switchTab('vs-newborn','vsTabGroup')">&#x1F476; Newborn Vital Signs</button>
<button class="tab-btn" data-tab="vs-history" onclick="switchTab('vs-history','vsTabGroup')">&#x1F4CA; History</button>
</div>

<!-- MOTHER VITAL SIGNS FORM -->
<div id="vs-mother" class="tab-content active">
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-file-signature" style="color:var(--warning)"></i> Informed Consent + Mother Vital Signs</h3>
<form method="POST">
<input type="hidden" name="csrf_token" value="<?=$csrf?>">
<input type="hidden" name="record_type" value="mother">
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Date Recorded</label><input type="date" name="date_recorded" class="form-input" value="<?=date('Y-m-d')?>" required></div>
<div class="form-group"><label class="form-label">Time Recorded</label><input type="time" name="time_recorded" class="form-input" value="<?=date('H:i')?>"></div>
<div class="form-group"><label class="form-label">Consent Given</label><div style="display:flex;align-items:center;gap:.75rem;margin-top:.5rem"><label style="display:flex;align-items:center;gap:.4rem;cursor:pointer"><input type="checkbox" name="consent_given" value="1" style="width:16px;height:16px"> Yes, consent given</label></div></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:1rem">
<div class="form-group"><label class="form-label">Guardian Name (if minor)</label><input type="text" name="consent_guardian_name" class="form-input" placeholder="Optional"></div>
<div class="form-group"><label class="form-label">Guardian Age</label><input type="number" name="consent_guardian_age" class="form-input"></div>
<div class="form-group"><label class="form-label">Guardian Sex</label><select name="consent_guardian_sex" class="form-input"><option value="">Select</option><option>Male</option><option>Female</option></select></div>
<div class="form-group"><label class="form-label">Relation</label><input type="text" name="consent_guardian_relation" class="form-input" placeholder="e.g. Mother"></div>
</div>
<div class="divider" style="margin:1rem 0"></div>
<h4 style="font-size:.9rem;margin-bottom:.75rem;color:var(--text-muted)">&#x1F930; Mother Vital Signs</h4>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:1rem">
<div class="form-group"><label class="form-label">Blood Pressure</label><input type="text" name="blood_pressure" class="form-input" placeholder="120/80"></div>
<div class="form-group"><label class="form-label">Pulse Rate (bpm)</label><input type="number" name="pulse_rate" class="form-input" placeholder="72"></div>
<div class="form-group"><label class="form-label">Respiratory Rate</label><input type="number" name="respiratory_rate" class="form-input" placeholder="16"></div>
<div class="form-group"><label class="form-label">Temperature (&#xB0;C)</label><input type="number" step=".1" name="temperature" class="form-input" placeholder="36.5"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:1rem">
<div class="form-group"><label class="form-label">Urine</label><input type="text" name="urine" class="form-input" placeholder="e.g. Clear"></div>
<div class="form-group"><label class="form-label">Vaginal Bleeding</label><input type="text" name="vaginal_bleeding" class="form-input" placeholder="None/Minimal"></div>
<div class="form-group"><label class="form-label">Uterus Status</label><input type="text" name="uterus_status" class="form-input" placeholder="Firm/Soft"></div>
<div class="form-group"><label class="form-label">Stool</label><input type="text" name="stool" class="form-input" placeholder="Normal"></div>
</div>
<div style="display:flex;justify-content:flex-end;margin-top:1rem">
<button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Mother Vital Signs</button>
</div>
</form>
</div>
</div>

<!-- NEWBORN VITAL SIGNS FORM -->
<div id="vs-newborn" class="tab-content">
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-baby" style="color:var(--accent)"></i> Newborn Vital Signs</h3>
<p style="font-size:.85rem;color:var(--text-muted);margin-bottom:1.25rem">Record the newborn's vital signs measurements.</p>
<form method="POST">
<input type="hidden" name="csrf_token" value="<?=$csrf?>">
<input type="hidden" name="record_type" value="newborn">
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Date Recorded</label><input type="date" name="date_recorded" class="form-input" value="<?=date('Y-m-d')?>" required></div>
<div class="form-group"><label class="form-label">Time Recorded</label><input type="time" name="time_recorded" class="form-input" value="<?=date('H:i')?>"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:1rem">
<div class="form-group"><label class="form-label">Pulse Rate (bpm)</label><input type="number" name="pulse_rate" class="form-input" placeholder="120-160"></div>
<div class="form-group"><label class="form-label">Respiratory Rate</label><input type="number" name="respiratory_rate" class="form-input" placeholder="30-60"></div>
<div class="form-group"><label class="form-label">Temperature (&#xB0;C)</label><input type="number" step=".1" name="temperature" class="form-input" placeholder="36.5-37.5"></div>
<div class="form-group"><label class="form-label">Blood Pressure</label><input type="text" name="blood_pressure" class="form-input" placeholder="Optional"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
<div class="form-group"><label class="form-label">Urine Output</label><input type="text" name="urine" class="form-input" placeholder="e.g. Present/Absent"></div>
<div class="form-group"><label class="form-label">Stool</label><input type="text" name="stool" class="form-input" placeholder="e.g. Meconium/Normal"></div>
</div>
<div style="display:flex;justify-content:flex-end;margin-top:1rem">
<button type="submit" class="btn btn-accent"><i class="fa-solid fa-floppy-disk"></i> Save Newborn Vital Signs</button>
</div>
</form>
</div>
</div>

<!-- HISTORY TAB -->
<div id="vs-history" class="tab-content">
<?php endif; ?>

<!-- Mother Vital Signs History (shown for both roles) -->
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-chart-line" style="color:var(--secondary)"></i> Mother Vital Signs History</h3>
<?php if(empty($vsMother)): ?>
<div style="text-align:center;padding:2rem;color:var(--text-muted)"><div style="font-size:2rem;margin-bottom:.5rem">&#x1F4CA;</div><p>No mother vital signs recorded yet.</p></div>
<?php else: ?>
<div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Date</th><th>Time</th><th>BP</th><th>Pulse</th><th>Resp.</th><th>Temp</th><th>Urine</th><th>Bleeding</th><th>Uterus</th></tr></thead><tbody>
<?php foreach($vsMother as $vs): ?>
<tr>
<td style="font-size:.82rem"><?=date('M d, Y',strtotime($vs['date_recorded']))?></td>
<td style="font-size:.82rem"><?=$vs['time_recorded']?date('h:i A',strtotime($vs['time_recorded'])):'&#x2014;'?></td>
<td style="font-weight:600"><?=htmlspecialchars($vs['blood_pressure']?:'&#x2014;')?></td>
<td><?=htmlspecialchars($vs['pulse_rate']?:'&#x2014;')?> <span style="font-size:.75rem;color:var(--text-muted)">bpm</span></td>
<td><?=htmlspecialchars($vs['respiratory_rate']?:'&#x2014;')?></td>
<td><?=htmlspecialchars($vs['temperature']?:'&#x2014;')?> <span style="font-size:.75rem;color:var(--text-muted)">&#xB0;C</span></td>
<td style="font-size:.82rem"><?=htmlspecialchars($vs['urine']?:'&#x2014;')?></td>
<td style="font-size:.82rem"><?=htmlspecialchars($vs['vaginal_bleeding']?:'&#x2014;')?></td>
<td style="font-size:.82rem"><?=htmlspecialchars($vs['uterus_status']?:'&#x2014;')?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</div>

<!-- Newborn Vital Signs History -->
<div class="card animate-slideUp">
<h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-baby" style="color:var(--accent)"></i> Newborn Vital Signs History</h3>
<?php if(empty($vsNewborn)): ?>
<div style="text-align:center;padding:2rem;color:var(--text-muted)"><div style="font-size:2rem;margin-bottom:.5rem">&#x1F476;</div><p>No newborn vital signs recorded yet.</p></div>
<?php else: ?>
<div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Date</th><th>Time</th><th>Pulse</th><th>Resp.</th><th>Temp</th><th>Urine</th><th>Stool</th></tr></thead><tbody>
<?php foreach($vsNewborn as $vs): ?>
<tr>
<td style="font-size:.82rem"><?=date('M d, Y',strtotime($vs['date_recorded']))?></td>
<td style="font-size:.82rem"><?=$vs['time_recorded']?date('h:i A',strtotime($vs['time_recorded'])):'&#x2014;'?></td>
<td style="font-weight:600"><?=htmlspecialchars($vs['pulse_rate']?:'&#x2014;')?> <span style="font-size:.75rem;color:var(--text-muted)">bpm</span></td>
<td><?=htmlspecialchars($vs['respiratory_rate']?:'&#x2014;')?></td>
<td><?=htmlspecialchars($vs['temperature']?:'&#x2014;')?> <span style="font-size:.75rem;color:var(--text-muted)">&#xB0;C</span></td>
<td style="font-size:.82rem"><?=htmlspecialchars($vs['urine']?:'&#x2014;')?></td>
<td style="font-size:.82rem"><?=htmlspecialchars($vs['stool']?:'&#x2014;')?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
</div>

<?php if($role==='Midwife II'): ?>
</div><!-- close vs-history tab -->
<?php endif; ?>

</div></div></div>
<?php renderFooterScripts(); ?>
