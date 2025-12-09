<?php
// vehicules/controllers/traitement_vehicule.php
// JSON API CRUD pour la table `vehicule`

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
$session_user_id = (int)($_SESSION['user_id'] ?? ($_SESSION['id'] ?? 0));
if ($session_user_id <= 0) out(false,'Utilisateur non authentifié.'); 

// ---------- LIST
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));
  $rows = [];
  $sql = "SELECT v.id,
                 v.categori_id,
                 v.nom,
                 v.matricule,
                 v.renouveler_assurance,
                 v.stock,
                 v.users_id,
                 v.create_at,
                 COALESCE(vc.name,'') AS cat_name
          FROM vehicule v
          LEFT JOIN vehicule_categorie vc ON vc.id = v.categori_id
          WHERE (?='' OR v.nom LIKE ? OR v.matricule LIKE ? OR vc.name LIKE ?)
          ORDER BY v.create_at DESC, v.id DESC
          LIMIT 1000";
  if ($st = mysqli_prepare($link,$sql)) {
    $like = '%'.$q.'%';
    mysqli_stmt_bind_param($st,'ssss',$q,$like,$like,$like);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    while ($rs && ($r=$rs->fetch_assoc())) $rows[] = $r;
    mysqli_stmt_close($st);
  }
  out(true,'OK',['rows'=>$rows]);
}


// ---------- GET
if ($action === 'get') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID manquant.');
  $row = null;
  $sql = "SELECT v.id,
                 v.categori_id,
                 v.nom,
                 v.matricule,
                 v.renouveler_assurance,
                 v.stock,
                 COALESCE(vc.name,'') AS cat_name
          FROM vehicule v
          LEFT JOIN vehicule_categorie vc ON vc.id=v.categori_id
          WHERE v.id=? LIMIT 1";
  if ($st = mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    $row = $rs ? $rs->fetch_assoc() : null;
    mysqli_stmt_close($st);
  }
  if (!$row) out(false,'Introuvable.');
  out(true,'OK',['row'=>$row]);
}


// ---------- CREATE
if ($action === 'create') {
  $categori_id = (int)($_POST['categori_id'] ?? 0);
  $nom         = trim((string)($_POST['nom'] ?? ''));
  $matricule   = trim((string)($_POST['matricule'] ?? ''));
  $renouv      = trim((string)($_POST['renouveler_assurance'] ?? ''));
  $stock       = max(0, (int)($_POST['stock'] ?? 0)); // stock >= 0

  if ($categori_id<=0 || $nom==='' || $renouv==='') {
    out(false,'Champs requis manquants (nom, catégorie, renouvellement assurance).');
  }

  $sql = "INSERT INTO vehicule (categori_id, nom, matricule, renouveler_assurance, stock, users_id, create_at)
          VALUES (?, ?, NULLIF(?,''), ?, ?, ?, CURRENT_TIMESTAMP)";
  if ($st = mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'isssii',$categori_id,$nom,$matricule,$renouv,$stock,$session_user_id);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) {
      $err=mysqli_error($link);
      mysqli_stmt_close($st);
      out(false,'Erreur SQL : '.$err);
    }
    $id = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Véhicule créé.',['id'=>$id]);
  }
  out(false,'Erreur SQL.');
}

// ---------- UPDATE
if ($action === 'update') {
  $id          = (int)($_POST['id'] ?? 0);
  $categori_id = (int)($_POST['categori_id'] ?? 0);
  $nom         = trim((string)($_POST['nom'] ?? ''));
  $matricule   = trim((string)($_POST['matricule'] ?? ''));
  $renouv      = trim((string)($_POST['renouveler_assurance'] ?? ''));
  $stock       = max(0, (int)($_POST['stock'] ?? 0));

  if ($id<=0) out(false,'ID manquant.');
  if ($categori_id<=0 || $nom==='' || $renouv==='') out(false,'Champs requis manquants.');

  $sql = "UPDATE vehicule
          SET categori_id=?,
              nom=?,
              matricule=NULLIF(?,''), 
              renouveler_assurance=?,
              stock=?
          WHERE id=?";
  if ($st = mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'isssii',$categori_id,$nom,$matricule,$renouv,$stock,$id);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) {
      $err=mysqli_error($link);
      mysqli_stmt_close($st);
      out(false,'Erreur SQL : '.$err);
    }
    mysqli_stmt_close($st);
    out(true,'Mis à jour.',['id'=>$id]);
  }
  out(false,'Erreur SQL.');
}


// ---------- DELETE
if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID manquant.');
  if ($st = mysqli_prepare($link,"DELETE FROM vehicule WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$id);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL : '.$err); }
    mysqli_stmt_close($st);
    out(true,'Supprimé.',['id'=>$id]);
  }
  out(false,'Erreur SQL.');
}

out(false,'Action inconnue.');
