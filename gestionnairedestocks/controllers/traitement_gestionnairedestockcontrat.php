<?php
// gestionnairedestocks/controllers/traitement_gestionnairedestockcontrat.php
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

/* Normalise un champ "raccourci_fichier" en tableau PHP */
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

/* Parse une date (YYYY-MM-DD ou YYYY-MM-DDTHH:MM[:SS]) vers DATETIME SQL */
function parse_date_expiration($raw){
  $s = trim((string)($raw ?? ''));
  if($s==='') return null;
  $s = str_replace('T',' ',$s);
  $ts = strtotime($s);
  if($ts===false) return null;
  // Fin de journée si seule la date est fournie
  if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
    return date('Y-m-d 23:59:59', strtotime($s));
  }
  return date('Y-m-d H:i:s', $ts);
}

/* ====== Génération matricule (ex: 00001/2025) ====== */
function next_matricule(mysqli $link): string {
  $y = year_now();
  $sql = "SELECT matricule_contrat
          FROM gestionnairedestocks_contrat
          WHERE matricule_contrat LIKE CONCAT('%/', ?)
          ORDER BY CAST(SUBSTRING_INDEX(matricule_contrat,'/',1) AS UNSIGNED) DESC
          LIMIT 1";
  $maxNum = 0;
  if($st = mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'i',$y);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st,$last);
    if(mysqli_stmt_fetch($st) && $last){
      $left = explode('/', $last)[0] ?? '0';
      $maxNum = (int)$left;
    } 
    mysqli_stmt_close($st);
  }
  $n = $maxNum + 1;
  $left = (strlen((string)$n) < 5) ? str_pad((string)$n, 5, '0', STR_PAD_LEFT) : (string)$n;
  return $left . '/' . $y;
}

/* ===== Upload multi (≤3) vers /gestionnairedestocks_contrat ===== */
function handle_uploads(&$err, $gestionnairedestocks_id, $matricule): array {
  $err=''; $out=[];
  if(empty($_FILES['files']) || !isset($_FILES['files']['name']) ) return $out;
  $names = $_FILES['files']['name'];
  $tmps  = $_FILES['files']['tmp_name'];
  $errs  = $_FILES['files']['error'];
  $sizes = $_FILES['files']['size'];

  $destDir = __DIR__ . '/../../gestionnairedestocks_contrat';
  if(!is_dir($destDir)) @mkdir($destDir,0775,true);

  $allowedExt = ['pdf','doc','docx','xls','xlsx','csv','jpg','jpeg','png','webp','ppt','pptx','odt','ods','txt'];
  for($i=0; $i<count($names) && $i<3; $i++){
    if(!is_uploaded_file($tmps[$i]) || $errs[$i]!==UPLOAD_ERR_OK) continue;
    if($sizes[$i] > 20*1024*1024){ $err='Fichier > 20 Mo'; continue; }
    $ext = strtolower(pathinfo($names[$i], PATHINFO_EXTENSION));
    if(!in_array($ext,$allowedExt,true)){ $err='Extension non autorisée ('.$ext.').'; continue; }
    $codeLeft = explode('/',$matricule,2)[0] ?? '00000';
    $nameFile = 'gestionnairedestocks_contrat_'.$gestionnairedestocks_id.'_'.date('Ymd_His').'_'.$codeLeft.'.'.$ext;
    $dest = $destDir.'/'.$nameFile;
    if(!move_uploaded_file($tmps[$i], $dest)){ $err='Upload impossible.'; continue; }
    $out[] = 'gestionnairedestocks_contrat/'.$nameFile;
  }
  return $out;
}

