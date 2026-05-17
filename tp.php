<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
requireRole(['Mother','Newborn','ASW-THCBH']);
$db=getDB(); $userId=$_SESSION['user_id']; $role=$_SESSION['role']; $csrf=generateCSRF(); $msg=''; $msgType='';
$stmt=$db->prepare("SELECT * FROM users WHERE id=?"); $stmt->execute([$userId]); $user=$stmt->fetch();
$existingRecord=null; $existingHistory=null; $existingDocs=[];

function loadRecord($db,$userId,&$existingRecord,&$existingHistory,&$existingDocs){
    $stmt=$db->prepare("SELECT * FROM clinical_care_records WHERE mother_id=? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$userId]); $existingRecord=$stmt->fetch();
    if($existingRecord){
        $stmt=$db->prepare("SELECT * FROM history_physical_examination WHERE clinical_care_record_id=? LIMIT 1");
        $stmt->execute([$existingRecord['id']]); $existingHistory=$stmt->fetch();
        $stmt=$db->prepare("SELECT * FROM clinical_care_documents WHERE clinical_care_record_id=? ORDER BY document_type,uploaded_at ASC");
        $stmt->execute([$existingRecord['id']]); $existingDocs=$stmt->fetchAll();
    }
}

if(in_array($role,['Mother','Newborn'])){
    loadRecord($db,$userId,$existingRecord,$existingHistory,$existingDocs);
}

$allRecords=[];
if($role==='ASW-THCBH'){
    $stmt=$db->prepare("SELECT ccr.*,u.first_name,u.last_name,u.email FROM clinical_care_records ccr LEFT JOIN users u ON ccr.mother_id=u.id ORDER BY ccr.created_at DESC");
    $stmt->execute(); $allRecords=$stmt->fetchAll();
}

// ── Handle POST ───────────────────────────────────────────────────────────────
if($_SERVER['REQUEST_METHOD']==='POST' && in_array($role,['Mother','Newborn']) && validateCSRF($_POST['csrf_token']??'')){
    $section = sanitize($_POST['section']??'admission');
?>