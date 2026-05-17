<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
requireRole(['Mother','Newborn','ASW-THCBH']);
$db=getDB(); $userId=$_SESSION['user_id']; $role=$_SESSION['role']; $csrf=generateCSRF(); $msg=''; $msgType='';
$stmt=$db->prepare("SELECT * FROM users WHERE id=?"); $stmt->execute([$userId]); $user=$stmt->fetch();

// Handle document deletion (mother removes a rejected doc)
if(isset($_GET['delete_doc']) && in_array($role,['Mother','Newborn'])){
    $docId=(int)$_GET['delete_doc'];
    // Verify this doc belongs to this mother and is rejected
    $chk=$db->prepare("SELECT ccd.id FROM clinical_care_documents ccd JOIN clinical_care_records ccr ON ccd.clinical_care_record_id=ccr.id WHERE ccd.id=? AND ccr.mother_id=? AND ccd.doc_status='rejected'");
    $chk->execute([$docId,$userId]);
    if($chk->fetch()){
        $db->prepare("DELETE FROM clinical_care_documents WHERE id=?")->execute([$docId]);
        $msg='Rejected document removed. You can now upload a replacement.'; $msgType='success';
    }
    header('Location: /ParentPal%20Maternal%20System/processes/process1.php?tab=docs');
    exit;
}