/* Petite helper pour nom complet d'un user dans SQL */
function sql_user_label($alias){
  return "COALESCE(NULLIF(TRIM(CONCAT_WS(' ', {$alias}.nom, {$alias}.prenom)),''), {$alias}.email)";
}

 
/* ===== LIST ===== */
if($action==='list'){
  $q = trim((string)($_POST['q'] ?? ''));
  $sql = "SELECT c.id,
                 c.gestionnairedestocks_id,
                 c.matricule_contrat,
                 c.nom_du_contrat,
                 c.description,
                 c.date_expiration_contrat,
                 c.salaire_journalier,
                 c.raccourci_fichier,
                 c.statut,
                 c.users_id,
                 c.validateurs_id,
                 c.update_at,
                 f.name AS gestionnairedestock,
                 f.photo AS photo,
                 ".sql_user_label('ua')." AS auteur,
                 ".sql_user_label('uv')." AS validateur
          FROM gestionnairedestocks_contrat c
          LEFT JOIN gestionnairedestocks f ON f.id=c.gestionnairedestocks_id
          LEFT JOIN users ua ON ua.id=c.users_id
          LEFT JOIN users uv ON uv.id=c.validateurs_id
          WHERE (?='' OR f.name LIKE ? OR c.matricule_contrat LIKE ? OR c.nom_du_contrat LIKE ?)
          ORDER BY c.update_at DESC, c.id DESC
          LIMIT 1000";
  $rows=[];
  if($st = mysqli_prepare($link,$sql)){
    $like = '%'.$q.'%';
    mysqli_stmt_bind_param($st,'ssss',$q,$like,$like,$like);
    mysqli_stmt_execute($st);
    $res = mysqli_stmt_get_result($st);
    while($res && ($r=mysqli_fetch_assoc($res))){
      $rows[] = [
        'id'                 => (int)$r['id'],
        'gestionnairedestocks_id'    => (int)$r['gestionnairedestocks_id'],
        'gestionnairedestock'        => (string)$r['gestionnairedestock'],
        'photo'              => (string)($r['photo'] ?? ''),
        'matricule_contrat'  => (string)$r['matricule_contrat'],
        'nom_du_contrat'     => (string)($r['nom_du_contrat'] ?? ''),
        'description'        => (string)($r['description'] ?? ''),
        'date_expiration_contrat' => (string)($r['date_expiration_contrat'] ?? ''),
        'salaire_journalier' => (int)($r['salaire_journalier'] ?? 0),
        'files'              => files_decode($r['raccourci_fichier']),
        'statut'             => (string)($r['statut'] ?? 'attente'),
        'users_id'           => (int)($r['users_id'] ?? 0),
        'validateurs_id'     => (int)($r['validateurs_id'] ?? 0),
        'auteur'             => (string)($r['auteur'] ?? ''),
        'validateur'         => (string)($r['validateur'] ?? ''),
        'update_at'          => (string)$r['update_at'],
      ];
    }
    mysqli_stmt_close($st);
    out(true,'OK',['rows'=>$rows]);
  }
  out(false,'Erreur SQL (list).');
}


/* ===== GET ===== */
if($action==='get'){
  $id=(int)($_POST['id'] ?? 0);
  if($id<=0) out(false,'ID invalide.');
  $sql="SELECT c.*, f.name AS gestionnairedestock, f.photo AS photo,
               ".sql_user_label('ua')." AS auteur,
               ".sql_user_label('uv')." AS validateur
        FROM gestionnairedestocks_contrat c
        JOIN gestionnairedestocks f ON f.id=c.gestionnairedestocks_id
        LEFT JOIN users ua ON ua.id=c.users_id
        LEFT JOIN users uv ON uv.id=c.validateurs_id
        WHERE c.id=? LIMIT 1";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    $row=$res?mysqli_fetch_assoc($res):null;
    mysqli_stmt_close($st);
    if(!$row) out(false,'Introuvable.');
    $rowOut = [
      'id'=>(int)$row['id'],
      'gestionnairedestocks_id'=>(int)$row['gestionnairedestocks_id'],
      'gestionnairedestock'=>(string)$row['gestionnairedestock'],
      'photo'=>(string)($row['photo'] ?? ''),
      'matricule_contrat'=>(string)$row['matricule_contrat'],
      'nom_du_contrat'=>(string)($row['nom_du_contrat'] ?? ''),
      'description'=>(string)($row['description'] ?? ''),
      'date_expiration_contrat'=>(string)($row['date_expiration_contrat'] ?? ''),
      'salaire_journalier'     => (int)($row['salaire_journalier'] ?? 0),
      'files'=> files_decode($row['raccourci_fichier']),
      'statut'=>(string)($row['statut'] ?? 'attente'),
      'users_id'=>(int)($row['users_id'] ?? 0),
      'validateurs_id'=>(int)($row['validateurs_id'] ?? 0),
      'auteur'=>(string)($row['auteur'] ?? ''),
      'validateur'=>(string)($row['validateur'] ?? ''),
      'update_at'=>(string)$row['update_at'],
    ];
    out(true,'OK',['row'=>$rowOut]);
  }
  out(false,'Erreur SQL (get).');
}

/* ===== NEXT MATRICULE ===== */
if($action==='next_matricule'){
  $m = next_matricule($link);
  out(true,'OK',['matricule'=>$m]);
}

 
/* ===== CREATE ===== */
if($action==='create'){
  $gestionnairedestocks_id  = (int)($_POST['gestionnairedestocks_id'] ?? 0);
  $nom_du_contrat   = trim($_POST['nom_du_contrat'] ?? '');
  $description      = trim($_POST['description'] ?? '');
  $date_exp_raw     = $_POST['date_expiration_contrat'] ?? '';
  $date_exp         = parse_date_expiration($date_exp_raw);
  $salaire_journalier = (int)($_POST['salaire_journalier'] ?? 0);
  $statut           = in_array(($_POST['statut'] ?? 'attente'), ['attente','valider','annuler'], true) ? $_POST['statut'] : 'attente';
  $users_id         = isset($_POST['users_id']) ? (int)$_POST['users_id'] : (int)($_SESSION['user_id'] ?? 0);

  if($gestionnairedestocks_id<=0)        out(false,'gestionnaire de stock requis.');
  if($salaire_journalier<=0)     out(false,'Salaire journalier requis.');

  $matricule = next_matricule($link);

  $upErr=''; $paths = handle_uploads($upErr, $gestionnairedestocks_id, $matricule);
  if($upErr!=='') out(false,$upErr);

  // IMPORTANT: jamais NULL -> '' si pas de fichier
  $filesJson = $paths ? files_encode($paths) : '';

  $sql="INSERT INTO gestionnairedestocks_contrat
        (gestionnairedestocks_id,
         matricule_contrat,
         nom_du_contrat,
         description,
         date_expiration_contrat,
         salaire_journalier,
         raccourci_fichier,
         statut,
         users_id,
         validateurs_id)
        VALUES ( ?, ?, NULLIF(?,''), NULLIF(?,''), ?, ?, ?, ?, NULLIF(?,0), 0 )";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param(
      $st,
      'issssissi',
      $gestionnairedestocks_id,
      $matricule,
      $nom_du_contrat,
      $description,
      $date_exp,
      $salaire_journalier,
      $filesJson,
      $statut,
      $users_id
    );
    $ok=mysqli_stmt_execute($st);
    if(!$ok){
      $err=mysqli_error($link);
      mysqli_stmt_close($st);
      out(false,'Erreur SQL: '.$err);
    }
    $id=mysqli_insert_id($link);
    mysqli_stmt_close($st);
    out(true,'Contrat enregistré.',['id'=>$id,'matricule'=>$matricule,'files'=>$paths]);
  }
  out(false,'Erreur SQL (create).');
}


