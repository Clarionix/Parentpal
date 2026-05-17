<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
requireRole(['Mother','Newborn','Midwife III']);
$db=getDB(); $userId=$_SESSION['user_id']; $role=$_SESSION['role']; $csrf=generateCSRF(); $msg=''; $msgType='';
$stmt=$db->prepare("SELECT * FROM users WHERE id=?"); $stmt->execute([$userId]); $user=$stmt->fetch();
$patientId=(int)($_GET['patient_id']??($role==='Midwife III'?0:$userId));

// Midwife III: show only assigned clients
if($role==='Midwife III' && $patientId===0){
    $stmt=$db->prepare("SELECT u.* FROM users u JOIN professional_assignments pa ON u.id=pa.mother_id WHERE pa.professional_id=? AND pa.status='accepted' AND u.role='Mother' ORDER BY u.first_name");
    $stmt->execute([$userId]); $patients=$stmt->fetchAll();
    renderHead('Maternal Clinical Examination');
?>
<div class="dashboard-layout"><?php renderSidebar($role,'process3'); ?>
<div class="main-content" id="mainContent"><?php renderTopBar('Maternal Clinical Examination',$user); ?>
<div class="page-content">
<div class="page-header"><h1>🩺 Select Patient</h1></div>
<div class="card animate-slideUp">
<p style="font-size:.85rem;color:var(--text-muted);margin-bottom:1.25rem">Showing only your assigned clients.</p>
<div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Patient</th><th>Email</th><th>Action</th></tr></thead><tbody>
<?php foreach($patients as $p): ?><tr><td><div style="font-weight:600"><?=htmlspecialchars($p['first_name'].' '.$p['last_name'])?></div></td><td style="font-size:.85rem;color:var(--text-muted)"><?=htmlspecialchars($p['email'])?></td><td><a href="?patient_id=<?=$p['id']?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-stethoscope"></i> Examine</a></td></tr><?php endforeach; ?>
<?php if(empty($patients)): ?><tr><td colspan="3" style="text-align:center;padding:2rem;color:var(--text-muted)">No assigned clients yet.</td></tr><?php endif; ?>
</tbody></table></div></div></div></div></div><?php renderFooterScripts(); return; }

$pStmt=$db->prepare("SELECT * FROM users WHERE id=?"); $pStmt->execute([$patientId]); $patient=$pStmt->fetch();
if(!$patient){ header('Location: /ParentPal%20Maternal%20System/processes/process3.php'); exit; }
if($role==='Midwife III'){
    $check=$db->prepare("SELECT id FROM professional_assignments WHERE professional_id=? AND mother_id=? AND status='accepted'");
    $check->execute([$userId,$patientId]);
    if(!$check->fetch()){ header('Location: /ParentPal%20Maternal%20System/processes/process3.php'); exit; }
}

// Fetch existing exam record
$exStmt=$db->prepare("SELECT * FROM maternal_examination_records WHERE mother_id=? ORDER BY created_at DESC LIMIT 1");
$exStmt->execute([$patientId]); $exam=$exStmt->fetch()??[];

