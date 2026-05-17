<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
requireRole(['Mother','Newborn','Midwife']);
$db=getDB(); $userId=$_SESSION['user_id']; $role=$_SESSION['role']; $csrf=generateCSRF(); $msg=''; $msgType='';
$stmt=$db->prepare("SELECT * FROM users WHERE id=?"); $stmt->execute([$userId]); $user=$stmt->fetch();
$patientId=(int)($_GET['patient_id']??($role==='Midwife'?0:$userId));
if($role==='Midwife' && $patientId===0){
    $stmt=$db->prepare("SELECT u.* FROM users u JOIN professional_assignments pa ON u.id=pa.mother_id WHERE pa.professional_id=? AND pa.status='accepted' AND u.role='Mother' ORDER BY u.first_name");
    $stmt->execute([$userId]); $patients=$stmt->fetchAll();
    renderHead('Newborn Physical Examination');
?>
<div class="dashboard-layout"><?php renderSidebar($role,'process4'); ?>
<div class="main-content" id="mainContent"><?php renderTopBar('Newborn Physical Examination',$user); ?>
<div class="page-content"><div class="page-header"><h1>👶 Select Patient</h1></div>
<div class="card animate-slideUp"><div class="table-scroll"><table class="data-table"><thead><tr><th>Mother</th><th>Email</th><th>Action</th></tr></thead><tbody>
<?php foreach($patients as $p): ?><tr><td><div style="font-weight:600"><?=htmlspecialchars($p['first_name'].' '.$p['last_name'])?></div></td><td style="font-size:.85rem;color:var(--text-muted)"><?=htmlspecialchars($p['email'])?></td><td><a href="?patient_id=<?=$p['id']?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-baby"></i> Examine Newborn</a></td></tr><?php endforeach; ?>
<?php if(empty($patients)): ?><tr><td colspan="3" style="text-align:center;padding:2rem;color:var(--text-muted)">No verified patients found.</td></tr><?php endif; ?>
</tbody></table></div></div></div></div></div><?php renderFooterScripts(); return; }
$pStmt=$db->prepare("SELECT * FROM users WHERE id=?"); $pStmt->execute([$patientId]); $patient=$pStmt->fetch();
if(!$patient){ header('Location: /ParentPal%20Maternal%20System/processes/process4.php'); exit; }
// Access control: only assigned clients
if(in_array($role,['Midwife','Medical Technologist'])){
    $check=$db->prepare("SELECT id FROM professional_assignments WHERE professional_id=? AND mother_id=? AND status='accepted'");
    $check->execute([$userId,$patientId]);
    if(!$check->fetch()){ header('Location: /ParentPal%20Maternal%20System/processes/process4.php'); exit; }
}
$nbStmt=$db->prepare("SELECT * FROM newborns WHERE mother_id=? LIMIT 1"); $nbStmt->execute([$patientId]); $newborn=$nbStmt->fetch();
$vsStmt=$db->prepare("SELECT * FROM vital_signs_records WHERE mother_id=? ORDER BY date_recorded DESC LIMIT 3"); $vsStmt->execute([$patientId]); $vitalSigns=$vsStmt->fetchAll();
$exStmt=$db->prepare("SELECT * FROM newborn_physical_examination WHERE mother_id=? ORDER BY created_at DESC LIMIT 10"); $exStmt->execute([$patientId]); $examRecords=$exStmt->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST' && $role==='Midwife' && validateCSRF($_POST['csrf_token']??'')){
    $nbId=$newborn['id']??null;
    if(!$nbId && !empty($_POST['baby_name'])){
        $nbStmt2=$db->prepare("INSERT INTO newborns (mother_id,unique_key,first_name,last_name,sex,birthday,birth_weight,apgar_score_1min,apgar_score_5min) VALUES (?,?,?,?,?,?,?,?,?)");
        $uk='NB-'.$patientId.'-'.time();
        $nbStmt2->execute([$patientId,$uk,sanitize($_POST['baby_name']??''),'',sanitize($_POST['sex']??''),$_POST['delivery_date']??null,(float)($_POST['weight']??0)?:null,(int)($_POST['apgar_1min']??0)?:null,(int)($_POST['apgar_5min']??0)?:null]);
        $nbId=$db->lastInsertId();
    }
    $enc=json_encode(['immediate_drying'=>isset($_POST['enc_drying']),'cord_clamping'=>isset($_POST['enc_cord']),'weighing'=>isset($_POST['enc_weighing']),'skin_to_skin'=>isset($_POST['enc_skin']),'eye_prophylaxis'=>isset($_POST['enc_eye']),'vitamin_k'=>isset($_POST['enc_vitk']),'hepatitis_b'=>isset($_POST['enc_hepb']),'bcg'=>isset($_POST['enc_bcg']),'screening'=>isset($_POST['enc_screen'])]);
    $data=['newborn_id'=>$nbId,'mother_id'=>$patientId,'recorded_by'=>$userId,'baby_name'=>sanitize($_POST['baby_name']??''),'bed_no'=>sanitize($_POST['bed_no']??''),'sex'=>sanitize($_POST['sex']??''),'delivery_date'=>$_POST['delivery_date']??null,'delivery_time'=>$_POST['delivery_time']??null,'time_out'=>$_POST['time_out']??null,'placenta_type'=>sanitize($_POST['placenta_type']??''),'estimated_blood_loss'=>(float)($_POST['estimated_blood_loss']??0)?:null,'apgar_1min'=>(int)($_POST['apgar_1min']??0)?:null,'apgar_5min'=>(int)($_POST['apgar_5min']??0)?:null,'head_circumference'=>(float)($_POST['head_circumference']??0)?:null,'chest_circumference'=>(float)($_POST['chest_circumference']??0)?:null,'abdomen_circumference'=>(float)($_POST['abdomen_circumference']??0)?:null,'length'=>(float)($_POST['length']??0)?:null,'weight'=>(float)($_POST['weight']??0)?:null,'essential_newborn_care'=>$enc,'attending_midwife'=>sanitize($_POST['attending_midwife']??'')];
    $cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($data))); $vals=implode(',',array_fill(0,count($data),'?'));
    $stmt=$db->prepare("INSERT INTO newborn_physical_examination ($cols) VALUES ($vals)"); $stmt->execute(array_values($data));
    $msg='Newborn physical examination recorded!'; $msgType='success';
    $exStmt=$db->prepare("SELECT * FROM newborn_physical_examination WHERE mother_id=? ORDER BY created_at DESC LIMIT 10"); $exStmt->execute([$patientId]); $examRecords=$exStmt->fetchAll();
}
renderHead('Newborn Physical Examination');
?>
<div class="dashboard-layout"><?php renderSidebar($role,'process4'); ?>
<div class="main-content" id="mainContent"><?php renderTopBar('Newborn Physical Examination',$user); ?>
<div class="page-content">
<?php if($msg): ?><div class="alert alert-<?=$msgType==='success'?'success':'error'?> mb-3"><span class="alert-icon"><?=$msgType==='success'?'✅':'❌'?></span><div class="alert-body"><div class="alert-text"><?=htmlspecialchars($msg)?></div></div></div><?php endif; ?>
<div class="page-header"><h1>�� Newborn Physical Examination</h1><?php if($role==='Midwife'): ?><a href="/ParentPal%20Maternal%20System/processes/process4.php" class="btn btn-ghost btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a><?php endif; ?></div>
<div class="glass-card p-3 mb-3" style="background:linear-gradient(135deg,rgba(0,212,170,.15),rgba(108,99,255,.1));border-color:rgba(0,212,170,.3)">
<div style="display:flex;align-items:center;gap:1rem"><div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--primary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.1rem;color:#fff;flex-shrink:0"><?=strtoupper(substr($patient['first_name'],0,1).substr($patient['last_name'],0,1))?></div><div><div style="font-weight:700;font-size:1.1rem"><?=htmlspecialchars($patient['first_name'].' '.$patient['last_name'])?></div><div style="font-size:.85rem;color:var(--text-muted)">Newborn Physical Examination</div></div></div></div>
<?php if($role==='Midwife'): ?>
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-baby" style="color:var(--accent)"></i> APGAR Scoring & Newborn Assessment</h3>
<form method="POST">
<input type="hidden" name="csrf_token" value="<?=$csrf?>">
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Baby's Name</label><input type="text" name="baby_name" class="form-input" value="<?=htmlspecialchars($newborn['first_name']??'')?>"></div>
<div class="form-group"><label class="form-label">Bed No.</label><input type="text" name="bed_no" class="form-input"></div>
<div class="form-group"><label class="form-label">Sex</label><select name="sex" class="form-input"><option value="">Select</option><option value="Male" <?=($newborn['sex']??'')==='Male'?'selected':''?>>Male</option><option value="Female" <?=($newborn['sex']??'')==='Female'?'selected':''?>>Female</option></select></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Delivery Date</label><input type="date" name="delivery_date" class="form-input" value="<?=date('Y-m-d')?>"></div>
<div class="form-group"><label class="form-label">Delivery Time</label><input type="time" name="delivery_time" class="form-input" value="<?=date('H:i')?>"></div>
<div class="form-group"><label class="form-label">Time Out</label><input type="time" name="time_out" class="form-input"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Placenta Type</label><select name="placenta_type" class="form-input"><option value="">Select</option><option>Shultz</option><option>Duncan</option></select></div>
<div class="form-group"><label class="form-label">Estimated Blood Loss (mL)</label><input type="number" step=".1" name="estimated_blood_loss" class="form-input"></div>
<div class="form-group"><label class="form-label">Attending Midwife</label><input type="text" name="attending_midwife" class="form-input"></div>
</div>
<h4 style="font-size:.9rem;margin:1rem 0 .75rem;color:var(--text-muted)">APGAR Score</h4>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">APGAR Score — 1 min</label><input type="number" name="apgar_1min" class="form-input" min="0" max="10" placeholder="0-10"></div>
<div class="form-group"><label class="form-label">APGAR Score — 5 min</label><input type="number" name="apgar_5min" class="form-input" min="0" max="10" placeholder="0-10"></div>
</div>
<h4 style="font-size:.9rem;margin:1rem 0 .75rem;color:var(--text-muted)">Anthropometric Measurements</h4>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr 1fr;gap:1rem">
<div class="form-group"><label class="form-label">Head Circ. (cm)</label><input type="number" step=".1" name="head_circumference" class="form-input"></div>
<div class="form-group"><label class="form-label">Chest Circ. (cm)</label><input type="number" step=".1" name="chest_circumference" class="form-input"></div>
<div class="form-group"><label class="form-label">Abdomen Circ. (cm)</label><input type="number" step=".1" name="abdomen_circumference" class="form-input"></div>
<div class="form-group"><label class="form-label">Length (cm)</label><input type="number" step=".1" name="length" class="form-input"></div>
<div class="form-group"><label class="form-label">Weight (kg)</label><input type="number" step=".001" name="weight" class="form-input"></div>
</div>
<h4 style="font-size:.9rem;margin:1rem 0 .75rem;color:var(--text-muted)">Essential Newborn Care Checklist</h4>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.75rem">
<?php $encItems=['enc_drying'=>'Immediate Drying','enc_cord'=>'Cord Clamping','enc_weighing'=>'Weighing','enc_skin'=>'Skin to Skin','enc_eye'=>'Eye Prophylaxis','enc_vitk'=>'Vitamin K','enc_hepb'=>'Hepatitis B','enc_bcg'=>'BCG','enc_screen'=>'Newborn Screening']; ?>
<?php foreach($encItems as $k=>$label): ?>
<label style="display:flex;align-items:center;gap:.5rem;cursor:pointer;padding:.5rem;background:rgba(255,255,255,.03);border-radius:var(--radius-md);border:1px solid var(--glass-border)"><input type="checkbox" name="<?=$k?>" value="1" style="width:16px;height:16px"> <span style="font-size:.85rem"><?=$label?></span></label>
<?php endforeach; ?>
</div>
<div style="display:flex;justify-content:flex-end;margin-top:1.5rem"><button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Examination</button></div>
</form></div>
<?php endif; ?>
<div class="card animate-slideUp">
<h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-clock-rotate-left" style="color:var(--accent)"></i> Examination History</h3>
<?php if(empty($examRecords)): ?><div style="text-align:center;padding:2rem;color:var(--text-muted)"><div style="font-size:2.5rem;margin-bottom:.75rem">👶</div><p>No examination records yet.</p></div>
<?php else: ?><div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Date</th><th>Baby Name</th><th>Sex</th><th>Weight</th><th>APGAR 1min</th><th>APGAR 5min</th><th>Head Circ.</th></tr></thead><tbody>
<?php foreach($examRecords as $ex): ?><tr><td style="font-size:.82rem"><?=date('M d, Y',strtotime($ex['created_at']))?></td><td style="font-weight:600"><?=htmlspecialchars($ex['baby_name']?:'—')?></td><td><?=htmlspecialchars($ex['sex']?:'—')?></td><td><?=$ex['weight']?htmlspecialchars($ex['weight']).' kg':'—'?></td><td><?php $a1=$ex['apgar_1min']; if($a1!==null): ?><span class="badge <?=$a1>=7?'badge-active':($a1>=4?'badge-pending':'badge-rejected')?>"><?=$a1?></span><?php else: ?>—<?php endif; ?></td><td><?php $a5=$ex['apgar_5min']; if($a5!==null): ?><span class="badge <?=$a5>=7?'badge-active':($a5>=4?'badge-pending':'badge-rejected')?>"><?=$a5?></span><?php else: ?>—<?php endif; ?></td><td><?=$ex['head_circumference']?htmlspecialchars($ex['head_circumference']).' cm':'—'?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</div>
</div></div></div>
<?php renderFooterScripts(); ?>
