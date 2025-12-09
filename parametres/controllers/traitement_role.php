<?php
// parametres/controllers/traitement_role.php
// API JSON: list | get | create | update | delete (suppression seulement si aucun user lié)

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once '../../php/socoexim_db.php'; // $link (mysqli) 

function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}

if(!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if($_SERVER['REQUEST_METHOD']!=='POST') out(false,'Méthode invalide.');
$action = $_POST['action'] ?? '';

$userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
if ($userId <= 0) out(false,'Session expirée. Veuillez vous reconnecter.');

/* ===== LIST ===== */
if($action==='list'){
  $q=trim((string)($_POST['q']??''));

  $sql="SELECT r.id, r.name,
               DATE_FORMAT(r.created_at,'%Y-%m-%d %H:%i:%s') AS created_at,
               COUNT(u.id) AS nb_users
        FROM roles r
        LEFT JOIN users u ON u.role_id = r.id
        WHERE (?='' OR r.name LIKE ?)
        GROUP BY r.id, r.name, r.created_at
        ORDER BY r.created_at DESC
        LIMIT 600";

  $rows=[];
  if($st=mysqli_prepare($link,$sql)){
    $like='%'.$q.'%';
    mysqli_stmt_bind_param($st,'ss',$q,$like);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    while($r=mysqli_fetch_assoc($res)){
      $rows[]=[
        'id'=>(int)$r['id'],
        'name'=>(string)$r['name'],
        'created_at'=>(string)$r['created_at'],
        'nb_users'=>(int)$r['nb_users'],
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL (list).');
}

/* ===== GET ===== */
if($action==='get'){
  $id=(int)($_POST['id']??0);
  if($id<=0) out(false,'ID invalide.');

  if($st=mysqli_prepare($link,"SELECT id, name FROM roles WHERE id=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $r=mysqli_stmt_get_result($st);
    $row=$r?mysqli_fetch_assoc($r):null;
    mysqli_stmt_close($st);
    if(!$row) out(false,'Introuvable.');
    out(true,'OK',['row'=>$row]);
  }
  out(false,'Erreur SQL (get).');
}

/* ===== CREATE ===== */
if($action==='create'){
  $name = trim($_POST['name']??'');
  if($name==='') out(false,'Le nom du rôle est requis.');

  // Unicité
  if($st=mysqli_prepare($link,"SELECT id FROM roles WHERE name=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'s',$name);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    $exists = ($res && $res->num_rows>0);
    mysqli_stmt_close($st);
    if($exists) out(false,'Ce rôle existe déjà.');
  }

  $sql = "INSERT INTO roles (name, created_at, updated_at) VALUES (?, NOW(), NOW())";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'s',$name);
    $ok=mysqli_stmt_execute($st);
    if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    $id=mysqli_insert_id($link); mysqli_stmt_close($st);
    out(true,'Rôle créé.',['role_id'=>(int)$id]);
  }
  out(false,'Erreur SQL (create).');
}

/* ===== UPDATE ===== */
if($action==='update'){
  $id   = (int)($_POST['id']??0);
  $name = trim($_POST['name']??'');
  if($id<=0 || $name==='') out(false,'Champs requis manquants (update).');

  // Unicité (autre que lui-même)
  if($st=mysqli_prepare($link,"SELECT id FROM roles WHERE name=? AND id<>? LIMIT 1")){
    mysqli_stmt_bind_param($st,'si',$name,$id);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    $exists = ($res && $res->num_rows>0);
    mysqli_stmt_close($st);
    if($exists) out(false,'Un autre rôle porte déjà ce nom.');
  }

  $sql="UPDATE roles SET name=?, updated_at=NOW() WHERE id=? LIMIT 1";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'si',$name,$id);
    $ok=mysqli_stmt_execute($st);
    if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    mysqli_stmt_close($st);
    out(true,'Rôle mis à jour.',['role_id'=>$id]);
  }
  out(false,'Erreur SQL (update).');
}

/* ===== DELETE (seulement si aucun user lié) ===== */   
if($action==='delete'){   
  $id=(int)($_POST['id']??0);  
  if($id<=0) out(false,'ID invalide.');  

  // Suppression atomique protégée par contrainte "pas d'utilisateurs liés"
  $sql="DELETE r FROM roles r
        WHERE r.id=? AND NOT EXISTS(SELECT 1 FROM users u WHERE u.role_id=r.id LIMIT 1)";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $aff=mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
    if($aff>0) out(true,'Rôle supprimé.',['id'=>$id]);
    out(false,"Impossible de supprimer : rôle lié à des utilisateurs ou introuvable.");
  }
  out(false,'Erreur SQL (delete).');
}

out(false,'Action inconnue.');
