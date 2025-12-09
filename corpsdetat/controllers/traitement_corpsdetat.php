<?php
// corpsdetat/controllers/traitement_corpsdetat.php
// Actions : list | get | create | update | delete (table: corpsdeta)
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');
ini_set('display_errors','0');

require_once '../../php/socoexim_db.php'; // $link (mysqli) 

function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}
if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD']!=='POST') out(false,'Méthode invalide.');
$action = $_POST['action'] ?? '';

/* ===== LIST ===== */
if($action==='list'){
  $q = trim((string)($_POST['q'] ?? ''));
  $sql = "SELECT c.id,
                 c.name,
                 c.description,
                 c.users_id,
                 c.update_at,
                 c.create_at,
                 u.nom,
                 u.prenom,
                 u.email
          FROM corpsdeta c
          LEFT JOIN users u ON u.id = c.users_id
          WHERE (?='' OR c.name LIKE ? OR c.description LIKE ?)
          ORDER BY c.create_at DESC, c.id DESC
          LIMIT 1000";
  if($st=mysqli_prepare($link,$sql)){
    $like='%'.$q.'%';
    mysqli_stmt_bind_param($st,'sss',$q,$like,$like);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    $rows=[];
    while($res && ($r=mysqli_fetch_assoc($res))){
      $label = '';
      $np = trim(($r['nom'] ?? '').' '.($r['prenom'] ?? ''));
      if($np!=='') $label = $np;
      if($label==='') $label = (string)($r['email'] ?? '');

      $rows[]=[
        'id'        => (int)$r['id'],
        'name'      => (string)$r['name'],
        'description'=> (string)($r['description'] ?? ''),
        'users_id'  => (int)($r['users_id'] ?? 0),
        'created_by'=> $label,
        'update_at' => (string)($r['update_at'] ?? ''),
        'create_at' => (string)($r['create_at'] ?? '')
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL (list).');
}

/* ===== GET ===== */
if($action==='get'){
  $id=(int)($_POST['id'] ?? 0);
  if($id<=0) out(false,'ID invalide.');
  $sql="SELECT c.id,
               c.name,
               c.description,
               c.users_id,
               c.update_at,
               c.create_at,
               u.nom,
               u.prenom,
               u.email
        FROM corpsdeta c
        LEFT JOIN users u ON u.id = c.users_id
        WHERE c.id=? LIMIT 1";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    $row=$res?mysqli_fetch_assoc($res):null;
    mysqli_stmt_close($st);
    if(!$row) out(false,'Introuvable.');

    $label = '';
    $np = trim(($row['nom'] ?? '').' '.($row['prenom'] ?? ''));
    if($np!=='') $label = $np;
    if($label==='') $label = (string)($row['email'] ?? '');

    $rowOut = [
      'id'         => (int)$row['id'],
      'name'       => (string)$row['name'],
      'description'=> (string)($row['description'] ?? ''),
      'users_id'   => (int)($row['users_id'] ?? 0),
      'created_by' => $label,
      'update_at'  => (string)($row['update_at'] ?? ''),
      'create_at'  => (string)($row['create_at'] ?? '')
    ];
    out(true,'OK',['row'=>$rowOut]);
  }
  out(false,'Erreur SQL (get).');
}

/* ===== CREATE ===== */
if($action==='create'){
  $name = trim((string)($_POST['name'] ?? ''));
  $description = trim((string)($_POST['description'] ?? ''));
  $users_id = isset($_POST['users_id']) ? (int)$_POST['users_id'] : (int)($_SESSION['user_id'] ?? 0);

  if($name==='') out(false,'Le nom est requis.');
  if($users_id<=0) out(false,'Utilisateur non authentifié.');

  $sql="INSERT INTO corpsdeta (name, description, users_id) VALUES (?, ?, ?)";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'ssi',$name,$description,$users_id);
    $ok=mysqli_stmt_execute($st);
    if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    $newId=mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Corps d’état enregistré.',['id'=>$newId]);
  }
  out(false,'Erreur SQL (create).');
}

/* ===== UPDATE ===== */
if($action==='update'){
  $id=(int)($_POST['id'] ?? 0);
  $name = trim((string)($_POST['name'] ?? ''));
  $description = trim((string)($_POST['description'] ?? ''));
  if($id<=0 || $name==='') out(false,'Champs requis manquants.'); 

  $sql="UPDATE corpsdeta 
        SET name=?, 
            description=NULLIF(?, ''), 
            update_at=CURRENT_TIMESTAMP
        WHERE id=? LIMIT 1";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'ssi',$name,$description,$id);
    $ok=mysqli_stmt_execute($st);
    if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    mysqli_stmt_close($st);
    out(true,'Corps d’état mis à jour.',['id'=>$id]);
  }
  out(false,'Erreur SQL (update).');
}

/* ===== DELETE ===== */
if($action==='delete'){
  $id=(int)($_POST['id'] ?? 0);
  if($id<=0) out(false,'ID invalide.');

  // Vérifier usage côté prestataires
  $nb=0;
  if($st=mysqli_prepare($link,"SELECT COUNT(*) FROM prestataire WHERE corpsdeta_id=?")){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st,$nb);
    mysqli_stmt_fetch($st);
    mysqli_stmt_close($st);
  }
  if($nb>0){
    out(false,"Impossible de supprimer : ce corps d’état est lié à {$nb} prestataire(s). Supprimez/modifiez ces liens d’abord.");
  }

  $sql="DELETE FROM corpsdeta WHERE id=? LIMIT 1";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $aff=mysqli_stmt_affected_rows($st);
    $err=mysqli_error($link);
    mysqli_stmt_close($st);
    if($aff>0) out(true,'Corps d’état supprimé.',['id'=>$id]);
    if($err) out(false,'Suppression impossible: '.$err);
    out(false,'Introuvable ou déjà supprimé.');
  }
  out(false,'Erreur SQL (delete).');
}

out(false,'Action inconnue.');
