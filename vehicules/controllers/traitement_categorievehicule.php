<?php
// vehicules/controllers/traitement_categorievehicule.php
// JSON API CRUD pour `vehicule_categorie` + mise à 0 de vehicule.categori_id lors de la suppression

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

/* LIST */
if ($action === 'list'){
  $q = trim((string)($_POST['q'] ?? ''));
  $rows = [];
  if ($q === '') {
    $sql = "SELECT id, COALESCE(NULLIF(name,''), CONCAT('Catégorie #',id)) AS name, COALESCE(description,'') AS description
            FROM vehicule_categorie ORDER BY name ASC LIMIT 1000";
    if ($rs = mysqli_query($link,$sql)) {
      while($r=$rs->fetch_assoc()) $rows[]=$r;
    }
  } else {
    $like='%'.$q.'%';
    if ($st = mysqli_prepare($link,"SELECT id, COALESCE(NULLIF(name,''), CONCAT('Catégorie #',id)) AS name, COALESCE(description,'') AS description
                                    FROM vehicule_categorie
                                    WHERE name LIKE ? OR description LIKE ?
                                    ORDER BY name ASC LIMIT 1000")) {
      mysqli_stmt_bind_param($st,'ss',$like,$like);
      mysqli_stmt_execute($st);
      $rs=mysqli_stmt_get_result($st);
      while($rs && ($r=$rs->fetch_assoc())) $rows[]=$r;
      mysqli_stmt_close($st);
    }
  }
  out(true,'OK',['rows'=>$rows]);
}

/* GET */
if ($action === 'get'){
  $id=(int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID manquant.');
  $row=null;
  if ($st=mysqli_prepare($link,"SELECT id, COALESCE(name,'') AS name, COALESCE(description,'') AS description FROM vehicule_categorie WHERE id=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $rs=mysqli_stmt_get_result($st);
    $row=$rs?$rs->fetch_assoc():null;
    mysqli_stmt_close($st);
  }
  if(!$row) out(false,'Introuvable.');
  out(true,'OK',['row'=>$row]);
}

/* CREATE */
if ($action === 'create'){
  $name = trim((string)($_POST['name'] ?? ''));
  $desc = trim((string)($_POST['description'] ?? ''));
  if ($name==='') out(false,'Le nom est requis.');
  // unicité
  if ($st=mysqli_prepare($link,"SELECT id FROM vehicule_categorie WHERE LOWER(TRIM(name))=LOWER(TRIM(?)) LIMIT 1")){
    mysqli_stmt_bind_param($st,'s',$name);
    mysqli_stmt_execute($st);
    $rs=mysqli_stmt_get_result($st);
    if($rs && $rs->fetch_row()){ mysqli_stmt_close($st); out(false,'Une catégorie avec ce nom existe déjà.'); }
    mysqli_stmt_close($st);
  }
  if ($st=mysqli_prepare($link,"INSERT INTO vehicule_categorie (name, description) VALUES (?, NULLIF(?,''))")){
    mysqli_stmt_bind_param($st,'ss',$name,$desc);
    $ok=mysqli_stmt_execute($st);
    if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL : '.$err); }
    $id=mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Créée.',['id'=>$id]);
  }
  out(false,'Erreur SQL.');
}

/* UPDATE */
if ($action === 'update'){
  $id   = (int)($_POST['id'] ?? 0);
  $name = trim((string)($_POST['name'] ?? ''));
  $desc = trim((string)($_POST['description'] ?? ''));
  if ($id<=0) out(false,'ID manquant.');
  if ($name==='') out(false,'Le nom est requis.');
  // unicité hors courant
  if ($st=mysqli_prepare($link,"SELECT id FROM vehicule_categorie WHERE LOWER(TRIM(name))=LOWER(TRIM(?)) AND id<>? LIMIT 1")){
    mysqli_stmt_bind_param($st,'si',$name,$id);
    mysqli_stmt_execute($st);
    $rs=mysqli_stmt_get_result($st);
    if($rs && $rs->fetch_row()){ mysqli_stmt_close($st); out(false,'Une autre catégorie porte déjà ce nom.'); }
    mysqli_stmt_close($st);
  }
  if ($st=mysqli_prepare($link,"UPDATE vehicule_categorie SET name=?, description=NULLIF(?,''), update_at=CURRENT_TIMESTAMP WHERE id=?")){
    mysqli_stmt_bind_param($st,'ssi',$name,$desc,$id);
    $ok=mysqli_stmt_execute($st);
    if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL : '.$err); }
    mysqli_stmt_close($st);
    out(true,'Mise à jour.',['id'=>$id]);
  }
  out(false,'Erreur SQL.');
}

/* DELETE (avec remise à 0 des véhicules liés) */
if ($action === 'delete'){
  $id=(int)($_POST['id'] ?? 0);
  if ($id<=0) out(false,'ID manquant.');
  mysqli_begin_transaction($link);
  try{
    // 1) détacher les véhicules rattachés à cette catégorie
    $updated=0;
    if ($st=mysqli_prepare($link,"UPDATE vehicule SET categori_id=0 WHERE categori_id=?")){
      mysqli_stmt_bind_param($st,'i',$id);
      mysqli_stmt_execute($st);
      $updated = mysqli_stmt_affected_rows($st);
      mysqli_stmt_close($st);
    }
    // 2) supprimer la catégorie
    if ($st=mysqli_prepare($link,"DELETE FROM vehicule_categorie WHERE id=?")){
      mysqli_stmt_bind_param($st,'i',$id);
      mysqli_stmt_execute($st);
      if (mysqli_stmt_affected_rows($st) < 1){ $err='Introuvable ou déjà supprimée.'; mysqli_stmt_close($st); throw new Exception($err); }
      mysqli_stmt_close($st);
    }
    mysqli_commit($link);
    out(true,'Supprimée.',['id'=>$id,'updated_vehicules'=>(int)$updated]);
  }catch(Throwable $e){
    mysqli_rollback($link);
    out(false,'Erreur suppression : '.$e->getMessage());
  }
}

out(false,'Action inconnue.');
