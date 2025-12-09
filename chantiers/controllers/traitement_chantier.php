<?php
// chantiers/controllers/traitement_chantier.php
// API JSON pour chantiers : list / get / create / update / delete

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once '../../php/socoexim_db.php'; // $link (mysqli)

function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}

if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD']!=='POST') out(false,'Méthode invalide.');

$action = $_POST['action'] ?? '';
$SESSION_USER_ID = (int)($_SESSION['user_id'] ?? 0);

/* ===== LIST ===== */
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));

  $sql = "SELECT 
            c.id,
            c.name,
            c.description,
            c.statut,
            c.users_id,
            c.updated_at,
            CONCAT_WS(' ', u.nom, u.prenom) AS user_name
          FROM chantiers c
          LEFT JOIN users u ON u.id = c.users_id
          WHERE (?='' OR c.name LIKE ? OR c.description LIKE ?)
          ORDER BY c.created_at DESC
          LIMIT 1000";

  if ($st = mysqli_prepare($link,$sql)) {
    $like='%'.$q.'%';
    mysqli_stmt_bind_param($st,'sss',$q,$like,$like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows=[];
    while ($r = mysqli_fetch_assoc($res)) {
      $rows[] = [
        'id'          => (int)$r['id'],
        'name'        => (string)$r['name'],
        'description' => (string)($r['description'] ?? ''),
        'statut'      => (string)$r['statut'],
        'users_id'    => isset($r['users_id']) ? (int)$r['users_id'] : 0,
        'user_name'   => (string)($r['user_name'] ?? ''), // <<< NOM + PRENOM
        'updated_at'  => (string)($r['updated_at'] ?? ''),
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL.');
}


/* ===== GET ONE ===== */
if ($action === 'get') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID invalide.');

  $sql = "SELECT 
            c.id,
            c.name,
            c.description,
            c.statut,
            c.users_id,
            c.updated_at,
            CONCAT_WS(' ', u.nom, u.prenom) AS user_name
          FROM chantiers c
          LEFT JOIN users u ON u.id = c.users_id
          WHERE c.id=? 
          LIMIT 1";

  if ($st = mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if (!$res || $res->num_rows===0){ mysqli_stmt_close($st); out(false,'Chantier introuvable.'); }
    $r = mysqli_fetch_assoc($res);
    mysqli_stmt_close($st);
    out(true,'OK',['row'=>[
      'id'          => (int)$r['id'],
      'name'        => (string)$r['name'],
      'description' => (string)($r['description'] ?? ''),
      'statut'      => (string)$r['statut'],
      'users_id'    => isset($r['users_id']) ? (int)$r['users_id'] : 0,
      'user_name'   => (string)($r['user_name'] ?? ''), // <<< NOM + PRENOM
      'updated_at'  => (string)($r['updated_at'] ?? ''),
    ]]);
  }
  out(false,'Erreur SQL.');
}


/* ===== CREATE ===== */
if ($action === 'create') {
  $name  = trim($_POST['name'] ?? '');
  $stat  = trim($_POST['statut'] ?? 'cours');
  $desc  = trim($_POST['description'] ?? '');
  // users_id : on prend d'abord le champ du formulaire, sinon la session
  $userId = (int)($_POST['users_id'] ?? 0);
  if ($userId <= 0 && $SESSION_USER_ID > 0) {
    $userId = $SESSION_USER_ID;
  }

  if ($name==='')   out(false,'Le nom du chantier est requis.');
  if ($userId<=0)   out(false,"Utilisateur inconnu (users_id manquant).");

  $sql = "INSERT INTO chantiers (name, description, statut, users_id, created_at, updated_at)
          VALUES (?, NULLIF(?,''), ?, ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
  if ($st = mysqli_prepare($link,$sql)) {
    // ordre exact des placeholders: name (s), description (s), statut (s), users_id (i)
    mysqli_stmt_bind_param($st,'sssi',$name,$desc,$stat,$userId);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    $id = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Chantier créé.',['chantier_id'=>$id,'users_id'=>$userId]);
  }
  out(false,'Erreur SQL.');
}

/* ===== UPDATE ===== */
if ($action === 'update') {
  $id    = (int)($_POST['id'] ?? 0);
  $name  = trim($_POST['name'] ?? '');
  $stat  = trim($_POST['statut'] ?? 'cours');
  $desc  = trim($_POST['description'] ?? '');

  if ($id<=0 || $name==='') out(false,'Paramètres invalides.');

  // Lors d'un update, on met à jour aussi le nouvel utilisateur qui a modifié
  $userId = $SESSION_USER_ID;
  if ($userId <= 0) out(false,"Utilisateur inconnu (session).");

  $sql = "UPDATE chantiers
          SET name=?,
              description = NULLIF(?, ''),
              statut = ?,
              users_id = ?,          -- nouvel utilisateur qui a enregistré
              updated_at = CURRENT_TIMESTAMP
          WHERE id=? LIMIT 1";

  if ($st = mysqli_prepare($link,$sql)) {
    // ordre: name (s), description (s), statut (s), users_id (i), id (i)
    mysqli_stmt_bind_param($st,'sssii',$name,$desc,$stat,$userId,$id);
    mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
    if ($aff>=0) out(true,'Chantier mis à jour.',['id'=>$id,'name'=>$name,'users_id'=>$userId]);
    out(false,'Aucune modification.');
  }
  out(false,'Erreur SQL.');
}

/* ===== DELETE (autorisé uniquement si statut = terminer) ===== */
if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID invalide.');
  if ($st = mysqli_prepare($link,"DELETE FROM chantiers WHERE id=? AND statut='terminer' LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
    if ($aff===1) out(true,'Chantier supprimé.',['id'=>$id]);
    out(false,"Suppression refusée : le chantier n'est pas 'Terminé'.");
  }
  out(false,'Erreur SQL.');
}

out(false,'Action inconnue.');
