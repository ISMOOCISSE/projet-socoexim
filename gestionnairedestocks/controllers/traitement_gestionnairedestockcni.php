<?php
// gestionnairedestocks/controllers/traitement_gestionnairedestockcni.php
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
$action = $_POST['action'] ?? 'create';  
 
function year_now(){ return (int)date('Y'); }

/* Normalise "raccourci_fichier" en tableau PHP (même logique que contrats, même sécurité) */
function files_decode($s){
  $s = trim((string)($s ?? ''));
  if($s==='') return [];
  $arr = json_decode($s, true);
  if (json_last_error() === JSON_ERROR_NONE && is_array($arr)) return array_values(array_filter($arr));
  return [$s];
}
function files_encode(array $arr){
  $arr = array_values(array_filter(array_unique($arr)));
  return json_encode($arr, JSON_UNESCAPED_SLASHES);
}


 
/* ===== Upload (1 fichier) vers /gestionnairedestocks_cni ===== */
function handle_uploads(&$err, $gestionnairedestocks_id, $matricule): array {
  $err=''; $out=[];
  if(empty($_FILES['files']) || !isset($_FILES['files']['name'])) return $out;

  // On ne prend que le premier fichier
  $name = is_array($_FILES['files']['name']) ? $_FILES['files']['name'][0] : $_FILES['files']['name'];
  $tmp  = is_array($_FILES['files']['tmp_name']) ? $_FILES['files']['tmp_name'][0] : $_FILES['files']['tmp_name'];
  $er   = is_array($_FILES['files']['error']) ? $_FILES['files']['error'][0] : $_FILES['files']['error'];
  $size = is_array($_FILES['files']['size']) ? $_FILES['files']['size'][0] : $_FILES['files']['size'];

  if(!is_uploaded_file($tmp) || $er!==UPLOAD_ERR_OK) return $out;
  if($size > 20*1024*1024){ $err='Fichier > 20 Mo'; return $out; }

  $destDir = __DIR__ . '/../../gestionnairedestocks_cni';
  if(!is_dir($destDir)) @mkdir($destDir,0775,true);

  $allowedExt = ['pdf','doc','docx','xls','xlsx','csv','jpg','jpeg','png','webp','ppt','pptx','odt','ods','txt'];
  $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
  if(!in_array($ext,$allowedExt,true)){ $err='Extension non autorisée ('.$ext.').'; return $out; }

  // 5 premiers caractères alphanumériques du matricule (pour le nommage)
  $mat5 = substr(preg_replace('/[^A-Za-z0-9]/','', (string)$matricule), 0, 5);
  if($mat5==='') $mat5='00000';

  $nameFile = 'gestionnairedestocks_cni_'.$gestionnairedestocks_id.'_'.date('Ymd_His').'_'.$mat5.'.'.$ext;
  $dest = $destDir.'/'.$nameFile;
  if(!move_uploaded_file($tmp, $dest)){ $err='Upload impossible.'; return $out; }

  $out[] = 'gestionnairedestocks_cni/'.$nameFile;
  return $out;
}


/* Helper pour nom complet d'un user dans SQL */
function sql_user_label($alias){
  return "COALESCE(NULLIF(TRIM(CONCAT_WS(' ', {$alias}.nom, {$alias}.prenom)),''), {$alias}.email)";
}

/* Convert "datetime-local" vers 'Y-m-d H:i:s' ou NULL */
function to_sql_datetime(?string $val): ?string {
  $val = trim((string)($val ?? ''));
  if($val==='') return null;
  $val = str_replace('T',' ',$val);
  $ts = strtotime($val);
  if($ts===false) return null;
  return date('Y-m-d H:i:s',$ts);
}