// Fetch existing record
$existingRecord=null; $existingHistory=null; $existingDocs=[];
if(in_array($role,['Mother','Newborn'])){
    $stmt=$db->prepare("SELECT * FROM clinical_care_records WHERE mother_id=? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$userId]); $existingRecord=$stmt->fetch();
    if($existingRecord){
        $stmt=$db->prepare("SELECT * FROM history_physical_examination WHERE clinical_care_record_id=? LIMIT 1");
        $stmt->execute([$existingRecord['id']]); $existingHistory=$stmt->fetch();
        $stmt=$db->prepare("SELECT * FROM clinical_care_documents WHERE clinical_care_record_id=? ORDER BY document_type,uploaded_at");
        $stmt->execute([$existingRecord['id']]); $existingDocs=$stmt->fetchAll();
    }
}

// ASW-THCBH sees all records
$allRecords=[];
if($role==='ASW-THCBH'){
    $stmt=$db->prepare("SELECT ccr.*,u.first_name,u.last_name,u.email FROM clinical_care_records ccr LEFT JOIN users u ON ccr.mother_id=u.id ORDER BY ccr.created_at DESC");
    $stmt->execute(); $allRecords=$stmt->fetchAll();
}

// ── POST: Save Admission Form ─────────────────────────────────────────────────
if($_SERVER['REQUEST_METHOD']==='POST' && in_array($role,['Mother','Newborn']) && validateCSRF($_POST['csrf_token']??'')){
    $section=$_POST['save_section']??'';

    if($section==='admission'){
        $d=['mother_id'=>$userId,'family_case_number'=>sanitize($_POST['family_case_number']??''),
            'philhealth_member'=>sanitize($_POST['philhealth_member']??''),'patient_name'=>sanitize($_POST['patient_name']??''),
            'sex'=>sanitize($_POST['sex']??''),'age'=>(int)($_POST['age']??0),'birthday'=>$_POST['birthday']??null,
            'status'=>sanitize($_POST['civil_status']??''),'blood_type'=>sanitize($_POST['blood_type']??''),
            'place_of_birth'=>sanitize($_POST['place_of_birth']??''),'occupation'=>sanitize($_POST['occupation']??''),
            'religion'=>sanitize($_POST['religion']??''),'complete_address'=>sanitize($_POST['complete_address']??''),
            'cellphone'=>sanitize($_POST['cellphone']??''),'father_name'=>sanitize($_POST['father_name']??''),
            'mother_maiden_name'=>sanitize($_POST['mother_maiden_name']??''),'spouse_name'=>sanitize($_POST['spouse_name']??''),
            'spouse_age'=>(int)($_POST['spouse_age']??0)?:null,'spouse_birthday'=>$_POST['spouse_birthday']??null,
            'spouse_education'=>sanitize($_POST['spouse_education']??''),'spouse_occupation'=>sanitize($_POST['spouse_occupation']??''),
            'chief_complaints'=>sanitize($_POST['chief_complaints']??''),
            'admitting_diagnosis_mother'=>sanitize($_POST['admitting_diagnosis_mother']??''),
            'admitting_diagnosis_newborn'=>sanitize($_POST['admitting_diagnosis_newborn']??''),
            'admission_date_mother'=>$_POST['admission_date_mother']??null,'admission_date_newborn'=>$_POST['admission_date_newborn']??null,
            'attendant_midwife'=>sanitize($_POST['attendant_midwife']??''),
            'final_diagnosis_mother'=>sanitize($_POST['final_diagnosis_mother']??''),
            'final_diagnosis_newborn'=>sanitize($_POST['final_diagnosis_newborn']??''),
            'result'=>sanitize($_POST['result']??''),'reason_for_referral'=>sanitize($_POST['reason_for_referral']??''),
            'date_left_facility'=>$_POST['date_left_facility']??null,'transport_method'=>sanitize($_POST['transport_method']??''),
            'discharge_date'=>$_POST['discharge_date']??null,'discharged_by'=>sanitize($_POST['discharged_by']??''),
            'admission_status'=>'pending','verification_status'=>'pending'];
        try{
            $db->beginTransaction();
            if($existingRecord){
                $sets=implode(',',array_map(function($k){return "`$k`=?";},array_keys($d)));
                $vals=array_values($d); $vals[]=$existingRecord['id'];
                $db->prepare("UPDATE clinical_care_records SET $sets WHERE id=?")->execute($vals);
                $rid=$existingRecord['id'];
            } else {
                $cols=implode(',',array_map(function($k){return "`$k`";},array_keys($d)));
                $phs=implode(',',array_fill(0,count($d),'?'));
                $db->prepare("INSERT INTO clinical_care_records ($cols) VALUES ($phs)")->execute(array_values($d));
                $rid=$db->lastInsertId();
            }
            $db->commit();
            $msg='Admission Form saved and sent for verification.'; $msgType='success';
            // Save/update newborn record
            $babyFirst=sanitize($_POST['baby_first_name']??'');
            $babyLast=sanitize($_POST['baby_last_name']??'');
            if(!empty($babyFirst)){
                $nbCheck=$db->prepare("SELECT id FROM newborns WHERE mother_id=? LIMIT 1");
                $nbCheck->execute([$userId]); $existingNb=$nbCheck->fetch();
                $nbData=['first_name'=>$babyFirst,'last_name'=>$babyLast,
                    'sex'=>sanitize($_POST['baby_sex']??''),'birthday'=>$_POST['baby_birthday']??null,
                    'blood_type'=>sanitize($_POST['baby_blood_type']??''),
                    'birth_weight'=>(float)($_POST['baby_birth_weight']??0)?:null,
                    'apgar_score_1min'=>(int)($_POST['baby_apgar_1min']??0)?:null,
                    'apgar_score_5min'=>(int)($_POST['baby_apgar_5min']??0)?:null];
                if($existingNb){
                    $sets=implode(',',array_map(function($k){return "`$k`=?";},array_keys($nbData)));
                    $vals=array_values($nbData); $vals[]=$existingNb['id'];
                    $db->prepare("UPDATE newborns SET $sets WHERE id=?")->execute($vals);
                } else {
                    $nbData['mother_id']=$userId;
                    $nbData['unique_key']='NB-'.$userId.'-'.time();
                    $cols=implode(',',array_map(function($k){return "`$k`";},array_keys($nbData)));
                    $phs=implode(',',array_fill(0,count($nbData),'?'));
                    $db->prepare("INSERT INTO newborns ($cols) VALUES ($phs)")->execute(array_values($nbData));
                }
            }
        } catch(Exception $e){ $db->rollBack(); $msg='Error: '.$e->getMessage(); $msgType='error'; }
        $stmt=$db->prepare("SELECT * FROM clinical_care_records WHERE id=?"); $stmt->execute([$rid??$existingRecord['id']]); $existingRecord=$stmt->fetch();
    }

    elseif($section==='history' && $existingRecord){
        $h=['lmp'=>$_POST['lmp']??null,'edc'=>$_POST['edc']??null,'aog'=>sanitize($_POST['aog']??''),
            'gravida'=>(int)($_POST['gravida']??0)?:null,'para'=>(int)($_POST['para']??0)?:null,
            'abortus'=>(int)($_POST['abortus']??0)?:null,'weight'=>(float)($_POST['weight']??0)?:null,
            'blood_pressure'=>sanitize($_POST['bp']??''),'fundal_height'=>(float)($_POST['fundal_height']??0)?:null,
            'fetal_heart_tone'=>sanitize($_POST['fetal_heart_tone']??''),
            'waist_circumference'=>(float)($_POST['waist_circumference']??0)?:null,
            'internal_examination'=>sanitize($_POST['internal_examination']??''),
            'presentation'=>sanitize($_POST['presentation']??''),'temperature'=>(float)($_POST['temperature']??0)?:null,
            'discharges'=>sanitize($_POST['discharges']??''),'bow'=>sanitize($_POST['bow']??''),
            'skin_exam'=>sanitize($_POST['skin_exam']??''),'conjunctiva_exam'=>sanitize($_POST['conjunctiva_exam']??''),
            'neck_exam'=>sanitize($_POST['neck_exam']??''),'breast_exam'=>sanitize($_POST['breast_exam']??''),
            'abdomen_exam'=>sanitize($_POST['abdomen_exam']??''),'extremities_exam'=>sanitize($_POST['extremities_exam']??''),
            'perineum'=>sanitize($_POST['perineum']??''),'vagina'=>sanitize($_POST['vagina']??''),
            'cervix_details'=>sanitize($_POST['cervix_details']??''),
            'admitting_diagnosis'=>sanitize($_POST['admitting_diagnosis_hist']??''),
            'attending_physician'=>sanitize($_POST['attending_physician']??''),
            'history_narrative'=>sanitize($_POST['history_narrative']??'')];
        try{
            $db->beginTransaction();
            if($existingHistory){
                $sets=implode(',',array_map(function($k){return "`$k`=?";},array_keys($h)));
                $vals=array_values($h); $vals[]=$existingHistory['id'];
                $db->prepare("UPDATE history_physical_examination SET $sets WHERE id=?")->execute($vals);
            } else {
                $h['clinical_care_record_id']=$existingRecord['id'];
                $cols=implode(',',array_map(function($k){return "`$k`";},array_keys($h)));
                $phs=implode(',',array_fill(0,count($h),'?'));
                $db->prepare("INSERT INTO history_physical_examination ($cols) VALUES ($phs)")->execute(array_values($h));
            }
            // Reset history status to pending
            $db->prepare("UPDATE clinical_care_records SET history_status='pending',verification_status='pending' WHERE id=?")->execute([$existingRecord['id']]);
            $db->commit();
            $msg='History & Physical Exam saved and sent for verification.'; $msgType='success';
        } catch(Exception $e){ $db->rollBack(); $msg='Error: '.$e->getMessage(); $msgType='error'; }
        $stmt=$db->prepare("SELECT * FROM history_physical_examination WHERE clinical_care_record_id=? LIMIT 1"); $stmt->execute([$existingRecord['id']]); $existingHistory=$stmt->fetch();
        $stmt=$db->prepare("SELECT * FROM clinical_care_records WHERE id=?"); $stmt->execute([$existingRecord['id']]); $existingRecord=$stmt->fetch();
    }

    elseif($section==='docs' && $existingRecord){
        $docTypeKeys=['mother_baby_booklet','hospital_discharge','valid_id','philhealth_id','barangay_clearance','birth_record','lab_results','prescription'];
        $ud=APP_ROOT.'/uploads/clinical_docs/';
        if(!is_dir($ud))mkdir($ud,0755,true);
        $uploaded=0;
        foreach($docTypeKeys as $typeKey){
            $fieldName='doc_'.$typeKey;
            if(empty($_FILES[$fieldName]['name'][0]))continue;
            foreach($_FILES[$fieldName]['name'] as $i=>$fn){
                if($_FILES[$fieldName]['error'][$i]!==UPLOAD_ERR_OK)continue;
                $ext=strtolower(pathinfo($fn,PATHINFO_EXTENSION));
                if(!in_array($ext,['pdf','jpg','jpeg','png']))continue;
                if($_FILES[$fieldName]['size'][$i]>10*1024*1024)continue;
                $nn='doc_'.bin2hex(random_bytes(8)).'.'.$ext;
                move_uploaded_file($_FILES[$fieldName]['tmp_name'][$i],$ud.$nn);
                $db->prepare("INSERT INTO clinical_care_documents (clinical_care_record_id,document_path,document_type,doc_status) VALUES (?,?,?,'pending')")
                   ->execute([$existingRecord['id'],'clinical_docs/'.$nn,$typeKey]);
                $uploaded++;
            }
        }
        // Reset overall to pending
        $db->prepare("UPDATE clinical_care_records SET verification_status='pending' WHERE id=?")->execute([$existingRecord['id']]);
        $msg=$uploaded>0?"$uploaded document(s) uploaded and sent for verification.":'No new files uploaded.';
        $msgType=$uploaded>0?'success':'warning';
        $stmt=$db->prepare("SELECT * FROM clinical_care_documents WHERE clinical_care_record_id=? ORDER BY document_type,uploaded_at"); $stmt->execute([$existingRecord['id']]); $existingDocs=$stmt->fetchAll();
        $stmt=$db->prepare("SELECT * FROM clinical_care_records WHERE id=?"); $stmt->execute([$existingRecord['id']]); $existingRecord=$stmt->fetch();
    }
}

$activeTab=$_GET['tab']??'admission';
$editSection=$_GET['edit']??'';
renderHead('Mother & Child Information');
?>
<div class="dashboard-layout">
<?php renderSidebar($role,"process1"); ?>
<div class="main-content" id="mainContent">
<?php renderTopBar("Mother & Child Information",$user); ?>
<div class="page-content">
<?php if($msg): ?>
<div class="alert alert-<?php echo $msgType==='success'?'success':($msgType==='warning'?'warning':'error'); ?> mb-3 animate-slideUp">
<span class="alert-icon"><?php echo $msgType==='success'?'&#x2705;':($msgType==='warning'?'&#x26A0;':'&#x274C;'); ?></span>
<div class="alert-body"><div class="alert-text"><?php echo htmlspecialchars($msg); ?></div></div>
</div>
<?php endif; ?>
<?php if($role==='ASW-THCBH'): ?>
<div class="page-header"><h1>All Clinical Care Records</h1></div>
<div class="card animate-slideUp">
<div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Patient</th><th>Case No.</th><th>Status</th><th>Submitted</th><th>Actions</th></tr></thead><tbody>
<?php foreach($allRecords as $rec): ?>
<tr>
<td><div style="font-weight:600"><?php echo htmlspecialchars($rec['first_name'].' '.$rec['last_name']); ?></div><div style="font-size:.78rem;color:var(--text-muted)"><?php echo htmlspecialchars($rec['email']); ?></div></td>
<td style="font-size:.85rem"><?php echo htmlspecialchars($rec['family_case_number']??'--'); ?></td>
<td><?php $vs=$rec['verification_status']; $bc=($vs==='accepted')?'badge-active':(($vs==='rejected')?'badge-rejected':'badge-pending'); echo '<span class="badge '.$bc.'">'.ucfirst($vs).'</span>'; ?></td>
<td style="font-size:.82rem;color:var(--text-muted)"><?php echo date('M d, Y',strtotime($rec['created_at'])); ?></td>
<td><a href="/ParentPal%20Maternal%20System/admin/view_record.php?id=<?php echo $rec['id']; ?>" class="btn btn-primary btn-sm"><i class="fa-solid fa-eye"></i> View</a></td>
</tr>
<?php endforeach; ?>
<?php if(empty($allRecords)): ?><tr><td colspan="5" style="text-align:center;padding:2rem;color:var(--text-muted)">No records yet.</td></tr><?php endif; ?>
</tbody></table></div></div>
<?php else: ?>
<?php
$r=$existingRecord??[];
$hx=$existingHistory??[];
$admStatus=$r['admission_status']??'none';
$histStatus=$r['history_status']??'none';
$overallStatus=$r['verification_status']??'none';

// Auto-detect which tab to open based on rejections
// Priority: rejected sections first, then pending, then admission
$hasRejectedDocs = false;
foreach($existingDocs as $d) { if(($d['doc_status']??'pending')==='rejected') { $hasRejectedDocs=true; break; } }
if($activeTab==='admission' && !isset($_GET['tab'])) {
    if($hasRejectedDocs) $activeTab='docs';
    elseif($histStatus==='rejected') $activeTab='history';
    elseif($admStatus==='rejected') $activeTab='admission';
}
?>
<?php if($overallStatus==='accepted'): ?>
<div class="alert alert-success mb-3"><span class="alert-icon">&#x2705;</span><div class="alert-body"><div class="alert-title">All Verified</div><div class="alert-text">Your information has been fully verified by ASW-THCBH and is now in Patient Records.</div></div></div>
<?php elseif($overallStatus==='rejected'): ?>
<div class="alert alert-error mb-3" id="rejectionBanner" style="position:relative">
<button onclick="document.getElementById('rejectionBanner').style.display='none'" 
    style="position:absolute;top:.75rem;right:.75rem;background:none;border:none;color:var(--danger);cursor:pointer;font-size:1.1rem;line-height:1;padding:.2rem .4rem;border-radius:4px;opacity:.7"
    title="Dismiss">✕</button>
<span class="alert-icon">&#x274C;</span>
<div class="alert-body">
<div class="alert-title">Some Sections Were Rejected</div>
<div class="alert-text" style="margin-bottom:.75rem">Please fix the rejected sections and resubmit. Click the tab with the ❌ badge to see the rejection reason and re-upload or edit.</div>
<div style="display:flex;gap:.5rem;flex-wrap:wrap">
<?php if($admStatus==='rejected'): ?>
<button onclick="switchTab('tab-admission','tabGroup')" class="btn btn-sm" style="background:rgba(255,92,122,.2);color:var(--danger);border:1px solid rgba(255,92,122,.4)">❌ Fix Admission Form</button>
<?php endif; ?>
<?php if($histStatus==='rejected'): ?>
<button onclick="switchTab('tab-history','tabGroup')" class="btn btn-sm" style="background:rgba(255,92,122,.2);color:var(--danger);border:1px solid rgba(255,92,122,.4)">❌ Fix History & Physical Exam</button>
<?php endif; ?>
<?php if($hasRejectedDocs): ?>
<button onclick="switchTab('tab-docs','tabGroup')" class="btn btn-sm" style="background:rgba(255,92,122,.2);color:var(--danger);border:1px solid rgba(255,92,122,.4)">❌ Fix Documents</button>
<?php endif; ?>
</div>
</div>
</div>
<?php elseif($overallStatus==='pending'): ?>
<div class="alert alert-warning mb-3"><span class="alert-icon">&#x23F3;</span><div class="alert-body"><div class="alert-title">Pending Verification</div><div class="alert-text">Your submission is being reviewed by ASW-THCBH. You can still edit and resubmit individual sections.</div></div></div>
<?php endif; ?>

<div class="tabs mb-3" id="tabGroup">
<button class="tab-btn <?php echo ($activeTab==='admission')?'active':''; ?>" data-tab="tab-admission" onclick="switchTab('tab-admission','tabGroup')">
Admission Form
<?php if($admStatus==='rejected'): ?><span class="badge badge-rejected" style="margin-left:.4rem;font-size:.65rem">❌ Rejected</span>
<?php elseif($admStatus==='accepted'): ?><span class="badge badge-active" style="margin-left:.4rem;font-size:.65rem">✅</span><?php endif; ?>
</button>
<button class="tab-btn <?php echo ($activeTab==='history')?'active':''; ?>" data-tab="tab-history" onclick="switchTab('tab-history','tabGroup')">
History &amp; Physical Exam
<?php if($histStatus==='rejected'): ?><span class="badge badge-rejected" style="margin-left:.4rem;font-size:.65rem">❌ Rejected</span>
<?php elseif($histStatus==='accepted'): ?><span class="badge badge-active" style="margin-left:.4rem;font-size:.65rem">✅</span><?php endif; ?>
</button>
<button class="tab-btn <?php echo ($activeTab==='docs')?'active':''; ?>" data-tab="tab-docs" onclick="switchTab('tab-docs','tabGroup')">
Documents
<?php if($hasRejectedDocs): ?><span class="badge badge-rejected" style="margin-left:.4rem;font-size:.65rem">❌ Has Rejections</span><?php endif; ?>
</button>
</div>
<div id="tab-admission" class="tab-content <?php echo ($activeTab==='admission')?'active':''; ?>">
<?php
$admRejection=$r['admission_rejection']??'';
$canEditAdm=($admStatus!=='accepted'||isset($_GET['edit_admission']));
?>
<?php if($admStatus==='accepted'&&!isset($_GET['edit_admission'])): ?>
<div class="alert alert-success mb-3"><span class="alert-icon">&#x2705;</span><div class="alert-body"><div class="alert-title">Admission Form Verified</div><div class="alert-text">This section has been accepted. <a href="?tab=admission&edit_admission=1" style="color:var(--accent)">Click to edit</a> (will reset to pending).</div></div></div>
<?php elseif($admStatus==='rejected'): ?>
<div class="alert alert-error mb-3"><span class="alert-icon">&#x274C;</span><div class="alert-body"><div class="alert-title">Admission Form Rejected</div><div class="alert-text">Reason: <?php echo htmlspecialchars($admRejection); ?></div></div></div>
<?php endif; ?>
<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
<input type="hidden" name="save_section" value="admission">
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem">Patient Information</h3>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Family Case Number</label><input type="text" name="family_case_number" class="form-input" value="<?php echo htmlspecialchars($r['family_case_number']??''); ?>"></div>
<div class="form-group"><label class="form-label">PhilHealth Member</label><select name="philhealth_member" class="form-input"><option value="">Select</option><option value="Yes" <?php echo (($r['philhealth_member']??'')==='Yes')?'selected':''; ?>>Yes</option><option value="No" <?php echo (($r['philhealth_member']??'')==='No')?'selected':''; ?>>No</option></select></div>
<div class="form-group"><label class="form-label">Blood Type</label><select name="blood_type" class="form-input"><option value="">Select</option><?php foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt): ?><option value="<?php echo $bt; ?>" <?php echo (($r['blood_type']??'')===$bt)?'selected':''; ?>><?php echo $bt; ?></option><?php endforeach; ?></select></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Patient Full Name</label><input type="text" name="patient_name" class="form-input" value="<?php echo htmlspecialchars($r['patient_name']??''); ?>" placeholder="Family, First, Middle"></div>
<div class="form-group"><label class="form-label">Sex</label><select name="sex" class="form-input"><option value="">Select</option><option value="Male" <?php echo (($r['sex']??'')==='Male')?'selected':''; ?>>Male</option><option value="Female" <?php echo (($r['sex']??'')==='Female')?'selected':''; ?>>Female</option></select></div>
<div class="form-group"><label class="form-label">Age</label><input type="number" name="age" class="form-input" value="<?php echo htmlspecialchars($r['age']??''); ?>"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Birthday</label><input type="date" name="birthday" class="form-input" value="<?php echo htmlspecialchars($r['birthday']??''); ?>"></div>
<div class="form-group"><label class="form-label">Civil Status</label><select name="civil_status" class="form-input"><option value="">Select</option><?php foreach(['Single','Married','Widowed','Separated'] as $cs): ?><option value="<?php echo $cs; ?>" <?php echo (($r['status']??'')===$cs)?'selected':''; ?>><?php echo $cs; ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label class="form-label">Religion</label><input type="text" name="religion" class="form-input" value="<?php echo htmlspecialchars($r['religion']??''); ?>"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Place of Birth</label><input type="text" name="place_of_birth" class="form-input" value="<?php echo htmlspecialchars($r['place_of_birth']??''); ?>"></div>
<div class="form-group"><label class="form-label">Occupation</label><input type="text" name="occupation" class="form-input" value="<?php echo htmlspecialchars($r['occupation']??''); ?>"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Complete Address</label><textarea name="complete_address" class="form-textarea" rows="2"><?php echo htmlspecialchars($r['complete_address']??''); ?></textarea></div>
<div class="form-group"><label class="form-label">Cell Phone No.</label><input type="tel" name="cellphone" class="form-input" value="<?php echo htmlspecialchars($r['cellphone']??''); ?>"></div>
</div>
</div>
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem">Family Information</h3>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Father Name</label><input type="text" name="father_name" class="form-input" value="<?php echo htmlspecialchars($r['father_name']??''); ?>"></div>
<div class="form-group"><label class="form-label">Mother Maiden Name</label><input type="text" name="mother_maiden_name" class="form-input" value="<?php echo htmlspecialchars($r['mother_maiden_name']??''); ?>"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:1rem">
<div class="form-group"><label class="form-label">Spouse Name</label><input type="text" name="spouse_name" class="form-input" value="<?php echo htmlspecialchars($r['spouse_name']??''); ?>"></div>
<div class="form-group"><label class="form-label">Spouse Age</label><input type="number" name="spouse_age" class="form-input" value="<?php echo htmlspecialchars($r['spouse_age']??''); ?>"></div>
<div class="form-group"><label class="form-label">Spouse Birthday</label><input type="date" name="spouse_birthday" class="form-input" value="<?php echo htmlspecialchars($r['spouse_birthday']??''); ?>"></div>
<div class="form-group"><label class="form-label">Spouse Education</label><input type="text" name="spouse_education" class="form-input" value="<?php echo htmlspecialchars($r['spouse_education']??''); ?>"></div>
</div>
<div class="form-group"><label class="form-label">Spouse Occupation</label><input type="text" name="spouse_occupation" class="form-input" value="<?php echo htmlspecialchars($r['spouse_occupation']??''); ?>"></div>
</div>
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem">Clinical Information</h3>
<div class="form-group"><label class="form-label">Chief Complaints</label><textarea name="chief_complaints" class="form-textarea" rows="2"><?php echo htmlspecialchars($r['chief_complaints']??''); ?></textarea></div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Admitting Diagnosis - Mother</label><textarea name="admitting_diagnosis_mother" class="form-textarea" rows="2"><?php echo htmlspecialchars($r['admitting_diagnosis_mother']??''); ?></textarea></div>
<div class="form-group"><label class="form-label">Admitting Diagnosis - Newborn</label><textarea name="admitting_diagnosis_newborn" class="form-textarea" rows="2"><?php echo htmlspecialchars($r['admitting_diagnosis_newborn']??''); ?></textarea></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Admission Date - Mother</label><input type="datetime-local" name="admission_date_mother" class="form-input" value="<?php echo htmlspecialchars($r['admission_date_mother']??''); ?>"></div>
<div class="form-group"><label class="form-label">Admission Date - Newborn</label><input type="datetime-local" name="admission_date_newborn" class="form-input" value="<?php echo htmlspecialchars($r['admission_date_newborn']??''); ?>"></div>
</div>
<div class="form-group"><label class="form-label">Attendant Midwife</label><input type="text" name="attendant_midwife" class="form-input" value="<?php echo htmlspecialchars($r['attendant_midwife']??''); ?>"></div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Final Diagnosis - Mother</label><textarea name="final_diagnosis_mother" class="form-textarea" rows="2"><?php echo htmlspecialchars($r['final_diagnosis_mother']??''); ?></textarea></div>
<div class="form-group"><label class="form-label">Final Diagnosis - Newborn</label><textarea name="final_diagnosis_newborn" class="form-textarea" rows="2"><?php echo htmlspecialchars($r['final_diagnosis_newborn']??''); ?></textarea></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Result</label><select name="result" class="form-input"><option value="">Select</option><?php foreach(['Improved','Transferred','Dama','Expired','Unimproved','Referred','Abscond','Others'] as $res): ?><option value="<?php echo $res; ?>" <?php echo (($r['result']??'')===$res)?'selected':''; ?>><?php echo $res; ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label class="form-label">Transport Method</label><select name="transport_method" class="form-input"><option value="">Select</option><?php foreach(['Referral notes','Ambulance','Owned Vehicle','Taxi'] as $tm): ?><option value="<?php echo $tm; ?>" <?php echo (($r['transport_method']??'')===$tm)?'selected':''; ?>><?php echo $tm; ?></option><?php endforeach; ?></select></div>
</div>
<div class="form-group"><label class="form-label">Reason for Referral</label><textarea name="reason_for_referral" class="form-textarea" rows="2"><?php echo htmlspecialchars($r['reason_for_referral']??''); ?></textarea></div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Date Left Facility</label><input type="datetime-local" name="date_left_facility" class="form-input" value="<?php echo htmlspecialchars($r['date_left_facility']??''); ?>"></div>
<div class="form-group"><label class="form-label">Date of Discharge</label><input type="datetime-local" name="discharge_date" class="form-input" value="<?php echo htmlspecialchars($r['discharge_date']??''); ?>"></div>
<div class="form-group"><label class="form-label">Discharged By</label><input type="text" name="discharged_by" class="form-input" value="<?php echo htmlspecialchars($r['discharged_by']??''); ?>"></div>
</div>
</div>