// Handle POST
if($_SERVER['REQUEST_METHOD']==='POST' && $role==='Midwife III' && validateCSRF($_POST['csrf_token']??'')){
    $d=[];
    $d['mother_id']=$patientId;
    $d['recorded_by']=$userId;
    $d['history_narrative']=sanitize($_POST['history_narrative']??'');
    $d['lmp']=$_POST['lmp']??null;
    $d['edc']=$_POST['edc']??null;
    $d['aog']=sanitize($_POST['aog']??'');
    $d['gravida']=(int)($_POST['gravida']??0)?:null;
    $d['para']=(int)($_POST['para']??0)?:null;
    $d['abortus']=(int)($_POST['abortus']??0)?:null;
    $d['weight']=(float)($_POST['weight']??0)?:null;
    $d['blood_pressure']=sanitize($_POST['blood_pressure']??'');
    $d['fundal_height']=(float)($_POST['fundal_height']??0)?:null;
    $d['fetal_heart_tone']=sanitize($_POST['fetal_heart_tone']??'');
    $d['waist_circumference']=(float)($_POST['waist_circumference']??0)?:null;
    $d['internal_examination']=sanitize($_POST['internal_examination']??'');
    $d['presentation']=sanitize($_POST['presentation']??'');
    $d['temperature']=(float)($_POST['temperature']??0)?:null;
    $d['discharges']=sanitize($_POST['discharges']??'');
    $d['bow']=sanitize($_POST['bow']??'');
    // Checkboxes
    foreach(['skin_normal','skin_pale','skin_yellowish','skin_hematoma',
             'conjunctiva_normal','conjunctiva_pale','conjunctiva_yellowish',
             'neck_normal','neck_mass','neck_enlarged_lymph',
             'breast_normal','breast_mass','breast_nipple_enlarged',
             'abdomen_normal','abdomen_mass','abdomen_varicosities',
             'extremities_normal','extremities_edema','extremities_varicosities',
             'perineum_scars','perineum_severe_varicosities','perineum_lacerations','perineum_warts_mass',
             'vagina_bartholin_cyst','vagina_warts_skene','vagina_cystocele_rectocoele',
             'vagina_purulent_bleeding','vagina_erosion_polyp'] as $cb){
        $d[$cb]=isset($_POST[$cb])?1:0;
    }
    $d['cervix_consistency']=sanitize($_POST['cervix_consistency']??'');
    $d['cervix_dilatation']=sanitize($_POST['cervix_dilatation']??'');
    $d['cervix_palpable_presenting']=sanitize($_POST['cervix_palpable_presenting']??'');
    $d['cervix_bag_of_water']=sanitize($_POST['cervix_bag_of_water']??'');
    $d['admitting_diagnosis']=sanitize($_POST['admitting_diagnosis']??'');
    $d['attending_physician']=sanitize($_POST['attending_physician']??'');
    $cols=implode(',',array_map(function($k){return "`$k`";},array_keys($d)));
    $phs=implode(',',array_fill(0,count($d),'?'));
    $db->prepare("INSERT INTO maternal_examination_records ($cols) VALUES ($phs)")->execute(array_values($d));
    $msg='Maternal Clinical Examination saved successfully!'; $msgType='success';
    $exStmt=$db->prepare("SELECT * FROM maternal_examination_records WHERE mother_id=? ORDER BY created_at DESC LIMIT 1");
    $exStmt->execute([$patientId]); $exam=$exStmt->fetch()??[];
}
renderHead('Maternal Clinical Examination');
?>
<div class="dashboard-layout">
<?php renderSidebar($role,'process3'); ?>
<div class="main-content" id="mainContent">
<?php renderTopBar('Maternal Clinical Examination',$user); ?>
<div class="page-content">
<?php if($msg): ?><div class="alert alert-<?=$msgType==='success'?'success':'error'?> mb-3 animate-slideUp"><span class="alert-icon"><?=$msgType==='success'?'&#x2705;':'&#x274C;'?></span><div class="alert-body"><div class="alert-text"><?=htmlspecialchars($msg)?></div></div></div><?php endif; ?>
<div class="page-header">
<h1>🩺 Maternal Clinical Examination</h1>
<?php if($role==='Midwife III'): ?><a href="/ParentPal%20Maternal%20System/processes/process3.php" class="btn btn-ghost btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a><?php endif; ?>
</div>

