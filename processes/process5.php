<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
requireRole(['Mother','Newborn','Medical Technologist']);
$db=getDB(); $userId=$_SESSION['user_id']; $role=$_SESSION['role']; $csrf=generateCSRF(); $msg=''; $msgType='';
$stmt=$db->prepare("SELECT * FROM users WHERE id=?"); $stmt->execute([$userId]); $user=$stmt->fetch();
$patientId=(int)($_GET['patient_id']??($role==='Medical Technologist'?0:$userId));
if($role==='Medical Technologist' && $patientId===0){
    $stmt=$db->prepare("SELECT u.* FROM users u JOIN professional_assignments pa ON u.id=pa.mother_id WHERE pa.professional_id=? AND pa.status='accepted' AND u.role='Mother' ORDER BY u.first_name");
    $stmt->execute([$userId]); $patients=$stmt->fetchAll();
    renderHead('Gross Examination');
?>
<div class="dashboard-layout"><?php renderSidebar($role,'process5'); ?>
<div class="main-content" id="mainContent"><?php renderTopBar('Gross Examination',$user); ?>
<div class="page-content"><div class="page-header"><h1>🔬 Select Patient</h1></div>
<div class="card animate-slideUp"><div class="table-scroll"><table class="data-table"><thead><tr><th>Patient</th><th>Email</th><th>Action</th></tr></thead><tbody>
<?php foreach($patients as $p): ?><tr><td><div style="font-weight:600"><?=htmlspecialchars($p['first_name'].' '.$p['last_name'])?></div></td><td style="font-size:.85rem;color:var(--text-muted)"><?=htmlspecialchars($p['email'])?></td><td><a href="?patient_id=<?=$p['id']?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-microscope"></i> Record Results</a></td></tr><?php endforeach; ?>
<?php if(empty($patients)): ?><tr><td colspan="3" style="text-align:center;padding:2rem;color:var(--text-muted)">No verified patients found.</td></tr><?php endif; ?>
</tbody></table></div></div></div></div></div><?php renderFooterScripts(); return; }
$pStmt=$db->prepare("SELECT * FROM users WHERE id=?"); $pStmt->execute([$patientId]); $patient=$pStmt->fetch();
if(!$patient){ header('Location: /ParentPal%20Maternal%20System/processes/process5.php'); exit; }
// Access control: only assigned clients
if($role==='Medical Technologist'){
    $check=$db->prepare("SELECT id FROM professional_assignments WHERE professional_id=? AND mother_id=? AND status='accepted'");
    $check->execute([$userId,$patientId]);
    if(!$check->fetch()){ header('Location: /ParentPal%20Maternal%20System/processes/process5.php'); exit; }
}
$nbStmt=$db->prepare("SELECT * FROM newborns WHERE mother_id=? LIMIT 1"); $nbStmt->execute([$patientId]); $newborn=$nbStmt->fetch();
$vsStmt=$db->prepare("SELECT * FROM vital_signs_records WHERE mother_id=? ORDER BY date_recorded DESC LIMIT 3"); $vsStmt->execute([$patientId]); $vitalSigns=$vsStmt->fetchAll();
$npeStmt=$db->prepare("SELECT * FROM newborn_physical_examination WHERE mother_id=? ORDER BY created_at DESC LIMIT 3"); $npeStmt->execute([$patientId]); $npeRecords=$npeStmt->fetchAll();
$lrStmt=$db->prepare("SELECT * FROM lab_results WHERE mother_id=? ORDER BY created_at DESC LIMIT 20"); $lrStmt->execute([$patientId]); $labResults=$lrStmt->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST' && $role==='Medical Technologist' && validateCSRF($_POST['csrf_token']??'')){
    $testTypes=$_POST['test_type']??[];
    $testDates=$_POST['test_date']??[];
    $resultValues=$_POST['result_value']??[];
    $refRanges=$_POST['ref_range']??[];
    $interpretations=$_POST['interpretation']??[];
    $saved=0;
    foreach($testTypes as $i=>$tt){
        if(empty($tt))continue;
        $rd=['newborn_id'=>$newborn['id']??null,'mother_id'=>$patientId,'recorded_by'=>$userId,'test_type'=>sanitize($tt),'test_date'=>$testDates[$i]??date('Y-m-d'),'results_data'=>json_encode(['value'=>sanitize($resultValues[$i]??''),'reference_range'=>sanitize($refRanges[$i]??'')]),'interpretation'=>sanitize($interpretations[$i]??'')];
        $cols=implode(',',array_map(fn($k)=>"`$k`",array_keys($rd))); $vals=implode(',',array_fill(0,count($rd),'?'));
        $stmt=$db->prepare("INSERT INTO lab_results ($cols) VALUES ($vals)"); $stmt->execute(array_values($rd)); $saved++;
    }
    // Handle document upload
    if(!empty($_FILES['lab_doc']['name'])){
        $ud=APP_ROOT.'/uploads/lab_docs/'; if(!is_dir($ud))mkdir($ud,0755,true);
        $ext=strtolower(pathinfo($_FILES['lab_doc']['name'],PATHINFO_EXTENSION));
        if(in_array($ext,['pdf','jpg','jpeg','png'])&&$_FILES['lab_doc']['size']<=10*1024*1024){
            $nn='lab_'.bin2hex(random_bytes(8)).'.'.$ext;
            move_uploaded_file($_FILES['lab_doc']['tmp_name'],$ud.$nn);
            // Update last inserted lab result with doc path
            $db->prepare("UPDATE lab_results SET document_path=? WHERE mother_id=? AND recorded_by=? ORDER BY created_at DESC LIMIT 1")->execute(['lab_docs/'.$nn,$patientId,$userId]);
        }
    }
    $msg="$saved lab result(s) recorded successfully!"; $msgType='success';
    $lrStmt=$db->prepare("SELECT * FROM lab_results WHERE mother_id=? ORDER BY created_at DESC LIMIT 20"); $lrStmt->execute([$patientId]); $labResults=$lrStmt->fetchAll();
}
renderHead('Gross Examination');
?>
<div class="dashboard-layout"><?php renderSidebar($role,'process5'); ?>
<div class="main-content" id="mainContent"><?php renderTopBar('Gross Examination',$user); ?>
<div class="page-content">
<?php if($msg): ?><div class="alert alert-<?=$msgType==='success'?'success':'error'?> mb-3"><span class="alert-icon"><?=$msgType==='success'?'✅':'❌'?></span><div class="alert-body"><div class="alert-text"><?=htmlspecialchars($msg)?></div></div></div><?php endif; ?>
<div class="page-header"><h1>🔬 Gross Examination / Lab Results</h1><?php if($role==='Medical Technologist'): ?><a href="/ParentPal%20Maternal%20System/processes/process5.php" class="btn btn-ghost btn-sm"><i class="fa-solid fa-arrow-left"></i> Back</a><?php endif; ?></div>
<div class="glass-card p-3 mb-3" style="background:linear-gradient(135deg,rgba(108,99,255,.15),rgba(255,107,157,.1));border-color:rgba(108,99,255,.3)">
<div style="display:flex;align-items:center;gap:1rem"><div style="width:52px;height:52px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1.1rem;color:#fff;flex-shrink:0"><?=strtoupper(substr($patient['first_name'],0,1).substr($patient['last_name'],0,1))?></div><div><div style="font-weight:700;font-size:1.1rem"><?=htmlspecialchars($patient['first_name'].' '.$patient['last_name'])?></div><div style="font-size:.85rem;color:var(--text-muted)">Gross Examination</div></div></div></div>
<!-- Reference Records -->
<?php if(!empty($vitalSigns)||!empty($npeRecords)): ?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem">
<?php if(!empty($vitalSigns)): ?>
<div class="card animate-slideUp">
<h3 style="font-size:.9rem;margin-bottom:.75rem"><i class="fa-solid fa-heart-pulse" style="color:var(--accent)"></i> Latest Vital Signs</h3>
<div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Date</th><th>BP</th><th>Temp</th><th>Pulse</th></tr></thead><tbody>
<?php foreach($vitalSigns as $vs): ?><tr><td style="font-size:.78rem"><?=date('M d',strtotime($vs['date_recorded']))?></td><td style="font-weight:600;font-size:.85rem"><?=htmlspecialchars($vs['blood_pressure']?:'—')?></td><td style="font-size:.85rem"><?=htmlspecialchars($vs['temperature']?:'—')?></td><td style="font-size:.85rem"><?=htmlspecialchars($vs['pulse_rate']?:'—')?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>
<?php if(!empty($npeRecords)): ?>
<div class="card animate-slideUp">
<h3 style="font-size:.9rem;margin-bottom:.75rem"><i class="fa-solid fa-baby" style="color:var(--primary-light)"></i> Newborn Physical Exam</h3>
<div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Date</th><th>Weight</th><th>APGAR 1</th><th>APGAR 5</th></tr></thead><tbody>
<?php foreach($npeRecords as $np): ?><tr><td style="font-size:.78rem"><?=date('M d',strtotime($np['created_at']))?></td><td style="font-size:.85rem"><?=$np['weight']?htmlspecialchars($np['weight']).' kg':'—'?></td><td><?php $a=$np['apgar_1min']; echo $a!==null?"<span class='badge ".($a>=7?'badge-active':($a>=4?'badge-pending':'badge-rejected'))."'>$a</span>":'—'; ?></td><td><?php $a=$np['apgar_5min']; echo $a!==null?"<span class='badge ".($a>=7?'badge-active':($a>=4?'badge-pending':'badge-rejected'))."'>$a</span>":'—'; ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>
</div>
<?php endif; ?>
<?php if($role==='Medical Technologist'): ?>
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-flask" style="color:var(--primary-light)"></i> Record Lab Results</h3>
<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?=$csrf?>">
<div style="overflow-x:auto"><table style="width:100%;border-collapse:collapse;font-size:.85rem" id="labTable">
<thead><tr style="background:rgba(255,255,255,.04)"><th style="padding:.5rem;text-align:left;color:var(--text-dim)">Test Type</th><th style="padding:.5rem;text-align:left;color:var(--text-dim)">Date</th><th style="padding:.5rem;text-align:left;color:var(--text-dim)">Result Value</th><th style="padding:.5rem;text-align:left;color:var(--text-dim)">Reference Range</th><th style="padding:.5rem;text-align:left;color:var(--text-dim)">Interpretation</th></tr></thead>
<tbody id="labBody">
<?php $testOpts=['CBC','Urinalysis','Blood Typing','Newborn Screening','Hepatitis B','Syphilis (RPR)','HIV','Blood Glucose','Hemoglobin','Hematocrit','Platelet Count','Other']; ?>
<tr>
<td style="padding:.25rem"><select name="test_type[]" class="form-input" style="min-width:140px;padding:.4rem .6rem;font-size:.82rem"><option value="">Select Test</option><?php foreach($testOpts as $t): ?><option value="<?=$t?>"><?=$t?></option><?php endforeach; ?></select></td>
<td style="padding:.25rem"><input type="date" name="test_date[]" class="form-input" style="min-width:120px;padding:.4rem .6rem;font-size:.82rem" value="<?=date('Y-m-d')?>"></td>
<td style="padding:.25rem"><input type="text" name="result_value[]" class="form-input" style="min-width:100px;padding:.4rem .6rem;font-size:.82rem" placeholder="e.g. 12.5 g/dL"></td>
<td style="padding:.25rem"><input type="text" name="ref_range[]" class="form-input" style="min-width:100px;padding:.4rem .6rem;font-size:.82rem" placeholder="e.g. 12-16 g/dL"></td>
<td style="padding:.25rem"><select name="interpretation[]" class="form-input" style="min-width:110px;padding:.4rem .6rem;font-size:.82rem"><option value="">Select</option><option>Normal</option><option>Abnormal</option><option>Borderline</option><option>Reactive</option><option>Non-Reactive</option></select></td>
</tr>
</tbody></table></div>
<button type="button" onclick="addLabRow()" class="btn btn-ghost btn-sm mt-2"><i class="fa-solid fa-plus"></i> Add Test</button>
<div class="form-group mt-3"><label class="form-label">Upload Lab Document (optional)</label><input type="file" name="lab_doc" class="form-input" accept=".pdf,.jpg,.jpeg,.png"><div style="font-size:.75rem;color:var(--text-dim);margin-top:.3rem">PDF, JPG, PNG (max 10MB)</div></div>
<div style="display:flex;justify-content:flex-end;margin-top:1rem"><button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Save Lab Results</button></div>
</form></div>
<?php endif; ?>
<!-- Lab Results History -->
<div class="card animate-slideUp">
<h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-clock-rotate-left" style="color:var(--accent)"></i> Lab Results History</h3>
<?php if(empty($labResults)): ?><div style="text-align:center;padding:2rem;color:var(--text-muted)"><div style="font-size:2.5rem;margin-bottom:.75rem">🧪</div><p>No lab results recorded yet.</p></div>
<?php else: ?><div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Date</th><th>Test Type</th><th>Result</th><th>Reference Range</th><th>Interpretation</th><th>Document</th></tr></thead><tbody>
<?php foreach($labResults as $lr): $rd=json_decode($lr['results_data']??'{}',true); ?><tr>
<td style="font-size:.82rem"><?=date('M d, Y',strtotime($lr['test_date']))?></td>
<td style="font-weight:600"><?=htmlspecialchars($lr['test_type'])?></td>
<td style="font-size:.85rem"><?=htmlspecialchars($rd['value']??'—')?></td>
<td style="font-size:.82rem;color:var(--text-muted)"><?=htmlspecialchars($rd['reference_range']??'—')?></td>
<td><?php $interp=$lr['interpretation']??''; $bc=$interp==='Normal'?'badge-active':($interp==='Abnormal'?'badge-rejected':'badge-pending'); if($interp): ?><span class="badge <?=$bc?>"><?=htmlspecialchars($interp)?></span><?php else: ?>—<?php endif; ?></td>
<td><?php if($lr['document_path']): ?><a href="/ParentPal%20Maternal%20System/uploads/<?=htmlspecialchars($lr['document_path'])?>" target="_blank" class="btn btn-ghost btn-sm"><i class="fa-solid fa-file"></i> View</a><?php else: ?>—<?php endif; ?></td>
</tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</div>
</div></div></div>
<script>
function addLabRow() {
    const opts = <?=json_encode($testOpts)?>;
    const tbody = document.getElementById('labBody');
    const tr = document.createElement('tr');
    tr.innerHTML = '<td style="padding:.25rem"><select name="test_type[]" class="form-input" style="min-width:140px;padding:.4rem .6rem;font-size:.82rem"><option value="">Select Test</option>' + opts.map(o=>'<option value="'+o+'">'+o+'</option>').join('') + '</select></td><td style="padding:.25rem"><input type="date" name="test_date[]" class="form-input" style="min-width:120px;padding:.4rem .6rem;font-size:.82rem" value="<?=date('Y-m-d')?>"></td><td style="padding:.25rem"><input type="text" name="result_value[]" class="form-input" style="min-width:100px;padding:.4rem .6rem;font-size:.82rem" placeholder="e.g. 12.5 g/dL"></td><td style="padding:.25rem"><input type="text" name="ref_range[]" class="form-input" style="min-width:100px;padding:.4rem .6rem;font-size:.82rem" placeholder="e.g. 12-16 g/dL"></td><td style="padding:.25rem"><select name="interpretation[]" class="form-input" style="min-width:110px;padding:.4rem .6rem;font-size:.82rem"><option value="">Select</option><option>Normal</option><option>Abnormal</option><option>Borderline</option><option>Reactive</option><option>Non-Reactive</option></select></td>';
    tbody.appendChild(tr);
}
</script>
<?php renderFooterScripts(); ?>
