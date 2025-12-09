<?php
// outils/controllers/traitement_outils.php
// JSON API CRUD pour la table `outils`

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

/* ---------- LIST */
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));
  $rows = [];
  $sql = "SELECT o.id, o.categorie_id, o.name, o.etat, o.stock, o.description, o.created_at, o.updated_at,
                 COALESCE(c.name,'') AS cat_name
          FROM outils o
          LEFT JOIN outils_categories c ON c.id = o.categorie_id
          WHERE (?='' OR o.name LIKE ? OR o.etat LIKE ? OR o.description LIKE ? OR c.name LIKE ?)
          ORDER BY o.created_at DESC, o.id DESC
          LIMIT 1000";
  if ($st = mysqli_prepare($link,$sql)) {
    $like = '%'.$q.'%';
    mysqli_stmt_bind_param($st,'sssss',$q,$like,$like,$like,$like);
    mysqli_stmt_execute($st);
    $rs = mysqli_stmt_get_result($st);
    while ($rs && ($r=$rs->fetch_assoc())) $rows[] = $r;
    mysqli_stmt_close($st);
  }
  out(true,'OK',['rows'=>$rows]);
}

/* ---------- GET */
if ($action === 'get') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID manquant.');
  $row = null;
  $sql = "SELECT o.id, o.categorie_id, o.name, o.etat, o.stock, o.description,
                 COALESCE(c.name,'') AS cat_name
          FROM outils o
          LEFT JOIN outils_categories c ON c.id=o.categorie_id
          WHERE o.id=? LIMIT 1";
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

/* ---------- CREATE */
if ($action === 'create') {
  $categorie_id = (int)($_POST['categorie_id'] ?? 0);
  $name = trim((string)($_POST['name'] ?? ''));
  $etat = trim((string)($_POST['etat'] ?? 'Defectieux'));
  $stock = (int)($_POST['stock'] ?? 0);
  $desc = trim((string)($_POST['description'] ?? ''));

  // Sécuriser la valeur de l'énum
  if ($etat !== 'Fonctionne' && $etat !== 'Defectieux') $etat = 'Defectieux';

  if ($categorie_id<=0 || $name==='') out(false,'Champs requis manquants (nom, catégorie).');

  $sql = "INSERT INTO outils (categorie_id, name, etat, stock, description, created_at, updated_at)
          VALUES (?, ?, ?, ?, NULLIF(?,''), CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
  if ($st = mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'issis',$categorie_id,$name,$etat,$stock,$desc);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL : '.$err); }
    $id = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Outil créé.',['id'=>$id]);
  }
  out(false,'Erreur SQL.');
}

/* ---------- UPDATE */
if ($action === 'update') {
  $id = (int)($_POST['id'] ?? 0);
  $categorie_id = (int)($_POST['categorie_id'] ?? 0);
  $name = trim((string)($_POST['name'] ?? ''));
  $etat = trim((string)($_POST['etat'] ?? 'Defectieux'));
  $stock = (int)($_POST['stock'] ?? 0);
  $desc = trim((string)($_POST['description'] ?? ''));

  if ($etat !== 'Fonctionne' && $etat !== 'Defectieux') $etat = 'Defectieux';
  if ($id<=0) out(false,'ID manquant.');
  if ($categorie_id<=0 || $name==='') out(false,'Champs requis manquants.');

  $sql = "UPDATE outils
          SET categorie_id=?, name=?, etat=?, stock=?, description=NULLIF(?,''), updated_at=CURRENT_TIMESTAMP
          WHERE id=? LIMIT 1";
  if ($st = mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'issisi',$categorie_id,$name,$etat,$stock,$desc,$id);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL : '.$err); }
    mysqli_stmt_close($st);
    out(true,'Mis à jour.',['id'=>$id]);
  }
  out(false,'Erreur SQL.');
}

/* ---------- DELETE */
if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID manquant.');
  if ($st = mysqli_prepare($link,"DELETE FROM outils WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$id);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL : '.$err); }
    mysqli_stmt_close($st);
    out(true,'Supprimé.',['id'=>$id]);
  }
  out(false,'Erreur SQL.');
}

out(false,'Action inconnue.');
