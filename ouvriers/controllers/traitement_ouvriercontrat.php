<?php
// ouvriers/controllers/traitement_ouvriercontrat.php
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

/* Normalise un champ "raccourci_fichier" en tableau PHP (pour anciens contrats) */
function files_decode($s){
  $s = trim((string)($s ?? ''));
  if($s==='') return [];
  $arr = json_decode($s, true);
  if (json_last_error() === JSON_ERROR_NONE && is_array($arr)) return array_values(array_filter($arr));
  return [$s];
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
          FROM ouvriers_contrat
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

/* Petite helper pour nom complet d'un user dans SQL */
function sql_user_label($alias){
  return "COALESCE(NULLIF(TRIM(CONCAT_WS(' ', {$alias}.nom, {$alias}.prenom)),''), {$alias}.email)";
}

/* ===== LIST ===== */
if($action==='list'){
  $q = trim((string)($_POST['q'] ?? ''));
  $sql = "SELECT c.id,
                 c.ouvriers_id,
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
                 f.name AS ouvrier,
                 f.photo AS photo,
                 ".sql_user_label('ua')." AS auteur,
                 ".sql_user_label('uv')." AS validateur
          FROM ouvriers_contrat c
          LEFT JOIN ouvriers f ON f.id=c.ouvriers_id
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
        'ouvriers_id'        => (int)$r['ouvriers_id'],
        'ouvrier'            => (string)$r['ouvrier'],
        'photo'              => (string)($r['photo'] ?? ''),
        'matricule_contrat'  => (string)$r['matricule_contrat'],
        'nom_du_contrat'     => (string)($r['nom_du_contrat'] ?? ''),
        'description'        => (string)($r['description'] ?? ''),
        'date_expiration_contrat' => (string)($r['date_expiration_contrat'] ?? ''),
        'salaire_journalier' => (int)($r['salaire_journalier'] ?? 0),
        // files gardé pour compat anciennes données, même si plus utilisé côté vue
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
  $sql="SELECT c.*, f.name AS ouvrier, f.photo AS photo,
               ".sql_user_label('ua')." AS auteur,
               ".sql_user_label('uv')." AS validateur
        FROM ouvriers_contrat c
        JOIN ouvriers f ON f.id=c.ouvriers_id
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
      'id'                   => (int)$row['id'],
      'ouvriers_id'          => (int)$row['ouvriers_id'],
      'ouvrier'              => (string)$row['ouvrier'],
      'photo'                => (string)($row['photo'] ?? ''),
      'matricule_contrat'    => (string)$row['matricule_contrat'],
      'nom_du_contrat'       => (string)($row['nom_du_contrat'] ?? ''),
      'description'          => (string)($row['description'] ?? ''),
      'date_expiration_contrat' => (string)($row['date_expiration_contrat'] ?? ''),
      'salaire_journalier'   => (int)($row['salaire_journalier'] ?? 0),
      // toujours renvoyé pour compat, même si la vue n'ouvre plus les fichiers
      'files'                => files_decode($row['raccourci_fichier']),
      'statut'               => (string)($row['statut'] ?? 'attente'),
      'users_id'             => (int)($row['users_id'] ?? 0),
      'validateurs_id'       => (int)($row['validateurs_id'] ?? 0),
      'auteur'               => (string)($row['auteur'] ?? ''),
      'validateur'           => (string)($row['validateur'] ?? ''),
      'update_at'            => (string)$row['update_at'],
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
  $ouvriers_id        = (int)($_POST['ouvriers_id'] ?? 0);
  $nom_du_contrat     = trim($_POST['nom_du_contrat'] ?? '');
  $description        = trim($_POST['description'] ?? '');
  $date_exp_raw       = $_POST['date_expiration_contrat'] ?? '';
  $date_exp           = parse_date_expiration($date_exp_raw);
  $salaire_journalier = (int)($_POST['salaire_journalier'] ?? 0);
  $statut             = in_array(($_POST['statut'] ?? 'attente'), ['attente','valider','annuler'], true) ? $_POST['statut'] : 'attente';
  $users_id           = isset($_POST['users_id']) ? (int)$_POST['users_id'] : (int)($_SESSION['user_id'] ?? 0);

  if($ouvriers_id<=0)          out(false,'ouvrier requis.');
  if($salaire_journalier<=0)   out(false,'Salaire journalier requis.');

  /* === Vérifier si l’ouvrier a déjà un contrat === */
  $sqlCheck = "SELECT id, matricule_contrat 
               FROM ouvriers_contrat 
               WHERE ouvriers_id = ? 
               LIMIT 1";
  if($st = mysqli_prepare($link,$sqlCheck)){
    mysqli_stmt_bind_param($st,'i',$ouvriers_id);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st,$cid,$cmat);
    if(mysqli_stmt_fetch($st)){
      mysqli_stmt_close($st);
      // message renvoyé en JSON, capté par ta vue -> FLASH
      out(false,"Cet ouvrier a déjà une fiche de paiement (".$cmat.").");
    }
    mysqli_stmt_close($st);
  }

  /* === Si pas encore de contrat, on crée === */
  $matricule = next_matricule($link);

  $sql="INSERT INTO ouvriers_contrat
        (ouvriers_id,
         matricule_contrat,
         nom_du_contrat,
         description,
         date_expiration_contrat,
         salaire_journalier,
         statut,
         users_id,
         validateurs_id)
        VALUES ( ?, ?, NULLIF(?,''), NULLIF(?,''), ?, ?, ?, NULLIF(?,0), 0 )";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param(
      $st,
      'issssisi',
      $ouvriers_id,
      $matricule,
      $nom_du_contrat,
      $description,
      $date_exp,
      $salaire_journalier,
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
    out(true,'Contrat enregistré.',['id'=>$id,'matricule'=>$matricule]);
  }
  out(false,'Erreur SQL (create).');
}


