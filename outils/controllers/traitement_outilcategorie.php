<?php
// outils/controllers/traitement_outilcategorie.php
// Actions: list | get | create | update | delete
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

$action = $_POST['action'] ?? 'list';

/* ===== LIST ===== */
if ($action === 'list'){
  $q = trim((string)($_POST['q'] ?? ''));
  $sql = "SELECT id, name, description
          FROM outils_categories
          WHERE (?='' OR name LIKE ? OR description LIKE ?)
          ORDER BY create_at DESC, id DESC
          LIMIT 800";
  if ($st = mysqli_prepare($link,$sql)){
    $like = '%'.$q.'%';
    mysqli_stmt_bind_param($st,'sss',$q,$like,$like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    $rows=[];
    while($r = mysqli_fetch_assoc($res)){
      $rows[] = [
        'id' => (int)$r['id'],
        'name' => (string)$r['name'],
        'description' => (string)($r['description'] ?? '')
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL (list).');
}

/* ===== GET ===== */
if ($action === 'get'){
  $id=(int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID invalide.');
  if ($st=mysqli_prepare($link,"SELECT id,name,description FROM outils_categories WHERE id=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    $row=$res?mysqli_fetch_assoc($res):null;
    mysqli_stmt_close($st);
    if(!$row) out(false,'Introuvable.');
    out(true,'OK',['row'=>[
      'id'=>(int)$row['id'],
      'name'=>(string)$row['name'],
      'description'=>(string)($row['description'] ?? '')
    ]]);
  }
  out(false,'Erreur SQL (get).');
}

/* ===== CREATE ===== */
if ($action === 'create'){
  $name = trim((string)($_POST['name'] ?? ''));
  $desc = trim((string)($_POST['description'] ?? ''));
  if ($name === '') out(false,'Le nom est requis.');
  $sql = "INSERT INTO outils_categories (name, description, create_at, update_at)
          VALUES (?, NULLIF(?,''), CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)";
  if ($st = mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'ss',$name,$desc);
    $ok = mysqli_stmt_execute($st);
    if (!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    $id = mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Catégorie créée.',['id'=>$id]);
  }
  out(false,'Erreur SQL (create).');
}

/* ===== UPDATE ===== */
if ($action === 'update'){
  $id   = (int)($_POST['id'] ?? 0);
  $name = trim((string)($_POST['name'] ?? ''));
  $desc = trim((string)($_POST['description'] ?? ''));
  if ($id<=0 || $name==='') out(false,'Paramètres invalides.');
  $sql="UPDATE outils_categories
        SET name=?, description=NULLIF(?,''), update_at=CURRENT_TIMESTAMP
        WHERE id=? LIMIT 1";
  if ($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'ssi',$name,$desc,$id);
    $ok=mysqli_stmt_execute($st);
    if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    mysqli_stmt_close($st);
    out(true,'Catégorie mise à jour.',['id'=>$id]);
  }
  out(false,'Erreur SQL (update).');
}

/* ===== DELETE ===== */
/* Détacher d’abord les outils (categorie_id=0), puis supprimer la catégorie */
if ($action === 'delete'){
  $id=(int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID invalide.');

  // 1) Détacher
  $detached = 0;
  if ($st = mysqli_prepare($link, "UPDATE outils SET categorie_id=0 WHERE categorie_id=?")){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $detached = max(0, mysqli_stmt_affected_rows($st));
    mysqli_stmt_close($st);
  }

  // 2) Supprimer
  if ($st = mysqli_prepare($link, "DELETE FROM outils_categories WHERE id=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $aff = mysqli_stmt_affected_rows($st);
    mysqli_stmt_close($st);
    if ($aff>0) out(true,'Supprimé.',['id'=>$id,'detached'=>$detached]);
    out(false,'Catégorie introuvable ou déjà supprimée.');
  }
  out(false,'Erreur SQL (delete).');
}

out(false,'Action inconnue.');
