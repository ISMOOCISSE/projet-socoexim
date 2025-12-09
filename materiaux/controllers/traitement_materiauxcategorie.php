<?php
// materiaux/controllers/traitement_materiauxcategorie.php
// API JSON pour catégories de matériaux : list / get / create / update / delete

if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once '../../php/socoexim_db.php'; // fournit $link (mysqli)

function out($ok,$msg,$extra=[]){
  echo json_encode(array_merge(['status'=>$ok?'success':'error','message'=>$msg],$extra), JSON_UNESCAPED_UNICODE);
  exit;
}

if (!isset($link) || mysqli_connect_errno()) out(false,'Base de données indisponible.');
if ($_SERVER['REQUEST_METHOD']!=='POST') out(false,'Méthode invalide.');

$action = $_POST['action'] ?? '';

/* ===== LIST (+ compteur de matériaux) ===== */
if ($action === 'list') {
  $q = trim((string)($_POST['q'] ?? ''));
  $sql = "SELECT c.id, c.name, c.description, c.created_at, c.updated_at,
                 COUNT(m.id) AS cnt
          FROM materiaux_categories c
          LEFT JOIN materiaux m ON m.categorie_id = c.id
          WHERE (?='' OR c.name LIKE ? OR c.description LIKE ?)
          GROUP BY c.id, c.name, c.description, c.created_at, c.updated_at
          ORDER BY c.name ASC
          LIMIT 800";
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
        'created_at'  => (string)$r['created_at'],
        'updated_at'  => (string)$r['updated_at'],
        'count'       => (int)$r['cnt'],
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
  if ($st = mysqli_prepare($link,"SELECT id, name, description FROM materiaux_categories WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    if (!$res || $res->num_rows===0){ mysqli_stmt_close($st); out(false,'Catégorie introuvable.'); }
    $r = mysqli_fetch_assoc($res);
    mysqli_stmt_close($st);
    out(true,'OK',['row'=>[
      'id'=>(int)$r['id'],
      'name'=>(string)$r['name'],
      'description'=>(string)($r['description'] ?? ''),
    ]]);
  }
  out(false,'Erreur SQL.');
}

/* ===== CREATE ===== */
if ($action === 'create') {
  $name = trim($_POST['name'] ?? '');
  $desc = trim($_POST['description'] ?? '');
  if ($name==='') out(false,'Le nom est requis.');

  $sql = "INSERT INTO materiaux_categories (name, description, created_at, updated_at)
          VALUES (?, NULLIF(?,''), CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
  if ($st = mysqli_prepare($link,$sql)) {
    mysqli_stmt_bind_param($st,'ss',$name,$desc);
    $ok = mysqli_stmt_execute($st);
    if (!$ok) { $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    $id = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Catégorie créée.',['id'=>$id]);
  }
  out(false,'Erreur SQL.');
}

/* ===== UPDATE ===== */
if ($action === 'update') {
  $id   = (int)($_POST['id'] ?? 0);
  $name = trim($_POST['name'] ?? '');
  $desc = trim($_POST['description'] ?? '');
  if ($id<=0 || $name==='') out(false,'Paramètres invalides.');

  if ($st = mysqli_prepare($link,"UPDATE materiaux_categories SET name=?, description=NULLIF(?,''), updated_at=CURRENT_TIMESTAMP WHERE id=? LIMIT 1")) {
    mysqli_stmt_bind_param($st,'ssi',$name,$desc,$id);
    mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
    if ($aff>=0) out(true,'Catégorie mise à jour.',['id'=>$id,'name'=>$name]);
    out(false,'Aucune modification.');
  }
  out(false,'Erreur SQL.');
}

/* ===== DELETE (détacher les matériaux -> categorie_id=0, puis supprimer) ===== */
if ($action === 'delete') {
  $id = (int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID invalide.');

  mysqli_begin_transaction($link);
  try {
    // 1) Détacher tous les matériaux liés
    if ($st = mysqli_prepare($link, "UPDATE materiaux SET categorie_id=0 WHERE categorie_id=?")) {
      mysqli_stmt_bind_param($st,'i',$id);
      mysqli_stmt_execute($st);
      mysqli_stmt_close($st);
    } else { throw new Exception('Erreur SQL (detach)'); }

    // 2) Supprimer la catégorie
    if ($st = mysqli_prepare($link, "DELETE FROM materiaux_categories WHERE id=? LIMIT 1")) {
      mysqli_stmt_bind_param($st,'i',$id);
      mysqli_stmt_execute($st);
      $aff = mysqli_stmt_affected_rows($st);
      mysqli_stmt_close($st);
      if ($aff !== 1) throw new Exception('Catégorie introuvable ou déjà supprimée.');
    } else { throw new Exception('Erreur SQL (delete)'); }

    mysqli_commit($link);
    out(true,'Catégorie supprimée.',['id'=>$id]);
  } catch (Throwable $e) {
    mysqli_rollback($link);
    out(false,'Suppression impossible : '.$e->getMessage());
  }
}

out(false,'Action inconnue.');
