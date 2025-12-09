<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../../php/socoexim_db.php'; // $link (mysqli)
function out($ok,$msg,$extra=[]){ echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra),JSON_UNESCAPED_UNICODE); exit; }

if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
$role_id = isset($_POST['role_id']) ? (int)$_POST['role_id'] : 0;
if ($role_id<=0) out(false,'Paramètre manquant.');

$codes = [];
// La table attendue: role_sections(role_id INT, section_code VARCHAR(64))
// Si ton nom de colonne est différent, adapte "section_code" ci-dessous.
$sql = "SELECT section_code FROM role_sections WHERE role_id=?";
if ($st = mysqli_prepare($link, $sql)) {
    mysqli_stmt_bind_param($st,'i',$role_id);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    while ($rs && ($row = mysqli_fetch_assoc($rs))) $codes[] = (string)$row['section_code'];
    mysqli_stmt_close($st);
}
out(true,'OK',['codes'=>$codes]);
