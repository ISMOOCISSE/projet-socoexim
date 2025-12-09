<?php
// departements/controllers/traitement_departement.php
// JSON API CRUD pour la table `departements` (id, name, description, ...)

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once '../../php/socoexim_db.php'; // $link (mysqli)

function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}
if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false,'Méthode invalide.');

$action = $_POST['action'] ?? 'list'; 

// ---- LIST
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));
  $rows = [];
  if ($q === '') {
    $sql = "SELECT id, COALESCE(NULLIF(name,''), CONCAT('Département #',id)) AS name, COALESCE(description,'') AS description
            FROM departements ORDER BY name ASC LIMIT 1000";
    if ($rs = mysqli_query($link,$sql)) {
      while($r = $rs->fetch_assoc()) $rows[] = $r;
    }
  } else {
    $like = '%'.$q.'%';
    if ($st = mysqli_prepare($link, "SELECT id, COALESCE(NULLIF(name,''), CONCAT('Département #',id)) AS name, COALESCE(description,'') AS description
                                     FROM departements
                                     WHERE name LIKE ? OR description LIKE ?
                                     ORDER BY name ASC LIMIT 1000")) {
      mysqli_stmt_bind_param($st,'ss',$like,$like);
      mysqli_stmt_execute($st);
      $rs = mysqli_stmt_get_result($st);
      while($rs && ($r=$rs->fetch_assoc())) $rows[]=$r;
      mysqli_stmt_close($st);
    }
  }
  out(true,'OK',['rows'=>$rows]);
}

// ---- GET
if ($action === 'get') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID manquant.');
  $row = null;
  if ($st = mysqli_prepare($link,"SELECT id, COALESCE(name,'') AS name, COALESCE(description,'') AS description FROM departements WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    $row = $rs ? $rs->fetch_assoc() : null;
    mysqli_stmt_close($st);
  }
  if (!$row) out(false,'Introuvable.');
  out(true,'OK',['row'=>$row]);
}

// ---- CREATE
if ($action === 'create') {
  $name = trim((string)($_POST['name'] ?? ''));
  $description = trim((string)($_POST['description'] ?? ''));
  if ($name==='') out(false,'Le nom est requis.');

  // Unicité (souple)
  if ($st = mysqli_prepare($link,"SELECT id FROM departements WHERE LOWER(TRIM(name))=LOWER(TRIM(?)) LIMIT 1")){
    mysqli_stmt_bind_param($st,'s',$name);
    mysqli_stmt_execute($st);
    $rs=mysqli_stmt_get_result($st);
    if($rs && $rs->fetch_row()){ mysqli_stmt_close($st); out(false,'Un département avec ce nom existe déjà.'); }
    mysqli_stmt_close($st);
  }

  if ($st = mysqli_prepare($link, "INSERT INTO departements (name, description) VALUES (?, ?)")) {
    mysqli_stmt_bind_param($st,'ss',$name,$description);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL : '.$err); }
    $id = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Créé.',['id'=>$id]);
  }
  out(false,'Erreur SQL.');
}

// ---- UPDATE
if ($action === 'update') {
  $id = (int)($_POST['id'] ?? 0);
  $name = trim((string)($_POST['name'] ?? ''));
  $description = trim((string)($_POST['description'] ?? ''));
  if ($id<=0) out(false,'ID manquant.');
  if ($name==='') out(false,'Le nom est requis.');

  // Unicité (exclure courant)
  if ($st = mysqli_prepare($link,"SELECT id FROM departements WHERE LOWER(TRIM(name))=LOWER(TRIM(?)) AND id<>? LIMIT 1")){
    mysqli_stmt_bind_param($st,'si',$name,$id);
    mysqli_stmt_execute($st);
    $rs=mysqli_stmt_get_result($st);
    if($rs && $rs->fetch_row()){ mysqli_stmt_close($st); out(false,'Un autre département porte déjà ce nom.'); }
    mysqli_stmt_close($st);
  }

  if ($st = mysqli_prepare($link, "UPDATE departements SET name=?, description=? WHERE id=?")) {
    mysqli_stmt_bind_param($st,'ssi',$name,$description,$id);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL : '.$err); }
    mysqli_stmt_close($st);
    out(true,'Mis à jour.',['id'=>$id]);
  }
  out(false,'Erreur SQL.');
}

// ---- DELETE (avec remise à 0 dans users_info.departement_id)
if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) out(false,'ID manquant.');

  // 1) Vérifier s’il reste des utilisateurs déployés dans ce département
  $nb = 0;
  if ($st = mysqli_prepare($link,"SELECT COUNT(*) FROM departements_deploiement WHERE departements_id = ?")) {
    mysqli_stmt_bind_param($st,'i',$id); 
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st,$nb);
    mysqli_stmt_fetch($st);
    mysqli_stmt_close($st);
  }

  if ($nb > 0) {
    out(false,
      "Impossible de supprimer ce département : $nb utilisateur(s) y sont encore déployé(s). ".
      "Retirez d’abord toutes les affectations."
    );
  }

  // 2) Suppression du département (plus de users_info)
  if ($st = mysqli_prepare($link,"DELETE FROM departements WHERE id=?")) {
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);

    if (mysqli_stmt_affected_rows($st) < 1) {
      mysqli_stmt_close($st);
      out(false,'Erreur suppression : introuvable ou déjà supprimé.');
    }

    mysqli_stmt_close($st);
    out(true,'Supprimé.',['id'=>$id]);
  }

  out(false,'Erreur SQL lors de la suppression.');
}


out(false,'Action inconnue.');
