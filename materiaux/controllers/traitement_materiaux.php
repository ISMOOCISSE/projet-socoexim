<?php
// materiaux/controllers/traitement_materiaux.php
// API JSON pour matériaux : list / get / create / update / delete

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

/* ===== LIST ===== */
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));
  $sql = "SELECT m.id, m.name, m.categorie_id, m.unite, m.description, m.stock,
                 c.name AS categorie
          FROM materiaux m
          LEFT JOIN materiaux_categories c ON c.id = m.categorie_id
          WHERE (?='' OR m.name LIKE ? OR m.unite LIKE ? OR c.name LIKE ?)
          ORDER BY m.name ASC
          LIMIT 1000";
  if ($st = mysqli_prepare($link,$sql)) {
    $like='%'.$q.'%';
    mysqli_stmt_bind_param($st,'ssss',$q,$like,$like,$like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows=[];
    while ($r = mysqli_fetch_assoc($res)) {
      $rows[] = [
        'id'           => (int)$r['id'],
        'name'         => (string)$r['name'],
        'categorie_id' => isset($r['categorie_id']) ? (int)$r['categorie_id'] : 0,
        'categorie'    => (string)($r['categorie'] ?? ''),
        'unite'        => (string)($r['unite'] ?? ''),
        'description'  => (string)($r['description'] ?? ''),
        'stock'        => (int)$r['stock'],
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
  if ($st = mysqli_prepare($link,"SELECT id, name, categorie_id, unite, description, stock FROM materiaux WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if (!$res || $res->num_rows===0){ mysqli_stmt_close($st); out(false,'Matériel introuvable.'); }
    $r = mysqli_fetch_assoc($res);
    mysqli_stmt_close($st);
    out(true,'OK',['row'=>[
      'id'=>(int)$r['id'],
      'name'=>(string)$r['name'],
      'categorie_id'=> isset($r['categorie_id']) ? (int)$r['categorie_id'] : 0,
      'unite'=>(string)($r['unite'] ?? ''),
      'description'=>(string)($r['description'] ?? ''),
      'stock'=>(int)$r['stock'],
    ]]);
  }
  out(false,'Erreur SQL.');
}

/* ===== CREATE ===== */
if ($action === 'create') {
  $name  = trim($_POST['name'] ?? '');
  $catId = (int)($_POST['categorie_id'] ?? 0);
  $unite = trim($_POST['unite'] ?? '');
  $desc  = trim($_POST['description'] ?? '');
  $stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
  if ($stock < 0) $stock = 0;
  if ($name==='') out(false,'Le nom du matériel est requis.');

  $sql = "INSERT INTO materiaux (name, categorie_id, unite, description, stock, created_at, updated_at)
          VALUES (?, ?, ?, NULLIF(?,''), ?, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
  if ($st = mysqli_prepare($link,$sql)) {
    //            name(s), cat(i), unite(s), desc(s), stock(i)
    mysqli_stmt_bind_param($st,'sissi',$name,$catId,$unite,$desc,$stock);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    $id = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Matériel créé.',['id'=>$id]);
  }
  out(false,'Erreur SQL.');
}

/* ===== UPDATE ===== */
if ($action === 'update') {
  $id    = (int)($_POST['id'] ?? 0);
  $name  = trim($_POST['name'] ?? '');
  $catId = (int)($_POST['categorie_id'] ?? 0);
  $unite = trim($_POST['unite'] ?? '');
  $desc  = trim($_POST['description'] ?? '');
  $stock = isset($_POST['stock']) ? (int)$_POST['stock'] : 0;
  if ($stock < 0) $stock = 0;

  if ($id<=0 || $name==='') out(false,'Paramètres invalides.');

  $sql = "UPDATE materiaux
          SET name=?, categorie_id=?, unite=?, description=NULLIF(?,''), stock=?, updated_at=CURRENT_TIMESTAMP
          WHERE id=? LIMIT 1";
  if ($st = mysqli_prepare($link,$sql)) {
    //            name(s), cat(i), unite(s), desc(s), stock(i), id(i)
    mysqli_stmt_bind_param($st,'sissii',$name,$catId,$unite,$desc,$stock,$id);
    mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
    if ($aff>=0) out(true,'Matériel mis à jour.',['id'=>$id,'name'=>$name]);
    out(false,'Aucune modification.');
  }
  out(false,'Erreur SQL.');
}

/* ===== DELETE ===== */
if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID invalide.');
  if ($st = mysqli_prepare($link,"DELETE FROM materiaux WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
    if ($aff===1) out(true,'Matériel supprimé.',['id'=>$id]);
    out(false,'Matériel introuvable ou déjà supprimé.');
  }
  out(false,'Erreur SQL.');
}

out(false,'Action inconnue.');
