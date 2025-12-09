<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../../php/socoexim_db.php'; // $link (mysqli)
function out($ok,$msg,$extra=[]){ echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra),JSON_UNESCAPED_UNICODE); exit; }

if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
$role_id = isset($_POST['role_id']) ? (int)$_POST['role_id'] : 0;
$codes   = isset($_POST['codes']) ? (array)$_POST['codes'] : [];
if ($role_id<=0) out(false,'Paramètre manquant (role_id).');

// 1) purge
if ($st = mysqli_prepare($link,"DELETE FROM role_sections WHERE role_id=?")) {
    mysqli_stmt_bind_param($st,'i',$role_id);
    mysqli_stmt_execute($st);
    mysqli_stmt_close($st);
}

// 2) insert
if (!empty($codes)){
    $sql = "INSERT INTO role_sections(role_id, section_code) VALUES(?, ?)";
    if ($st = mysqli_prepare($link,$sql)){
        foreach ($codes as $c){
            $code = substr(trim((string)$c),0,64);
            if ($code==='') continue;
            mysqli_stmt_bind_param($st,'is',$role_id,$code);
            mysqli_stmt_execute($st);
        }
        mysqli_stmt_close($st);
    }
}

out(true,'Assignation mise à jour.');