/* ===== LIST ===== */
if($action==='list'){
  $q = trim((string)($_POST['q'] ?? ''));
  $sql = "SELECT c.id,c.gestionnairedestocks_id,c.matricule_cni,c.description,c.date_expiration_cni,
                 c.raccourci_fichier,c.users_id,c.update_at,
                 o.name AS gestionnairedestock, o.photo AS photo,
                 ".sql_user_label('ua')." AS auteur
          FROM gestionnairedestocks_cni c
          JOIN gestionnairedestocks o ON o.id=c.gestionnairedestocks_id
          LEFT JOIN users ua ON ua.id=c.users_id
          WHERE (?='' OR o.name LIKE ? OR c.matricule_cni LIKE ? OR c.description LIKE ?)
          ORDER BY c.update_at DESC, c.id DESC
          LIMIT 1000";
  $rows=[];
  if($st = mysqli_prepare($link,$sql)){
    $like = '%'.$q.'%';
    mysqli_stmt_bind_param($st,'ssss',$q,$like,$like,$like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while($res && ($r=mysqli_fetch_assoc($res))){
      $dt = (string)($r['date_expiration_cni'] ?? '');
      $dt_local = $dt ? date('Y-m-d\TH:i', strtotime($dt)) : '';
      $rows[] = [
        'id'=>(int)$r['id'],
        'gestionnairedestocks_id'=>(int)$r['gestionnairedestocks_id'],
        'gestionnairedestock'=>(string)$r['gestionnairedestock'],
        'photo'=>(string)($r['photo'] ?? ''),
        'matricule_cni'=>(string)$r['matricule_cni'],
        'description'=>(string)($r['description'] ?? ''),
        'date_expiration_cni'=>(string)$r['date_expiration_cni'],
        'date_expiration_cni_local'=>$dt_local,
        'files'=> files_decode($r['raccourci_fichier']),
        'users_id'=>(int)($r['users_id'] ?? 0),
        'auteur'=>(string)($r['auteur'] ?? ''),
        'update_at'=>(string)$r['update_at'],
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL (list).');
}

 

/* ===== GET ===== */
if($action==='get'){
  $id = (int)($_POST['id'] ?? 0);
  if($id<=0) out(false,'ID invalide.');

  // Si on a appelé get uniquement pour mettre l'avatar (for_avatar=1)
  $forAvatar = isset($_POST['for_avatar']);

  if ($forAvatar) {
    // Ici, l'id reçu est l'ID du gestionnairedestock
    $sql = "SELECT id, name, photo FROM gestionnairedestocks WHERE id=? LIMIT 1";
    if ($st = mysqli_prepare($link, $sql)) {
      mysqli_stmt_bind_param($st,'i',$id);
      mysqli_stmt_execute($st);
      $res = mysqli_stmt_get_result($st);
      $row = $res ? mysqli_fetch_assoc($res) : null;
      mysqli_stmt_close($st);

      if (!$row) out(false,'gestionnaire de stock introuvable.');

      $rowOut = [
        'id'             => (int)$row['id'],
        'gestionnairedestocks_id'=> (int)$row['id'],
        'gestionnairedestock'    => (string)$row['name'],
        'photo'          => (string)($row['photo'] ?? ''),
      ];
      out(true,'OK',['row'=>$rowOut]);
    }
    out(false,'Erreur SQL (get avatar).');
  }

  // ---- Cas normal : on charge une CNI via son id (c.id) ----
  $sql="SELECT c.*, o.name AS gestionnairedestock, o.photo AS photo,
               ".sql_user_label('ua')." AS auteur
        FROM gestionnairedestocks_cni c
        JOIN gestionnairedestocks o ON o.id=c.gestionnairedestocks_id
        LEFT JOIN users ua ON ua.id=c.users_id
        WHERE c.id=? LIMIT 1";

  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    $row=$res?mysqli_fetch_assoc($res):null;
    mysqli_stmt_close($st);
    if(!$row) out(false,'Introuvable.');

    $dt = (string)($row['date_expiration_cni'] ?? '');
    $dt_local = $dt ? date('Y-m-d\TH:i', strtotime($dt)) : '';

    $rowOut = [
      'id'                     => (int)$row['id'],
      'gestionnairedestocks_id'        => (int)$row['gestionnairedestocks_id'],
      'gestionnairedestock'            => (string)$row['gestionnairedestock'],
      'photo'                  => (string)($row['photo'] ?? ''),
      'matricule_cni'          => (string)$row['matricule_cni'],
      'description'            => (string)($row['description'] ?? ''),
      'date_expiration_cni'    => (string)$row['date_expiration_cni'],
      'date_expiration_cni_local'=>$dt_local,
      'files'                  => files_decode($row['raccourci_fichier']),
      'users_id'               => (int)($row['users_id'] ?? 0),
      'auteur'                 => (string)($row['auteur'] ?? ''),
      'update_at'              => (string)$row['update_at'],
    ];
    out(true,'OK',['row'=>$rowOut]);
  }
  out(false,'Erreur SQL (get).');
}




/* ===== CREATE ===== */
 if($action==='create'){
  $gestionnairedestocks_id = (int)($_POST['gestionnairedestocks_id'] ?? 0);
  $matricule       = trim($_POST['matricule_cni'] ?? '');
  $description     = trim($_POST['description'] ?? '');
  $users_id        = isset($_POST['users_id']) ? (int)$_POST['users_id'] : (int)($_SESSION['user_id'] ?? 0);
  $date_exp        = to_sql_datetime($_POST['date_expiration_cni'] ?? null);

  if($gestionnairedestocks_id<=0) out(false,'gestionnairedestock requis.');
  if($matricule==='')     out(false,'Saisissez le matricule de la CNI.');

  // Unicité: une seule CNI par gestionnairedestock
  if($st=mysqli_prepare($link,"SELECT id FROM gestionnairedestocks_cni WHERE gestionnairedestocks_id=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'i',$gestionnairedestocks_id);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st,$exId);
    if(mysqli_stmt_fetch($st)){ mysqli_stmt_close($st); out(false,'Ce gestionnairedestock possède déjà une CNI (modifiez l’existante).'); }
    mysqli_stmt_close($st);
  }

  $upErr=''; $paths = handle_uploads($upErr, $gestionnairedestocks_id, $matricule);
  if($upErr!=='') out(false,$upErr);
  if(!$paths){ out(false,'Soumettez le document CNI (1 fichier).'); }

  $filesJson = files_encode($paths);

  $sql="INSERT INTO gestionnairedestocks_cni (gestionnairedestocks_id, matricule_cni, description, date_expiration_cni, raccourci_fichier, users_id)
        VALUES ( ?, ?, NULLIF(?,''), ?, ?, NULLIF(?,0) )";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'issssi',$gestionnairedestocks_id,$matricule,$description,$date_exp,$filesJson,$users_id);
    $ok=mysqli_stmt_execute($st);
    if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    $id=mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'CNI enregistrée.',['id'=>$id,'matricule'=>$matricule,'files'=>$paths]);
  }
  out(false,'Erreur SQL (create).');
}


/* ===== UPDATE ===== */
 if($action==='update'){
  $id             = (int)($_POST['id'] ?? 0);
  $gestionnairedestocks_id= (int)($_POST['gestionnairedestocks_id'] ?? 0);
  $matricule      = trim($_POST['matricule_cni'] ?? '');
  $description    = trim($_POST['description'] ?? '');
  $date_exp       = to_sql_datetime($_POST['date_expiration_cni'] ?? null);
  if($id<=0 || $gestionnairedestocks_id<=0) out(false,'Champs requis manquants.');
  if($matricule==='') out(false,'Saisissez le matricule de la CNI.');

  // Courant
  $curr = null;
  if($st=mysqli_prepare($link,"SELECT gestionnairedestocks_id, matricule_cni, raccourci_fichier FROM gestionnairedestocks_cni WHERE id=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    $curr=$res?mysqli_fetch_assoc($res):null;
    mysqli_stmt_close($st);
  }
  if(!$curr) out(false,'Introuvable.');

  // Unicité si changement de gestionnairedestock
  if($gestionnairedestocks_id!=(int)$curr['gestionnairedestocks_id']){
    if($st=mysqli_prepare($link,"SELECT id FROM gestionnairedestocks_cni WHERE gestionnairedestocks_id=? AND id<>? LIMIT 1")){
      mysqli_stmt_bind_param($st,'ii',$gestionnairedestocks_id,$id);
      mysqli_stmt_execute($st);
      mysqli_stmt_bind_result($st,$exId);
      if(mysqli_stmt_fetch($st)){ mysqli_stmt_close($st); out(false,'Ce gestionnaire de stock possède déjà une CNI.'); }
      mysqli_stmt_close($st);
    }
  }

  $existingFiles = files_decode($curr['raccourci_fichier']);

  // Nouvel upload => supprimer l'ancien puis remplacer (nouv. nom basé sur le matricule saisi)
  $upErr=''; $paths = handle_uploads($upErr, $gestionnairedestocks_id, $matricule);
  if($upErr!=='') out(false,$upErr);
  if($paths){
    foreach($existingFiles as $p){
      $fp = __DIR__ . '/../../' . ltrim($p,'/');
      if(is_file($fp)) @unlink($fp);
    }
  }
  $finalFiles = $paths ? $paths : $existingFiles;
  $filesJson  = $finalFiles ? files_encode($finalFiles) : '';

  $sql="UPDATE gestionnairedestocks_cni SET
          gestionnairedestocks_id=?,
          matricule_cni=NULLIF(?, ''),
          description=NULLIF(?, ''),
          date_expiration_cni=?,
          raccourci_fichier=?,
          update_at=CURRENT_TIMESTAMP
        WHERE id=? LIMIT 1";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'issssi',
      $gestionnairedestocks_id,$matricule,$description,$date_exp,$filesJson,$id
    );
    $ok=mysqli_stmt_execute($st);
    if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    mysqli_stmt_close($st);
    out(true,'CNI mise à jour.',['id'=>$id,'files'=>$finalFiles]);
  }
  out(false,'Erreur SQL (update).');
}


/* ===== DELETE ===== */
if($action==='delete'){
  $id=(int)($_POST['id'] ?? 0);
  if($id<=0) out(false,'ID invalide.');

  // récupérer chemins pour nettoyage
  $paths=[];
  if($st=mysqli_prepare($link,"SELECT raccourci_fichier FROM gestionnairedestocks_cni WHERE id=?")){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st,$rc);
    if(mysqli_stmt_fetch($st)) $paths = files_decode($rc);
    mysqli_stmt_close($st);
  }

  $sql="DELETE FROM gestionnairedestocks_cni WHERE id=? LIMIT 1";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $aff=mysqli_stmt_affected_rows($st);
    $err=mysqli_error($link);
    mysqli_stmt_close($st);
    if($aff>0){
      foreach($paths as $p){
        $fp = __DIR__ . '/../../' . ltrim($p,'/');
        if(is_file($fp)) @unlink($fp);
      }
      out(true,'CNI supprimée.',['id'=>$id]);
    }
    if($err) out(false,'Suppression impossible: '.$err);
    out(false,'Introuvable ou déjà supprimée.');
  }
  out(false,'Erreur SQL (delete).');
}

out(false,'Action inconnue.');
