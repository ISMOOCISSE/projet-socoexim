<?php
// prestataires/controllers/traitement_prestatairetache.php
// Gestion des tâches liées aux contrats des prestataires
// Actions : list | get | create | update | delete

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', '0');

require_once '../../php/socoexim_db.php'; // $link (mysqli)

function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}

if(!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if($_SERVER['REQUEST_METHOD']!=='POST') out(false,'Méthode invalide.');
$action = $_POST['action'] ?? 'list';

/**
 * Helper pour nom complet d'un user
 */
function user_label($row){
  $np = trim(($row['nom'] ?? '').' '.($row['prenom'] ?? ''));
  if($np!=='') return $np;
  return (string)($row['email'] ?? '');
}

/* ================= LIST (tâches d'un contrat) ================= */
if($action==='list'){
  $contrat_id = (int)($_POST['prestataires_contrat_id'] ?? 0);
  $q = trim((string)($_POST['q'] ?? ''));

  if($contrat_id<=0) out(false,'Contrat requis.');

  $sql = "SELECT t.id,
                 t.prestataires_contrat_id,
                 t.designation,
                 t.description,
                 t.montant,
                 t.users_id,
                 t.update_at,
                 t.create_at,
                 u.nom,
                 u.prenom,
                 u.email
          FROM prestataires_tache t
          LEFT JOIN users u ON u.id = t.users_id
          WHERE t.prestataires_contrat_id = ?
            AND (?='' OR t.designation LIKE ? OR t.description LIKE ?)
          ORDER BY t.update_at DESC, t.id DESC
          LIMIT 1000";

  if($st = mysqli_prepare($link,$sql)){
    $like = '%'.$q.'%';
    mysqli_stmt_bind_param($st,'isss',$contrat_id,$q,$like,$like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows=[];
    while($res && ($r=mysqli_fetch_assoc($res))){
      $rows[] = [
        'id'                     => (int)$r['id'],
        'prestataires_contrat_id'=> (int)$r['prestataires_contrat_id'],
        'designation'            => (string)($r['designation'] ?? ''),
        'description'            => (string)($r['description'] ?? ''),
        'montant'                => (int)($r['montant'] ?? 0),
        'users_id'               => (int)($r['users_id'] ?? 0),
        'created_by'             => user_label($r),
        'update_at'              => (string)($r['update_at'] ?? ''),
        'create_at'              => (string)($r['create_at'] ?? ''),
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL (list).');
}

/* ================= GET ================= */
if($action==='get'){
  $id = (int)($_POST['id'] ?? 0);
  if($id<=0) out(false,'ID invalide.');

  $sql = "SELECT t.*,
                 u.nom,
                 u.prenom,
                 u.email
          FROM prestataires_tache t
          LEFT JOIN users u ON u.id = t.users_id
          WHERE t.id = ?
          LIMIT 1";
  if($st = mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $row = $res ? mysqli_fetch_assoc($res) : null;
    mysqli_stmt_close($st);
    if(!$row) out(false,'Introuvable.');

    $rowOut = [
      'id'                     => (int)$row['id'],
      'prestataires_contrat_id'=> (int)$row['prestataires_contrat_id'],
      'designation'            => (string)($row['designation'] ?? ''),
      'description'            => (string)($row['description'] ?? ''),
      'montant'                => (int)($row['montant'] ?? 0),
      'users_id'               => (int)($row['users_id'] ?? 0),
      'created_by'             => user_label($row),
      'update_at'              => (string)($row['update_at'] ?? ''),
      'create_at'              => (string)($row['create_at'] ?? ''),
    ];
    out(true,'OK',['row'=>$rowOut]);
  }
  out(false,'Erreur SQL (get).');
}

/* ================= CREATE ================= */
if($action==='create'){
  $contrat_id  = (int)($_POST['prestataires_contrat_id'] ?? 0);
  $designation = trim((string)($_POST['designation'] ?? ''));
  $description = trim((string)($_POST['description'] ?? ''));
  $montant     = (int)($_POST['montant'] ?? 0);
  $users_id    = isset($_POST['users_id']) ? (int)$_POST['users_id'] : (int)($_SESSION['user_id'] ?? 0);

  if($contrat_id<=0)        out(false,'Contrat requis.');
  if($designation==='')     out(false,'La désignation est requise.');
  if($users_id<=0)          out(false,'Utilisateur non authentifié.');

  $sql = "INSERT INTO prestataires_tache
            (prestataires_contrat_id, designation, description, montant, users_id)
          VALUES ( ?, ?, NULLIF(?,''), ?, ? )";

  if($st = mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'issii',$contrat_id,$designation,$description,$montant,$users_id);
    $ok = mysqli_stmt_execute($st);
    if(!$ok){
      $err = mysqli_error($link);
      mysqli_stmt_close($st);
      out(false,'Erreur SQL: '.$err);
    }
    $newId = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Tâche enregistrée.',['id'=>$newId]);
  }
  out(false,'Erreur SQL (create).');
}

/* ================= UPDATE ================= */
if($action==='update'){
  $id          = (int)($_POST['id'] ?? 0);
  $contrat_id  = (int)($_POST['prestataires_contrat_id'] ?? 0);
  $designation = trim((string)($_POST['designation'] ?? ''));
  $description = trim((string)($_POST['description'] ?? ''));
  $montant     = (int)($_POST['montant'] ?? 0);

  if($id<=0 || $contrat_id<=0 || $designation==='') out(false,'Champs requis manquants.');

  $sql = "UPDATE prestataires_tache
          SET prestataires_contrat_id = ?,
              designation = ?,
              description = NULLIF(?, ''),
              montant = ?,
              update_at = CURRENT_TIMESTAMP
          WHERE id = ?
          LIMIT 1";

  if($st = mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'issii',$contrat_id,$designation,$description,$montant,$id);
    $ok = mysqli_stmt_execute($st);
    if(!$ok){
      $err = mysqli_error($link);
      mysqli_stmt_close($st);
      out(false,'Erreur SQL: '.$err);
    }
    mysqli_stmt_close($st);
    out(true,'Tâche mise à jour.',['id'=>$id]);
  }
  out(false,'Erreur SQL (update).');
}

/* ================= DELETE ================= */
if($action==='delete'){
  $id = (int)($_POST['id'] ?? 0);
  if($id<=0) out(false,'ID invalide.');

  $sql="DELETE FROM prestataires_tache WHERE id=? LIMIT 1";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $aff=mysqli_stmt_affected_rows($st);
    $err=mysqli_error($link);
    mysqli_stmt_close($st);
    if($aff>0) out(true,'Tâche supprimée.',['id'=>$id]);
    if($err) out(false,'Suppression impossible: '.$err);
    out(false,'Introuvable ou déjà supprimée.');
  }
  out(false,'Erreur SQL (delete).');
}

out(false,'Action inconnue.');
