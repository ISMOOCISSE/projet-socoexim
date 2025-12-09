<?php
// vehicules/controllers/02_enregistrer_vehicule.php
// API JSON : catégories & véhicules (liste catégories + compteur, véhicules d'une catégorie,
// véhicules sans catégorie, ajout/retrait de catégorie)

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once '../../php/socoexim_db.php'; // $link (mysqli)

function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}

if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false,'Méthode invalide.');

$action = $_POST['action'] ?? ''; 

/* ===== CATEGORIES : liste + compteur ===== */
if ($action === 'cats') {
  $q = trim((string)($_POST['q'] ?? ''));

  $sql = "
    SELECT c.id, c.name, c.description, COUNT(v.id) AS nb
    FROM vehicule_categorie c
    LEFT JOIN vehicule v ON v.categori_id = c.id
    WHERE (?='' OR c.name LIKE ? OR c.description LIKE ?)
    GROUP BY c.id, c.name, c.description
    ORDER BY c.id DESC
    LIMIT 800
  ";

  $rows=[];
  if ($st = mysqli_prepare($link, $sql)) {
    $like='%'.$q.'%';
    mysqli_stmt_bind_param($st,'sss', $q, $like, $like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) {
      $rows[] = [
        'id'   => (int)$r['id'],
        'name' => (string)$r['name'],
        'description' => (string)($r['description'] ?? ''),
        'nb'   => (int)$r['nb'],
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL.');
}

/* ===== LISTE VEHICULES D'UNE CATEGORIE ===== */
if ($action === 'tools') {
  $cat_id = (int)($_POST['cat_id'] ?? 0);
  $q = trim((string)($_POST['q'] ?? ''));
  if ($cat_id <= 0) out(false,'Catégorie invalide.');

  // Nom de catégorie
  $catName = '';
  if ($st = mysqli_prepare($link, "SELECT name FROM vehicule_categorie WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st, 'i', $cat_id);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    if ($rs && $rs->num_rows) { $row = mysqli_fetch_assoc($rs); $catName = (string)$row['name']; }
    mysqli_stmt_close($st);
  }

  $sql = "
    SELECT id, nom, matricule, renouveler_assurance, users_id, create_at
    FROM vehicule
    WHERE categori_id = ?
      AND (?='' OR nom LIKE ? OR matricule LIKE ? OR renouveler_assurance LIKE ?)
    ORDER BY nom ASC
    LIMIT 2000
  ";

  $rows=[];
  if ($st = mysqli_prepare($link, $sql)) {
    $like='%'.$q.'%';
    mysqli_stmt_bind_param($st,'issss', $cat_id, $q, $like, $like, $like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) {
      $rows[] = [
        'id'    => (int)$r['id'],
        'nom'   => (string)$r['nom'],
        'matricule' => (string)($r['matricule'] ?? ''),
        'renouveler_assurance' => (string)($r['renouveler_assurance'] ?? ''),
        'users_id' => (int)($r['users_id'] ?? 0),
        'create_at' => (string)($r['create_at'] ?? ''),
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows, 'category_name'=>$catName]);
  }
  out(false,'Erreur SQL.');
}

/* ===== VEHICULES SANS CATEGORIE ===== */
if ($action === 'uncat') {
  $q = trim((string)($_POST['q'] ?? ''));

  $sql = "
    SELECT id, nom, matricule, renouveler_assurance, users_id
    FROM vehicule
    WHERE (categori_id IS NULL OR categori_id=0)
      AND (?='' OR nom LIKE ? OR matricule LIKE ? OR renouveler_assurance LIKE ?)
    ORDER BY nom ASC
    LIMIT 2000
  ";

  $rows=[];
  if ($st = mysqli_prepare($link, $sql)) {
    $like='%'.$q.'%';
    mysqli_stmt_bind_param($st,'ssss', $q, $like, $like, $like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while ($r = mysqli_fetch_assoc($res)) {
      $rows[] = [
        'id'    => (int)$r['id'],
        'nom'   => (string)$r['nom'],
        'matricule' => (string)($r['matricule'] ?? ''),
        'renouveler_assurance' => (string)($r['renouveler_assurance'] ?? ''),
        'users_id' => (int)($r['users_id'] ?? 0),
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL.');
}

/* ===== AJOUT A UNE CATEGORIE ===== */
if ($action === 'add_to_cat') {
  $id = (int)($_POST['id'] ?? 0);
  $cat_id = (int)($_POST['cat_id'] ?? 0);
  if ($id<=0 || $cat_id<=0) out(false,'Paramètres invalides.');

  if ($st = mysqli_prepare($link, "UPDATE vehicule SET categori_id=? WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'ii', $cat_id, $id);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    mysqli_stmt_close($st);
    out(true,'Affecté.');
  }
  out(false,'Erreur SQL.');
}

/* ===== RETRAIT DE CATEGORIE ===== */
if ($action === 'remove_from_cat') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'Paramètres invalides.');

  if ($st = mysqli_prepare($link, "UPDATE vehicule SET categori_id=NULL WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i', $id);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    mysqli_stmt_close($st);
    out(true,'Retiré.');
  }
  out(false,'Erreur SQL.');
}

out(false,'Action inconnue.');