<?php
// Fetch existing newborn record for this mother
$nbRecord = null;
if(!empty($existingRecord)){
    $nbStmt = $db->prepare("SELECT * FROM newborns WHERE mother_id=? LIMIT 1");
    $nbStmt->execute([$userId]);
    $nbRecord = $nbStmt->fetch();
}
$nb = $nbRecord ?? [];
?>
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-baby" style="color:var(--accent)"></i> Child / Newborn Information</h3>
<p style="font-size:.82rem;color:var(--text-muted);margin-bottom:1.25rem">Provide basic information about your newborn. This will be used across all health processes.</p>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Baby's First Name</label><input type="text" name="baby_first_name" class="form-input" value="<?php echo htmlspecialchars($nb['first_name']??''); ?>" placeholder="First name"></div>
<div class="form-group"><label class="form-label">Baby's Last Name</label><input type="text" name="baby_last_name" class="form-input" value="<?php echo htmlspecialchars($nb['last_name']??''); ?>" placeholder="Last name"></div>
<div class="form-group"><label class="form-label">Sex</label><select name="baby_sex" class="form-input"><option value="">Select</option><option value="Male" <?php echo (($nb['sex']??'')==='Male')?'selected':''; ?>>Male</option><option value="Female" <?php echo (($nb['sex']??'')==='Female')?'selected':''; ?>>Female</option></select></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">Date of Birth</label><input type="date" name="baby_birthday" class="form-input" value="<?php echo htmlspecialchars($nb['birthday']??''); ?>"></div>
<div class="form-group"><label class="form-label">Blood Type</label><select name="baby_blood_type" class="form-input"><option value="">Select</option><?php foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bt): ?><option value="<?php echo $bt; ?>" <?php echo (($nb['blood_type']??'')===$bt)?'selected':''; ?>><?php echo $bt; ?></option><?php endforeach; ?></select></div>
<div class="form-group"><label class="form-label">Birth Weight (kg)</label><input type="number" step="0.001" name="baby_birth_weight" class="form-input" value="<?php echo htmlspecialchars($nb['birth_weight']??''); ?>" placeholder="e.g. 3.200"></div>
<div class="form-group"><label class="form-label">APGAR Score (1 min)</label><input type="number" min="0" max="10" name="baby_apgar_1min" class="form-input" value="<?php echo htmlspecialchars($nb['apgar_score_1min']??''); ?>" placeholder="0-10"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 3fr;gap:1.25rem">
<div class="form-group"><label class="form-label">APGAR Score (5 min)</label><input type="number" min="0" max="10" name="baby_apgar_5min" class="form-input" value="<?php echo htmlspecialchars($nb['apgar_score_5min']??''); ?>" placeholder="0-10"></div>
<div style="background:rgba(0,212,170,.06);border:1px solid rgba(0,212,170,.2);border-radius:var(--radius-md);padding:.875rem;font-size:.8rem;color:var(--text-muted)">
<strong style="color:var(--accent)">APGAR Score Guide:</strong> 7-10 = Normal &nbsp;|&nbsp; 4-6 = Moderate concern &nbsp;|&nbsp; 0-3 = Immediate attention needed
</div>
</div>
</div>

