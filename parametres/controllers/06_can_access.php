<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../../php/socoexim_db.php'; // $link (mysqli)
function out($ok,$msg,$extra=[]){ echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra),JSON_UNESCAPED_UNICODE); exit; }

if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$section = isset($_POST['section']) ? (string)$_POST['section'] : '';
if ($user_id<=0 || $section==='') out(false,'Paramètres manquants.');

// role de l'utilisateur
$role_id = 0;
if ($st = mysqli_prepare($link,"SELECT role_id FROM users WHERE id=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'i',$user_id);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    if ($rs && ($row=mysqli_fetch_assoc($rs))) $role_id = (int)$row['role_id'];
    mysqli_stmt_close($st);
}
if ($role_id<=0) out(true,'Aucun rôle.', ['allowed'=>0]);

$allowed = 0;
if ($st = mysqli_prepare($link,"SELECT 1 FROM role_sections WHERE role_id=? AND section_code=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'is',$role_id,$section);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    $allowed = ($rs && $rs->num_rows>0) ? 1 : 0;
    mysqli_stmt_close($st);
}
out(true,'OK',['allowed'=>$allowed]);