/* ===== UPDATE ===== */
if($action==='update'){
  $id             = (int)($_POST['id'] ?? 0);
  $gestionnairedestocks_id= (int)($_POST['gestionnairedestocks_id'] ?? 0);
  $nom_du_contrat = trim($_POST['nom_du_contrat'] ?? '');
  $description    = trim($_POST['description'] ?? '');
  $date_exp_raw   = $_POST['date_expiration_contrat'] ?? '';
  $date_exp       = parse_date_expiration($date_exp_raw);
  $statut         = in_array(($_POST['statut'] ?? 'attente'), ['attente','valider','annuler'], true) ? $_POST['statut'] : 'attente';
  $validateurs_id = (int)($_POST['validateurs_id'] ?? 0);
  if($id<=0 || $gestionnairedestocks_id<=0) out(false,'Champs requis manquants.');

  // courant
  $curr = null;
  if($st=mysqli_prepare($link,"SELECT matricule_contrat,raccourci_fichier FROM gestionnairedestocks_contrat WHERE id=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    $curr=$res?mysqli_fetch_assoc($res):null;
    mysqli_stmt_close($st);
  }
  if(!$curr) out(false,'Introuvable.');

  $matricule = (string)$curr['matricule_contrat'];
  $existingFiles = files_decode($curr['raccourci_fichier']);

  // nouveaux fichiers => supprimer les anciens physiquement puis remplacer
  $upErr=''; $paths = handle_uploads($upErr, $gestionnairedestocks_id, $matricule);
  if($upErr!=='') out(false,$upErr);
  if($paths){
    foreach($existingFiles as $p){
      $fp = __DIR__ . '/../../' . ltrim($p,'/');
      if(is_file($fp)) @unlink($fp); // silencieux
    }
  }
  $finalFiles = $paths ? $paths : $existingFiles;
  // IMPORTANT: jamais NULL
  $filesJson  = $finalFiles ? files_encode($finalFiles) : '';

  $sql="UPDATE gestionnairedestocks_contrat SET
          gestionnairedestocks_id=?,
          nom_du_contrat=NULLIF(?, ''),
          description=NULLIF(?, ''), 
          date_expiration_contrat=?,
          raccourci_fichier=?,
          statut=?, 
          validateurs_id = CASE WHEN ? > 0 THEN ? ELSE validateurs_id END,
          update_at=CURRENT_TIMESTAMP
        WHERE id=? LIMIT 1";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param($st,'isssssiii',
      $gestionnairedestocks_id,$nom_du_contrat,$description,$date_exp,$filesJson,$statut,
      $validateurs_id,$validateurs_id,$id
    );
    $ok=mysqli_stmt_execute($st);
    if(!$ok){ $err=mysqli_error($link); mysqli_stmt_close($st); out(false,'Erreur SQL: '.$err); }
    mysqli_stmt_close($st);
    out(true,'Contrat mis à jour.',['id'=>$id,'files'=>$finalFiles]);
  }
  out(false,'Erreur SQL (update).');
}

/* ===== DELETE ===== */
if($action==='delete'){
  $id=(int)($_POST['id'] ?? 0);
  if($id<=0) out(false,'ID invalide.');

  // récupérer chemins pour nettoyage
  $paths=[];
  if($st=mysqli_prepare($link,"SELECT raccourci_fichier FROM gestionnairedestocks_contrat WHERE id=?")){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st,$rc);
    if(mysqli_stmt_fetch($st)) $paths = files_decode($rc);
    mysqli_stmt_close($st);
  }

  $sql="DELETE FROM gestionnairedestocks_contrat WHERE id=? LIMIT 1";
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
      out(true,'Contrat supprimé.',['id'=>$id]);
    }
    if($err) out(false,'Suppression impossible: '.$err);
    out(false,'Introuvable ou déjà supprimé.');
  }
  out(false,'Erreur SQL (delete).');
}

out(false,'Action inconnue.');