<div style="display:flex;justify-content:flex-end;gap:1rem;margin-top:1.5rem">
<button type="submit" class="btn btn-primary btn-lg"><i class="fa-solid fa-paper-plane"></i> Save &amp; Submit for Verification</button>
</div>
</form>
</div>
<div id="tab-history" class="tab-content <?php echo ($activeTab==='history')?'active':''; ?>">
<?php $histRejection=$r['history_rejection']??''; ?>
<?php if($histStatus==='accepted'&&!isset($_GET['edit_history'])): ?>
<div class="alert alert-success mb-3"><span class="alert-icon">&#x2705;</span><div class="alert-body"><div class="alert-title">History &amp; Physical Exam Verified</div><div class="alert-text">This section has been accepted. <a href="?tab=history&edit_history=1" style="color:var(--accent)">Click to edit</a> (will reset to pending).</div></div></div>
<?php elseif($histStatus==='rejected'): ?>
<div class="alert alert-error mb-3"><span class="alert-icon">&#x274C;</span><div class="alert-body"><div class="alert-title">History &amp; Physical Exam Rejected</div><div class="alert-text">Reason: <?php echo htmlspecialchars($histRejection); ?></div></div></div>
<?php endif; ?>
<?php if(!$existingRecord): ?>
<div class="alert alert-warning mb-3"><span class="alert-icon">&#x26A0;</span><div class="alert-body"><div class="alert-text">Please complete the Admission Form first before filling in History &amp; Physical Exam.</div></div></div>
<?php else: ?>
<form method="POST">
<input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
<input type="hidden" name="save_section" value="history">
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem">History of Present Condition</h3>
<div class="form-group"><label class="form-label">History Narrative</label><textarea name="history_narrative" class="form-textarea" rows="4" placeholder="Describe the history of present condition..."><?php echo htmlspecialchars($hx['history_narrative']??''); ?></textarea></div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1.25rem">
<div class="form-group"><label class="form-label">LMP</label><input type="date" name="lmp" class="form-input" value="<?php echo htmlspecialchars($hx['lmp']??''); ?>"></div>
<div class="form-group"><label class="form-label">EDC</label><input type="date" name="edc" class="form-input" value="<?php echo htmlspecialchars($hx['edc']??''); ?>"></div>
<div class="form-group"><label class="form-label">AOG</label><input type="text" name="aog" class="form-input" value="<?php echo htmlspecialchars($hx['aog']??''); ?>" placeholder="e.g. 38 weeks"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr 1fr;gap:1rem">
<div class="form-group"><label class="form-label">Gravida (G)</label><input type="number" name="gravida" class="form-input" value="<?php echo htmlspecialchars($hx['gravida']??''); ?>"></div>
<div class="form-group"><label class="form-label">Para (P)</label><input type="number" name="para" class="form-input" value="<?php echo htmlspecialchars($hx['para']??''); ?>"></div>
<div class="form-group"><label class="form-label">Abortus (A)</label><input type="number" name="abortus" class="form-input" value="<?php echo htmlspecialchars($hx['abortus']??''); ?>"></div>
<div class="form-group"><label class="form-label">Weight (kg)</label><input type="number" step="0.1" name="weight" class="form-input" value="<?php echo htmlspecialchars($hx['weight']??''); ?>"></div>
<div class="form-group"><label class="form-label">Temperature (C)</label><input type="number" step="0.1" name="temperature" class="form-input" value="<?php echo htmlspecialchars($hx['temperature']??''); ?>"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:1rem">
<div class="form-group"><label class="form-label">Blood Pressure</label><input type="text" name="bp" class="form-input" value="<?php echo htmlspecialchars($hx['blood_pressure']??''); ?>" placeholder="120/80"></div>
<div class="form-group"><label class="form-label">Fundal Height (cm)</label><input type="number" step="0.1" name="fundal_height" class="form-input" value="<?php echo htmlspecialchars($hx['fundal_height']??''); ?>"></div>
<div class="form-group"><label class="form-label">Fetal Heart Tone</label><input type="text" name="fetal_heart_tone" class="form-input" value="<?php echo htmlspecialchars($hx['fetal_heart_tone']??''); ?>"></div>
<div class="form-group"><label class="form-label">Waist Circumference</label><input type="number" step="0.1" name="waist_circumference" class="form-input" value="<?php echo htmlspecialchars($hx['waist_circumference']??''); ?>"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem">
<div class="form-group"><label class="form-label">Presentation</label><input type="text" name="presentation" class="form-input" value="<?php echo htmlspecialchars($hx['presentation']??''); ?>" placeholder="Cephalic/Breech"></div>
<div class="form-group"><label class="form-label">Discharges</label><input type="text" name="discharges" class="form-input" value="<?php echo htmlspecialchars($hx['discharges']??''); ?>"></div>
<div class="form-group"><label class="form-label">BOW</label><input type="text" name="bow" class="form-input" value="<?php echo htmlspecialchars($hx['bow']??''); ?>" placeholder="Intact/Ruptured"></div>
</div>
<div class="form-group"><label class="form-label">Internal Examination</label><textarea name="internal_examination" class="form-textarea" rows="2"><?php echo htmlspecialchars($hx['internal_examination']??''); ?></textarea></div>
</div>
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem">Physical Examination</h3>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem">
<?php foreach(['skin_exam'=>'Skin','conjunctiva_exam'=>'Conjunctiva','neck_exam'=>'Neck','breast_exam'=>'Breast','abdomen_exam'=>'Abdomen','extremities_exam'=>'Extremities'] as $field=>$label): ?>
<div class="form-group"><label class="form-label"><?php echo $label; ?></label><input type="text" name="<?php echo $field; ?>" class="form-input" value="<?php echo htmlspecialchars($hx[$field]??''); ?>" placeholder="Normal/Abnormal"></div>
<?php endforeach; ?>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:1rem">
<div class="form-group"><label class="form-label">Perineum</label><input type="text" name="perineum" class="form-input" value="<?php echo htmlspecialchars($hx['perineum']??''); ?>"></div>
<div class="form-group"><label class="form-label">Vagina</label><input type="text" name="vagina" class="form-input" value="<?php echo htmlspecialchars($hx['vagina']??''); ?>"></div>
<div class="form-group"><label class="form-label">Cervix Details</label><input type="text" name="cervix_details" class="form-input" value="<?php echo htmlspecialchars($hx['cervix_details']??''); ?>"></div>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem">
<div class="form-group"><label class="form-label">Admitting Diagnosis</label><textarea name="admitting_diagnosis_hist" class="form-textarea" rows="2"><?php echo htmlspecialchars($hx['admitting_diagnosis']??''); ?></textarea></div>
<div class="form-group"><label class="form-label">Attending Physician / Midwife</label><input type="text" name="attending_physician" class="form-input" value="<?php echo htmlspecialchars($hx['attending_physician']??''); ?>"></div>
</div>
</div>
<div style="display:flex;justify-content:flex-end;gap:1rem;margin-top:1.5rem">
<button type="submit" class="btn btn-primary btn-lg"><i class="fa-solid fa-paper-plane"></i> Save &amp; Submit for Verification</button>
</div>
</form>
<?php endif; ?>
</div>
<div id="tab-docs" class="tab-content <?php echo ($activeTab==='docs')?'active':''; ?>">
<?php if(!$existingRecord): ?>
<div class="alert alert-warning mb-3"><span class="alert-icon">&#x26A0;</span><div class="alert-body"><div class="alert-text">Please complete the Admission Form first before uploading documents.</div></div></div>
<?php else: ?>
<?php
$docTypeLabels=['mother_baby_booklet'=>'Mother and Baby Booklet / Prenatal Record','hospital_discharge'=>'Hospital Discharge Papers / Medical Records','valid_id'=>'Valid ID','philhealth_id'=>'PhilHealth ID / MDR','barangay_clearance'=>'Barangay Clearance / Proof of Residence','birth_record'=>"Baby's Birth Record / Immunization Card",'lab_results'=>'Previous Laboratory Results','prescription'=>'Prescription / Medication Records'];
$docIcons=['mother_baby_booklet'=>'&#x1F4D7;','hospital_discharge'=>'&#x1F3E5;','valid_id'=>'&#x1FAAA;','philhealth_id'=>'&#x1F4B3;','barangay_clearance'=>'&#x1F4DC;','birth_record'=>'&#x1F476;','lab_results'=>'&#x1F9EA;','prescription'=>'&#x1F48A;'];
$docsByType=[];
foreach($existingDocs as $doc) $docsByType[$doc['document_type']][]=$doc;
?>
<form method="POST" enctype="multipart/form-data">
<input type="hidden" name="csrf_token" value="<?php echo $csrf; ?>">
<input type="hidden" name="save_section" value="docs">
<div class="card animate-slideUp mb-3">
<h3 style="font-size:1rem;margin-bottom:1.25rem"><i class="fa-solid fa-paperclip" style="color:var(--warning)"></i> Supporting Documents</h3>
<p style="font-size:.85rem;color:var(--text-muted);margin-bottom:1.25rem">Upload required documents. Each section can have multiple files. Accepted formats: PDF, JPG, PNG (max 10MB each).</p>
<div style="display:flex;flex-direction:column;gap:1rem">
<?php foreach($docTypeLabels as $typeKey=>$typeLabel): ?>
<div style="background:rgba(255,255,255,.03);border:1px solid var(--glass-border);border-radius:var(--radius-lg);padding:1.25rem">
<div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.875rem">
<span style="font-size:1.4rem"><?php echo $docIcons[$typeKey]; ?></span>
<div style="flex:1">
<div style="font-weight:600;font-size:.9rem"><?php echo htmlspecialchars($typeLabel); ?></div>
<?php if(!empty($docsByType[$typeKey])): ?>
<div style="font-size:.75rem;color:var(--accent)"><?php echo count($docsByType[$typeKey]); ?> file(s) uploaded</div>
<?php else: ?><div style="font-size:.75rem;color:var(--text-dim)">No files yet</div><?php endif; ?>
</div>
</div>
<?php if(!empty($docsByType[$typeKey])): ?>
<div style="display:flex;flex-direction:column;gap:.5rem;margin-bottom:.75rem">
<?php foreach($docsByType[$typeKey] as $doc):
$dStatus=$doc['doc_status']??'pending';
$dbc=$dStatus==='accepted'?'badge-active':($dStatus==='rejected'?'badge-rejected':'badge-pending');
$borderColor=$dStatus==='rejected'?'rgba(255,92,122,.4)':($dStatus==='accepted'?'rgba(0,212,170,.2)':'rgba(255,255,255,.1)');
$bgColor=$dStatus==='rejected'?'rgba(255,92,122,.06)':($dStatus==='accepted'?'rgba(0,212,170,.05)':'rgba(255,255,255,.03)');
?>
<div style="border:1px solid <?php echo $borderColor; ?>;background:<?php echo $bgColor; ?>;border-radius:var(--radius-md);padding:.75rem">
<div style="display:flex;align-items:center;gap:.75rem">
<i class="fa-solid fa-file" style="color:<?php echo $dStatus==='rejected'?'var(--danger)':($dStatus==='accepted'?'var(--accent)':'var(--text-muted)'); ?>;font-size:.9rem;flex-shrink:0"></i>
<span style="flex:1;font-size:.82rem;font-weight:500"><?php echo htmlspecialchars(basename($doc['document_path'])); ?></span>
<span class="badge <?php echo $dbc; ?>" style="font-size:.7rem"><?php echo ucfirst($dStatus); ?></span>
<a href="/ParentPal%20Maternal%20System/uploads/<?php echo htmlspecialchars($doc['document_path']); ?>" target="_blank" class="btn btn-ghost btn-sm" style="padding:.2rem .6rem;font-size:.75rem"><i class="fa-solid fa-eye"></i></a>
</div>
<?php if($dStatus==='rejected' && !empty($doc['doc_rejection'])): ?>
<div style="margin-top:.5rem;padding:.5rem .75rem;background:rgba(255,92,122,.1);border-radius:var(--radius-sm);font-size:.8rem;color:var(--danger)">
<strong>Rejection Reason:</strong> <?php echo htmlspecialchars($doc['doc_rejection']); ?>
</div>
<div style="margin-top:.5rem;display:flex;align-items:center;gap:.5rem;flex-wrap:wrap">
<span style="font-size:.78rem;color:var(--text-muted)">Upload a replacement using the button below, or remove this file:</span>
<a href="/ParentPal%20Maternal%20System/processes/process1.php?delete_doc=<?php echo $doc['id']; ?>&tab=docs"
   onclick="return confirm('Remove this rejected document?')"
   class="btn btn-sm" style="background:rgba(255,92,122,.15);color:var(--danger);border:1px solid rgba(255,92,122,.3);padding:.25rem .6rem;font-size:.75rem">
   <i class="fa-solid fa-trash"></i> Remove
</a>
</div>
<?php endif; ?>
</div>
<?php endforeach; ?>
</div>
<?php endif; ?>
<label style="display:flex;align-items:center;gap:.5rem;padding:.6rem .875rem;background:rgba(108,99,255,.08);border:1px dashed rgba(108,99,255,.3);border-radius:var(--radius-md);cursor:pointer;font-size:.82rem;color:var(--primary-light)">
<i class="fa-solid fa-upload"></i>
<?php echo empty($docsByType[$typeKey])?'Upload file':'Add / Replace files'; ?>
<input type="file" name="doc_<?php echo $typeKey; ?>[]" multiple accept=".pdf,.jpg,.jpeg,.png" style="display:none">
</label>
</div>
<?php endforeach; ?>
</div>
</div>
<div style="display:flex;justify-content:flex-end;gap:1rem;margin-top:1.5rem">
<button type="submit" class="btn btn-primary btn-lg"><i class="fa-solid fa-upload"></i> Upload &amp; Submit for Verification</button>
</div>
</form>
<?php endif; ?>
</div>

<?php endif; ?>
</div></div></div>
<?php renderFooterScripts(); ?>