/* ===== UPDATE ===== */
if($action==='update'){
  $id             = (int)($_POST['id'] ?? 0);
  $ouvriers_id    = (int)($_POST['ouvriers_id'] ?? 0);
  $nom_du_contrat = trim($_POST['nom_du_contrat'] ?? '');
  $description    = trim($_POST['description'] ?? '');
  $date_exp_raw   = $_POST['date_expiration_contrat'] ?? '';
  $date_exp       = parse_date_expiration($date_exp_raw);
  $salaire_journalier = (int)($_POST['salaire_journalier'] ?? 0);
  $statut         = in_array(($_POST['statut'] ?? 'attente'), ['attente','valider','annuler'], true) ? $_POST['statut'] : 'attente';
  $validateurs_id = (int)($_POST['validateurs_id'] ?? 0);

  if($id<=0 || $ouvriers_id<=0) out(false,'Champs requis manquants.');

  // vérifier existence (matricule conservé tel quel, pas modifié ici)
  if($st=mysqli_prepare($link,"SELECT matricule_contrat FROM ouvriers_contrat WHERE id=? LIMIT 1")){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    $res=mysqli_stmt_get_result($st);
    $curr=$res?mysqli_fetch_assoc($res):null;
    mysqli_stmt_close($st);
    if(!$curr) out(false,'Introuvable.');
  } else {
    out(false,'Erreur SQL (verify).');
  }

  $sql="UPDATE ouvriers_contrat SET
          ouvriers_id=?,
          nom_du_contrat=NULLIF(?, ''),
          description=NULLIF(?, ''), 
          date_expiration_contrat=?,
          salaire_journalier=?,
          statut=?, 
          validateurs_id = CASE WHEN ? > 0 THEN ? ELSE validateurs_id END,
          update_at=CURRENT_TIMESTAMP
        WHERE id=? LIMIT 1";
  if($st=mysqli_prepare($link,$sql)){
    mysqli_stmt_bind_param(
      $st,
      'isssisiii',
      $ouvriers_id,
      $nom_du_contrat,
      $description,
      $date_exp,
      $salaire_journalier,
      $statut,
      $validateurs_id,
      $validateurs_id,
      $id
    );
    $ok=mysqli_stmt_execute($st);
    if(!$ok){
      $err=mysqli_error($link);
      mysqli_stmt_close($st);
      out(false,'Erreur SQL: '.$err);
    }
    mysqli_stmt_close($st);
    out(true,'Contrat mis à jour.',['id'=>$id]);
  }
  out(false,'Erreur SQL (update).');
}

/* ===== DELETE ===== */
if($action==='delete'){
  $id=(int)($_POST['id'] ?? 0);
  if($id<=0) out(false,'ID invalide.');

  // récupérer chemins pour nettoyage (anciens fichiers éventuellement présents)
  $paths=[];
  if($st=mysqli_prepare($link,"SELECT raccourci_fichier FROM ouvriers_contrat WHERE id=?")){
    mysqli_stmt_bind_param($st,'i',$id);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st,$rc);
    if(mysqli_stmt_fetch($st)) $paths = files_decode($rc);
    mysqli_stmt_close($st);
  }

  $sql="DELETE FROM ouvriers_contrat WHERE id=? LIMIT 1";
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