<!-- Patient Banner -->
<div class="glass-card p-3 mb-3 animate-slideUp" style="background:linear-gradient(135deg,rgba(255,107,157,.15),rgba(108,99,255,.1));border-color:rgba(255,107,157,.3)">
<div style="display:flex;align-items:center;gap:1rem">
<div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--secondary),var(--primary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.1rem;color:#fff;flex-shrink:0"><?=strtoupper(substr($patient['first_name'],0,1).substr($patient['last_name'],0,1))?></div>
<div><div style="font-weight:700;font-size:1.1rem"><?=htmlspecialchars($patient['first_name'].' '.$patient['last_name'])?></div><div style="font-size:.85rem;color:var(--text-muted)"><?=htmlspecialchars($patient['email'])?></div></div>
</div></div>

<?php if($role==='Midwife III'): ?>
<form method="POST">
<input type="hidden" name="csrf_token" value="<?=$csrf?>">

<!-- SECTION 1: HISTORY OF PRESENT CONDITION -->
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem;text-transform:uppercase;letter-spacing:.05em;border-bottom:2px solid var(--primary);padding-bottom:.5rem">
<i class="fa-solid fa-notes-medical" style="color:var(--primary-light)"></i> History of Present Condition
</h3>
<div class="form-group">
<textarea name="history_narrative" class="form-textarea" rows="6" placeholder="Describe the history of present condition..."><?=htmlspecialchars($exam['history_narrative']??'')?></textarea>
</div>
</div>

<!-- SECTION 2: PHYSICAL EXAMINATION -->
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem;text-transform:uppercase;letter-spacing:.05em;border-bottom:2px solid var(--primary);padding-bottom:.5rem">
<i class="fa-solid fa-stethoscope" style="color:var(--primary-light)"></i> Physical Examination
</h3>

<!-- Row 1: LMP EDC AOG G P A -->
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 80px 80px 80px;gap:1rem;margin-bottom:1rem">
<div class="form-group"><label class="form-label">LMP</label><input type="date" name="lmp" class="form-input" value="<?=htmlspecialchars($exam['lmp']??'')?>"></div>
<div class="form-group"><label class="form-label">EDC</label><input type="date" name="edc" class="form-input" value="<?=htmlspecialchars($exam['edc']??'')?>"></div>
<div class="form-group"><label class="form-label">AOG</label><input type="text" name="aog" class="form-input" value="<?=htmlspecialchars($exam['aog']??'')?>" placeholder="e.g. 38 wks"></div>
<div class="form-group"><label class="form-label">G</label><input type="number" name="gravida" class="form-input" value="<?=htmlspecialchars($exam['gravida']??'')?>"></div>
<div class="form-group"><label class="form-label">P</label><input type="number" name="para" class="form-input" value="<?=htmlspecialchars($exam['para']??'')?>"></div>
<div class="form-group"><label class="form-label">A</label><input type="number" name="abortus" class="form-input" value="<?=htmlspecialchars($exam['abortus']??'')?>"></div>
</div>

<!-- Row 2: Wt BP FH FHT WC IE -->
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr 1fr 1fr;gap:1rem;margin-bottom:1rem">
<div class="form-group"><label class="form-label">Wt. (kg)</label><input type="number" step=".1" name="weight" class="form-input" value="<?=htmlspecialchars($exam['weight']??'')?>"></div>
<div class="form-group"><label class="form-label">BP</label><input type="text" name="blood_pressure" class="form-input" value="<?=htmlspecialchars($exam['blood_pressure']??'')?>" placeholder="120/80"></div>
<div class="form-group"><label class="form-label">FH (cm)</label><input type="number" step=".1" name="fundal_height" class="form-input" value="<?=htmlspecialchars($exam['fundal_height']??'')?>"></div>
<div class="form-group"><label class="form-label">FHT</label><input type="text" name="fetal_heart_tone" class="form-input" value="<?=htmlspecialchars($exam['fetal_heart_tone']??'')?>"></div>
<div class="form-group"><label class="form-label">WC (cm)</label><input type="number" step=".1" name="waist_circumference" class="form-input" value="<?=htmlspecialchars($exam['waist_circumference']??'')?>"></div>
<div class="form-group"><label class="form-label">IE</label><input type="text" name="internal_examination" class="form-input" value="<?=htmlspecialchars($exam['internal_examination']??'')?>"></div>
</div>

<!-- Row 3: Presentation Temp Discharges BOW -->
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:1rem;margin-bottom:1.5rem">
<div class="form-group"><label class="form-label">Presentation</label><input type="text" name="presentation" class="form-input" value="<?=htmlspecialchars($exam['presentation']??'')?>" placeholder="Cephalic/Breech"></div>
<div class="form-group"><label class="form-label">Temp. (°C)</label><input type="number" step=".1" name="temperature" class="form-input" value="<?=htmlspecialchars($exam['temperature']??'')?>"></div>
<div class="form-group"><label class="form-label">Discharges</label><input type="text" name="discharges" class="form-input" value="<?=htmlspecialchars($exam['discharges']??'')?>"></div>
<div class="form-group"><label class="form-label">BOW</label><input type="text" name="bow" class="form-input" value="<?=htmlspecialchars($exam['bow']??'')?>" placeholder="Intact/Ruptured"></div>
</div>

<!-- Assessment Table matching the physical form -->
<h4 style="font-size:.9rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:.75rem">Assessment</h4>
<div style="overflow-x:auto;margin-bottom:1.5rem">
<table style="width:100%;border-collapse:collapse;font-size:.85rem">
<thead>
<tr style="background:rgba(108,99,255,.15)">
<th style="padding:.6rem .875rem;text-align:left;font-weight:700;text-transform:uppercase;font-size:.75rem;color:var(--primary-light);border:1px solid var(--glass-border);width:130px">Area</th>
<th style="padding:.6rem .875rem;text-align:center;font-weight:600;border:1px solid var(--glass-border)">Normal</th>
<th style="padding:.6rem .875rem;text-align:center;font-weight:600;border:1px solid var(--glass-border)">Finding 1</th>
<th style="padding:.6rem .875rem;text-align:center;font-weight:600;border:1px solid var(--glass-border)">Finding 2</th>
<th style="padding:.6rem .875rem;text-align:center;font-weight:600;border:1px solid var(--glass-border)">Finding 3</th>
</tr>
</thead>
<tbody>
<?php
$rows=[
    ['SKIN',        'skin_normal',        ['skin_pale'=>'Pale','skin_yellowish'=>'Yellowish','skin_hematoma'=>'Hematoma']],
    ['CONJUNCTIVA', 'conjunctiva_normal', ['conjunctiva_pale'=>'Pale','conjunctiva_yellowish'=>'Yellowish',null=>null]],
    ['NECK',        'neck_normal',        ['neck_mass'=>'Neck Mass','neck_enlarged_lymph'=>'Enlarged Lymph Nodes',null=>null]],
    ['BREAST',      'breast_normal',      ['breast_mass'=>'Mass','breast_nipple_enlarged'=>'Nipple Enlarged',null=>null]],
    ['ABDOMEN',     'abdomen_normal',     ['abdomen_mass'=>'Abdominal Mass','abdomen_varicosities'=>'Varicosities',null=>null]],
    ['EXTREMITIES', 'extremities_normal', ['extremities_edema'=>'Edema','extremities_varicosities'=>'Varicosities',null=>null]],
];
foreach($rows as $i=>[$label,$normalKey,$findings]):
$bg=$i%2===0?'rgba(255,255,255,.02)':'rgba(255,255,255,.04)';
?>
<tr style="background:<?=$bg?>">
<td style="padding:.6rem .875rem;font-weight:700;font-style:italic;border:1px solid var(--glass-border);color:var(--text-light)"><?=$label?></td>
<td style="padding:.6rem .875rem;text-align:center;border:1px solid var(--glass-border)">
<label style="display:flex;align-items:center;justify-content:center;gap:.4rem;cursor:pointer">
<input type="checkbox" name="<?=$normalKey?>" value="1" <?=!empty($exam[$normalKey])?'checked':''?> style="width:16px;height:16px;accent-color:var(--accent)">
<span style="font-size:.82rem">Normal</span>
</label>
</td>
<?php foreach($findings as $fKey=>$fLabel): ?>
<td style="padding:.6rem .875rem;text-align:center;border:1px solid var(--glass-border)">
<?php if($fKey && $fLabel): ?>
<label style="display:flex;align-items:center;justify-content:center;gap:.4rem;cursor:pointer">
<input type="checkbox" name="<?=$fKey?>" value="1" <?=!empty($exam[$fKey])?'checked':''?> style="width:16px;height:16px;accent-color:var(--secondary)">
<span style="font-size:.82rem"><?=$fLabel?></span>
</label>
<?php else: ?><span style="color:var(--text-dim)">—</span><?php endif; ?>
</td>
<?php endforeach; ?>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>

<!-- PELVIC EXAMINATION -->
<h4 style="font-size:.9rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:.75rem">Pelvic Examination</h4>
<div style="background:rgba(255,255,255,.03);border:1px solid var(--glass-border);border-radius:var(--radius-lg);padding:1.25rem;margin-bottom:1rem">

<!-- PERINEUM -->
<div style="margin-bottom:1rem">
<div style="font-weight:700;font-size:.85rem;color:var(--primary-light);margin-bottom:.5rem;text-transform:uppercase">Perineum:</div>
<div style="display:flex;flex-wrap:wrap;gap:.75rem">
<?php foreach(['perineum_scars'=>'Scars','perineum_severe_varicosities'=>'Severe Varicosities','perineum_lacerations'=>'Lacerations','perineum_warts_mass'=>'Warts/Mass'] as $k=>$l): ?>
<label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;padding:.4rem .75rem;background:rgba(255,255,255,.04);border-radius:var(--radius-md);border:1px solid var(--glass-border)">
<input type="checkbox" name="<?=$k?>" value="1" <?=!empty($exam[$k])?'checked':''?> style="width:15px;height:15px;accent-color:var(--secondary)">
<span style="font-size:.82rem"><?=$l?></span>
</label>
<?php endforeach; ?>
</div>
</div>

<!-- VAGINA -->
<div style="margin-bottom:1rem">
<div style="font-weight:700;font-size:.85rem;color:var(--primary-light);margin-bottom:.5rem;text-transform:uppercase">Vagina:</div>
<div style="display:flex;flex-wrap:wrap;gap:.75rem">
<?php foreach(['vagina_bartholin_cyst'=>"Bartholin's Cyst",'vagina_warts_skene'=>"Warts/Skene's Gland Discharge",'vagina_cystocele_rectocoele'=>'Cystocele/Rectocoele','vagina_purulent_bleeding'=>'Purulent Discharge/Bleeding','vagina_erosion_polyp'=>'Erosion/Polyp/Foreign Body'] as $k=>$l): ?>
<label style="display:flex;align-items:center;gap:.4rem;cursor:pointer;padding:.4rem .75rem;background:rgba(255,255,255,.04);border-radius:var(--radius-md);border:1px solid var(--glass-border)">
<input type="checkbox" name="<?=$k?>" value="1" <?=!empty($exam[$k])?'checked':''?> style="width:15px;height:15px;accent-color:var(--secondary)">
<span style="font-size:.82rem"><?=$l?></span>
</label>
<?php endforeach; ?>
</div>
</div>

<!-- CERVIX -->
<div>
<div style="font-weight:700;font-size:.85rem;color:var(--primary-light);margin-bottom:.5rem;text-transform:uppercase">Cervix:</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:1rem">
<div class="form-group">
<label class="form-label">Consistency</label>
<select name="cervix_consistency" class="form-input">
<option value="">Select</option>
<option value="Firm" <?=($exam['cervix_consistency']??'')==='Firm'?'selected':''?>>Firm</option>
<option value="Soft" <?=($exam['cervix_consistency']??'')==='Soft'?'selected':''?>>Soft</option>
</select>
</div>
<div class="form-group">
<label class="form-label">Dilatation</label>
<input type="text" name="cervix_dilatation" class="form-input" value="<?=htmlspecialchars($exam['cervix_dilatation']??'')?>" placeholder="e.g. 3 cm">
</div>
<div class="form-group">
<label class="form-label">Palpable Presenting Part</label>
<input type="text" name="cervix_palpable_presenting" class="form-input" value="<?=htmlspecialchars($exam['cervix_palpable_presenting']??'')?>">
</div>
<div class="form-group">
<label class="form-label">Status of Bag of Water</label>
<select name="cervix_bag_of_water" class="form-input">
<option value="">Select</option>
<option value="Intact" <?=($exam['cervix_bag_of_water']??'')==='Intact'?'selected':''?>>Intact</option>
<option value="Ruptured" <?=($exam['cervix_bag_of_water']??'')==='Ruptured'?'selected':''?>>Ruptured</option>
<option value="Bulging" <?=($exam['cervix_bag_of_water']??'')==='Bulging'?'selected':''?>>Bulging</option>
</select>
</div>
</div>
</div>
</div>
</div>

<!-- SECTION 3: ADMITTING DIAGNOSIS -->
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem;text-transform:uppercase;letter-spacing:.05em;border-bottom:2px solid var(--primary);padding-bottom:.5rem">
<i class="fa-solid fa-file-medical" style="color:var(--primary-light)"></i> Admitting Diagnosis
</h3>
<div class="form-group">
<textarea name="admitting_diagnosis" class="form-textarea" rows="3" placeholder="Enter admitting diagnosis..."><?=htmlspecialchars($exam['admitting_diagnosis']??'')?></textarea>
</div>
<div class="form-group">
<label class="form-label">Attending Physician / Midwife</label>
<input type="text" name="attending_physician" class="form-input" value="<?=htmlspecialchars($exam['attending_physician']??'')?>" placeholder="Full name and signature">
</div>
</div>

<div style="display:flex;justify-content:flex-end;gap:1rem;margin-top:1.5rem">
<a href="/ParentPal%20Maternal%20System/processes/process3.php" class="btn btn-ghost">Back</a>
<button type="submit" class="btn btn-primary btn-lg"><i class="fa-solid fa-floppy-disk"></i> Save Examination</button>
</div>
</form>
<?php endif; ?>

<!-- Examination Records -->
<?php
$histStmt=$db->prepare("SELECT * FROM maternal_examination_records WHERE mother_id=? ORDER BY created_at DESC LIMIT 10");
$histStmt->execute([$patientId]); $examHistory=$histStmt->fetchAll();
?>
<?php if($role==='Mother'||$role==='Newborn'): ?>
<div class="page-header mt-3"><h2 style="font-size:1.2rem">🩺 My Maternal Examination Records</h2></div>
<?php if(empty($examHistory)): ?>
<div class="card animate-slideUp" style="text-align:center;padding:2.5rem;color:var(--text-muted)">
<div style="font-size:2.5rem;margin-bottom:.75rem">🩺</div>
<p style="font-size:.95rem;font-weight:600">No examination records yet</p>
<p style="font-size:.85rem">Your Midwife III will record your maternal clinical examination here.</p>
</div>
<?php else: ?>
<?php foreach($examHistory as $i=>$ex): ?>
<div class="card animate-slideUp mb-3">
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:1.25rem;flex-wrap:wrap;gap:.5rem">
<h3 style="font-size:1rem"><i class="fa-solid fa-stethoscope" style="color:var(--secondary)"></i> Examination #<?=count($examHistory)-$i?></h3>
<div style="text-align:right"><div style="font-size:.82rem;color:var(--text-muted)"><?=date('M d, Y h:i A',strtotime($ex['created_at']))?></div><?php if($ex['attending_physician']): ?><div style="font-size:.8rem;color:var(--primary-light)">By: <?=htmlspecialchars($ex['attending_physician'])?></div><?php endif; ?></div>
</div>
<?php if($ex['history_narrative']): ?>
<div style="background:rgba(255,255,255,.03);border-radius:var(--radius-md);padding:1rem;margin-bottom:1rem;border-left:3px solid var(--primary)">
<div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.4rem">History of Present Condition</div>
<div style="font-size:.9rem;line-height:1.7"><?=nl2br(htmlspecialchars($ex['history_narrative']))?></div>
</div>
<?php endif; ?>
<h4 style="font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:.75rem">Physical Examination</h4>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:.75rem;margin-bottom:1.25rem">
<?php $vitals=['LMP'=>$ex['lmp']?date('M d, Y',strtotime($ex['lmp'])):null,'EDC'=>$ex['edc']?date('M d, Y',strtotime($ex['edc'])):null,'AOG'=>$ex['aog'],'G/P/A'=>($ex['gravida']??'').'/'.($ex['para']??'').'/'.($ex['abortus']??''),'Weight'=>$ex['weight']?$ex['weight'].' kg':null,'BP'=>$ex['blood_pressure'],'FH'=>$ex['fundal_height']?$ex['fundal_height'].' cm':null,'FHT'=>$ex['fetal_heart_tone'],'WC'=>$ex['waist_circumference']?$ex['waist_circumference'].' cm':null,'IE'=>$ex['internal_examination'],'Presentation'=>$ex['presentation'],'Temp'=>$ex['temperature']?$ex['temperature'].'°C':null,'Discharges'=>$ex['discharges'],'BOW'=>$ex['bow']];
foreach($vitals as $label=>$value): if(!$value&&$value!=='0')continue; ?>
<div style="background:rgba(255,255,255,.04);border-radius:var(--radius-md);padding:.875rem;text-align:center">
<div style="font-size:.68rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.25rem"><?=htmlspecialchars($label)?></div>
<div style="font-size:.95rem;font-weight:700"><?=htmlspecialchars($value)?></div>
</div>
<?php endforeach; ?>
</div>
<?php $assessments=['SKIN'=>['Normal'=>$ex['skin_normal']??0,'Pale'=>$ex['skin_pale']??0,'Yellowish'=>$ex['skin_yellowish']??0,'Hematoma'=>$ex['skin_hematoma']??0],'CONJUNCTIVA'=>['Normal'=>$ex['conjunctiva_normal']??0,'Pale'=>$ex['conjunctiva_pale']??0,'Yellowish'=>$ex['conjunctiva_yellowish']??0],'NECK'=>['Normal'=>$ex['neck_normal']??0,'Neck Mass'=>$ex['neck_mass']??0,'Enlarged Lymph Nodes'=>$ex['neck_enlarged_lymph']??0],'BREAST'=>['Normal'=>$ex['breast_normal']??0,'Mass'=>$ex['breast_mass']??0,'Nipple Enlarged'=>$ex['breast_nipple_enlarged']??0],'ABDOMEN'=>['Normal'=>$ex['abdomen_normal']??0,'Abdominal Mass'=>$ex['abdomen_mass']??0,'Varicosities'=>$ex['abdomen_varicosities']??0],'EXTREMITIES'=>['Normal'=>$ex['extremities_normal']??0,'Edema'=>$ex['extremities_edema']??0,'Varicosities'=>$ex['extremities_varicosities']??0]];
$hasAny=false; foreach($assessments as $f){foreach($f as $v){if($v){$hasAny=true;break 2;}}}
if($hasAny): ?>
<h4 style="font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:.75rem">Assessment</h4>
<div style="overflow-x:auto;margin-bottom:1.25rem"><table style="width:100%;border-collapse:collapse;font-size:.85rem">
<thead><tr style="background:rgba(108,99,255,.1)"><th style="padding:.5rem .75rem;text-align:left;font-weight:700;font-style:italic;border:1px solid var(--glass-border);width:120px">Area</th><th style="padding:.5rem .75rem;text-align:left;border:1px solid var(--glass-border)">Findings</th></tr></thead>
<tbody><?php foreach($assessments as $area=>$findings): $found=array_keys(array_filter($findings)); ?>
<tr style="border-bottom:1px solid var(--glass-border)"><td style="padding:.5rem .75rem;font-weight:700;font-style:italic"><?=$area?></td><td style="padding:.5rem .75rem"><?php if(empty($found)): ?><span style="color:var(--text-dim)">—</span><?php else: foreach($found as $f): ?><span class="badge <?=$f==='Normal'?'badge-active':'badge-pending'?>" style="margin-right:.3rem"><?=htmlspecialchars($f)?></span><?php endforeach; endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; ?>
<?php $perineum=array_filter(['Scars'=>$ex['perineum_scars']??0,'Severe Varicosities'=>$ex['perineum_severe_varicosities']??0,'Lacerations'=>$ex['perineum_lacerations']??0,'Warts/Mass'=>$ex['perineum_warts_mass']??0]);
$vagina=array_filter(["Bartholin's Cyst"=>$ex['vagina_bartholin_cyst']??0,"Warts/Skene's"=>$ex['vagina_warts_skene']??0,'Cystocele/Rectocoele'=>$ex['vagina_cystocele_rectocoele']??0,'Purulent Discharge/Bleeding'=>$ex['vagina_purulent_bleeding']??0,'Erosion/Polyp'=>$ex['vagina_erosion_polyp']??0]);
if(!empty($perineum)||!empty($vagina)||$ex['cervix_consistency']||$ex['cervix_dilatation']): ?>
<h4 style="font-size:.8rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--text-muted);margin-bottom:.75rem">Pelvic Examination</h4>
<div style="background:rgba(255,255,255,.03);border:1px solid var(--glass-border);border-radius:var(--radius-lg);padding:1.25rem;margin-bottom:1.25rem">
<?php if(!empty($perineum)): ?><div style="margin-bottom:.5rem"><span style="font-size:.85rem;font-weight:700;color:var(--primary-light)">Perineum: </span><?php foreach(array_keys($perineum) as $p): ?><span class="badge badge-pending" style="margin-right:.3rem"><?=htmlspecialchars($p)?></span><?php endforeach; ?></div><?php endif; ?>
<?php if(!empty($vagina)): ?><div style="margin-bottom:.5rem"><span style="font-size:.85rem;font-weight:700;color:var(--primary-light)">Vagina: </span><?php foreach(array_keys($vagina) as $v): ?><span class="badge badge-pending" style="margin-right:.3rem"><?=htmlspecialchars($v)?></span><?php endforeach; ?></div><?php endif; ?>
<?php if($ex['cervix_consistency']||$ex['cervix_dilatation']||$ex['cervix_bag_of_water']||$ex['cervix_palpable_presenting']): ?><div><span style="font-size:.85rem;font-weight:700;color:var(--primary-light)">Cervix: </span><?php if($ex['cervix_consistency']): ?><span class="badge badge-info" style="margin-right:.3rem">Consistency: <?=htmlspecialchars($ex['cervix_consistency'])?></span><?php endif; ?><?php if($ex['cervix_dilatation']): ?><span class="badge badge-info" style="margin-right:.3rem">Dilatation: <?=htmlspecialchars($ex['cervix_dilatation'])?></span><?php endif; ?><?php if($ex['cervix_palpable_presenting']): ?><span class="badge badge-info" style="margin-right:.3rem">Presenting Part: <?=htmlspecialchars($ex['cervix_palpable_presenting'])?></span><?php endif; ?><?php if($ex['cervix_bag_of_water']): ?><span class="badge badge-info" style="margin-right:.3rem">BOW: <?=htmlspecialchars($ex['cervix_bag_of_water'])?></span><?php endif; ?></div><?php endif; ?>
</div>
<?php endif; ?>
<?php if($ex['admitting_diagnosis']): ?>
<div style="background:rgba(108,99,255,.06);border:1px solid rgba(108,99,255,.2);border-radius:var(--radius-md);padding:1rem">
<div style="font-size:.72rem;color:var(--text-dim);text-transform:uppercase;letter-spacing:.05em;margin-bottom:.3rem">Admitting Diagnosis</div>
<div style="font-size:.95rem;font-weight:500;line-height:1.6"><?=nl2br(htmlspecialchars($ex['admitting_diagnosis']))?></div>
</div>
<?php endif; ?>
</div>
<?php endforeach; ?>
<?php endif; ?>
<?php elseif(!empty($examHistory)): ?>
<div class="card animate-slideUp mt-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-clock-rotate-left" style="color:var(--accent)"></i> Examination History</h3>
<div style="overflow-x:auto"><table class="data-table">
<thead><tr><th>Date</th><th>AOG</th><th>BP</th><th>FH</th><th>FHT</th><th>Temp</th><th>Presentation</th><th>Attending</th></tr></thead>
<tbody>
<?php foreach($examHistory as $eh): ?>
<tr>
<td style="font-size:.82rem"><?=date('M d, Y h:i A',strtotime($eh['created_at']))?></td>
<td><?=htmlspecialchars($eh['aog']?:'—')?></td>
<td style="font-weight:600"><?=htmlspecialchars($eh['blood_pressure']?:'—')?></td>
<td><?=htmlspecialchars($eh['fundal_height']?:'—')?> <?=$eh['fundal_height']?'cm':''?></td>
<td><?=htmlspecialchars($eh['fetal_heart_tone']?:'—')?></td>
<td><?=htmlspecialchars($eh['temperature']?:'—')?> <?=$eh['temperature']?'°C':''?></td>
<td><?=htmlspecialchars($eh['presentation']?:'—')?></td>
<td style="font-size:.82rem"><?=htmlspecialchars($eh['attending_physician']?:'—')?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
</div>
<?php endif; ?>

</div></div></div>
<?php renderFooterScripts(); ?>
